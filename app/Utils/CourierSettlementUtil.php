<?php

namespace App\Utils;

use App\AccountTransaction;
use App\CourierBooking;
use App\CourierSettlement;
use App\Events\ExpenseCreatedOrModified;
use App\Events\TransactionPaymentAdded;
use App\ExpenseCategory;
use App\Transaction;
use App\TransactionPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Records a courier's COD payout: a payment on every sale it covers, plus an expense for what the
 * courier kept (delivery, COD and return charges). The account therefore grows by the net payout.
 *
 * Errors are thrown as \RuntimeException with a message that can be shown to the user.
 */
class CourierSettlementUtil
{
    public const EXPENSE_CODE = 'COURIER';

    protected $transactionUtil;

    public function __construct(TransactionUtil $transactionUtil)
    {
        $this->transactionUtil = $transactionUtil;
    }

    /**
     * Parcels no payout has been recorded for yet. $locations: 'all' or a list of location ids.
     */
    public function pendingQuery($business_id, $locations = 'all')
    {
        return CourierBooking::where('courier_bookings.business_id', $business_id)
            ->whereNull('courier_bookings.settlement_id')
            ->whereHas('transaction', function ($q) use ($business_id, $locations) {
                $q->where('business_id', $business_id)->where('type', 'sell')->where('status', 'final');
                if ($locations !== 'all') {
                    $q->whereIn('location_id', $locations);
                }
            });
    }

    /**
     * What the customer still owes on a sale.
     */
    public function due(Transaction $transaction)
    {
        return max(0, round($transaction->final_total - (float) $this->transactionUtil->getTotalPaid($transaction->id), 2));
    }

    /**
     * $data: reference, settled_on (Y-m-d H:i:s), method, account_id, other_charge, note
     * $rows: [booking_id => ['collected' => float, 'fee' => float]]
     */
    public function settle($business_id, $courier, array $rows, array $data, $user_id, $locations = 'all')
    {
        return DB::transaction(function () use ($business_id, $courier, $rows, $data, $user_id, $locations) {
            // locked, so the same parcel cannot be settled twice at the same moment
            $bookings = $this->pendingQuery($business_id, $locations)
                ->where('courier', $courier)
                ->whereIn('courier_bookings.id', array_keys($rows))
                ->orderBy('courier_bookings.id')
                ->lockForUpdate()
                ->get();
            if ($bookings->isEmpty() || $bookings->count() !== count($rows)) {
                throw new \RuntimeException(__('courier.settle_changed'));
            }

            $settlement = CourierSettlement::create([
                'business_id' => $business_id,
                'courier' => $courier,
                'reference' => $data['reference'] ?? null,
                'settled_on' => $data['settled_on'],
                'method' => $data['method'],
                'account_id' => $data['account_id'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $user_id,
            ]);

            $total_collected = 0;
            $total_fee = 0;
            $fee_by_location = [];
            $label = CourierUtil::COURIERS[$courier].' COD'.(! empty($data['reference']) ? ' #'.$data['reference'] : '');

            foreach ($bookings as $booking) {
                $collected = round((float) $rows[$booking->id]['collected'], 2);
                $fee = round((float) $rows[$booking->id]['fee'], 2);
                $transaction = Transaction::where('business_id', $business_id)->lockForUpdate()->findOrFail($booking->transaction_id);

                $payment = null;
                if ($collected > 0) {
                    $due = $this->due($transaction);
                    if ($collected > $due) {
                        throw new \RuntimeException(__('courier.settle_over_due', [
                            'invoice' => $transaction->invoice_no, 'collected' => $collected, 'due' => $due,
                        ]));
                    }
                    $payment = $this->addPayment($transaction, $collected, $data, $user_id,
                        $label.' · '.($booking->tracking_code ?: $booking->consignment_id));
                }

                $booking->update([
                    'settlement_id' => $settlement->id,
                    'collected_amount' => $collected,
                    'settled_fee' => $fee,
                    'settlement_payment_id' => $payment->id ?? null,
                ]);

                $total_collected += $collected;
                $total_fee += $fee;
                $fee_by_location[$transaction->location_id] = ($fee_by_location[$transaction->location_id] ?? 0) + $fee;
            }

            // charges on the statement that belong to no single parcel go to the first location
            $other = round((float) ($data['other_charge'] ?? 0), 2);
            $fee_by_location[array_key_first($fee_by_location)] += $other;

            $expense_ids = [];
            foreach ($fee_by_location as $location_id => $amount) {
                if (round($amount, 2) > 0) {
                    $expense_ids[] = $this->addExpense($business_id, $location_id, round($amount, 2), $data, $user_id, $label)->id;
                }
            }

            $settlement->update([
                'total_collected' => $total_collected,
                'total_fee' => $total_fee,
                'other_charge' => $other,
                'net_amount' => $total_collected - $total_fee - $other,
                'expense_ids' => $expense_ids,
            ]);

            return $settlement;
        });
    }

    /**
     * Takes back a payout: removes its payments and expenses and frees the parcels.
     */
    public function undo(CourierSettlement $settlement)
    {
        DB::transaction(function () use ($settlement) {
            $settlement = CourierSettlement::lockForUpdate()->findOrFail($settlement->id);

            foreach ($settlement->bookings()->get() as $booking) {
                // someone may have deleted the payment from the sale already
                $payment = $booking->settlement_payment_id ? TransactionPayment::where('business_id', $settlement->business_id)
                    ->where('transaction_id', $booking->transaction_id)->find($booking->settlement_payment_id) : null;
                if (! empty($payment)) {
                    TransactionPayment::deletePayment($payment);
                }
                $booking->update([
                    'settlement_id' => null, 'collected_amount' => null, 'settled_fee' => null, 'settlement_payment_id' => null,
                ]);
            }

            $expenses = Transaction::where('business_id', $settlement->business_id)->where('type', 'expense')
                ->whereIn('id', $settlement->expense_ids ?: [])->get();
            foreach ($expenses as $expense) {
                $expense->delete();
                AccountTransaction::where('transaction_id', $expense->id)->delete();
                event(new ExpenseCreatedOrModified($expense, true));
            }

            $settlement->delete();
        });
    }

    protected function addPayment(Transaction $transaction, $amount, array $data, $user_id, $note)
    {
        $before = $transaction->replicate();
        $business_id = $transaction->business_id;
        $ref_count = $this->transactionUtil->setAndGetReferenceCount('sell_payment', $business_id);

        $inputs = [
            'transaction_id' => $transaction->id,
            'business_id' => $business_id,
            'amount' => $amount,
            'method' => $data['method'],
            'account_id' => $data['account_id'] ?? null,
            'paid_on' => $data['settled_on'],
            'created_by' => $user_id,
            'payment_for' => $transaction->contact_id,
            'note' => mb_substr($note, 0, 190),
            'payment_ref_no' => $this->transactionUtil->generateReferenceNumber('sell_payment', $ref_count, $business_id),
        ];
        $payment = TransactionPayment::create($inputs);
        event(new TransactionPaymentAdded($payment, $inputs + ['transaction_type' => $transaction->type]));

        $transaction->payment_status = $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);
        $this->transactionUtil->activityLog($transaction, 'payment_edited', $before);

        return $payment;
    }

    protected function addExpense($business_id, $location_id, $amount, array $data, $user_id, $note)
    {
        $category = ExpenseCategory::firstOrCreate(
            ['business_id' => $business_id, 'code' => self::EXPENSE_CODE],
            ['name' => __('courier.expense_category')]
        );

        $expense = $this->transactionUtil->createExpense(new Request([
            'transaction_date' => $data['settled_on'],
            'location_id' => $location_id,
            'final_total' => $amount,
            'expense_category_id' => $category->id,
            'additional_notes' => $note,
        ]), $business_id, $user_id, false);

        $payment = [
            'amount' => $amount,
            'method' => $data['method'],
            'account_id' => $data['account_id'] ?? null,
            'paid_on' => $data['settled_on'],
            'note' => mb_substr($note, 0, 190),
        ];
        if (strpos($data['method'], 'custom_pay_') === 0) {
            $payment['transaction_no_'.substr($data['method'], 11)] = $data['reference'] ?? null;
        }
        $this->transactionUtil->createOrUpdatePaymentLines($expense, [$payment], $business_id, $user_id, false);
        $this->transactionUtil->updatePaymentStatus($expense->id, $expense->final_total);
        $this->transactionUtil->activityLog($expense, 'added');
        event(new ExpenseCreatedOrModified($expense));

        return $expense;
    }
}
