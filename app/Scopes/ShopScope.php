<?php

namespace App\Scopes;

use App\Utils\SaasAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Keeps one shop's records away from every other shop.
 *
 * Added in AppServiceProvider to every model listed below, so Model::find($id) with another
 * shop's id finds nothing, even where a controller forgot to check the business. It is on only
 * while a shop user is logged in: the console, console commands, the queue and guests see
 * everything, as before.
 *
 * User, Business and Role are left out on purpose: usernames must stay unique across shops, and
 * the permission package keeps the roles of all shops in one shared cache. Check those by hand.
 */
class ShopScope implements Scope
{
    /** Models whose table has a business_id. Rows without one belong to the system and stay visible. */
    const OWNED = [
        \App\Account::class, \App\AccountType::class, \App\Barcode::class, \App\Brands::class, \App\BusinessLocation::class,
        \App\CashDenomination::class, \App\CashRegister::class, \App\Category::class, \App\Challan::class, \App\Contact::class,
        \App\CourierBooking::class, \App\CourierSettlement::class, \App\CustomerGroup::class, \App\DashboardConfiguration::class,
        \App\Discount::class, \App\DocumentAndNote::class, \App\ExpenseCategory::class, \App\InvoiceLayout::class,
        \App\InvoiceScheme::class, \App\Media::class, \App\NotificationTemplate::class, \App\OfflineSale::class,
        \App\Printer::class, \App\Product::class, \App\ProductRack::class, \App\ReferenceCount::class,
        \App\Restaurant\Booking::class, \App\Restaurant\ResTable::class, \App\SellingPriceGroup::class, \App\TaxRate::class,
        \App\Transaction::class, \App\TransactionPayment::class, \App\TypesOfService::class, \App\Unit::class,
        \App\VariationTemplate::class, \App\VatReturn::class, \App\Warranty::class,
        \Modules\Accounting\Entities\AccountingAccount::class, \Modules\Accounting\Entities\AccountingAccountType::class,
        \Modules\Accounting\Entities\AccountingAccTransMapping::class,
        \Modules\Crm\Entities\Campaign::class, \Modules\Crm\Entities\CrmCallLog::class, \Modules\Crm\Entities\CrmMarketplace::class,
        \Modules\Crm\Entities\Proposal::class, \Modules\Crm\Entities\ProposalTemplate::class, \Modules\Crm\Entities\Schedule::class,
        \Modules\Crm\Entities\CrmContact::class,
        \Modules\Essentials\Entities\Document::class, \Modules\Essentials\Entities\EssentialsAllowanceAndDeduction::class,
        \Modules\Essentials\Entities\EssentialsAttendance::class, \Modules\Essentials\Entities\EssentialsHoliday::class,
        \Modules\Essentials\Entities\EssentialsLeave::class, \Modules\Essentials\Entities\EssentialsLeaveType::class,
        \Modules\Essentials\Entities\EssentialsMessage::class, \Modules\Essentials\Entities\KnowledgeBase::class,
        \Modules\Essentials\Entities\PayrollGroup::class, \Modules\Essentials\Entities\Reminder::class,
        \Modules\Essentials\Entities\Shift::class, \Modules\Essentials\Entities\ToDo::class,
        \Modules\Superadmin\Entities\SaasTicket::class,
    ];

    /** Models without a business_id: [column, parent table that has it]. */
    const CHILDREN = [
        \App\AccountTransaction::class => ['account_id', 'accounts'],
        \App\ProductVariation::class => ['product_id', 'products'],
        \App\Variation::class => ['product_id', 'products'],
        \App\PurchaseLine::class => ['transaction_id', 'transactions'],
        \App\TransactionSellLine::class => ['transaction_id', 'transactions'],
        \Modules\Accounting\Entities\AccountingAccountsTransaction::class => ['accounting_account_id', 'accounting_accounts'],
    ];

    /** Links with a secret token that a customer of any shop may open. */
    const PUBLIC_PATHS = ['invoice/*', 'quote/*', 'pay/*', 'confirm-payment/*'];

    public static function register()
    {
        foreach (array_merge(self::OWNED, array_keys(self::CHILDREN)) as $model) {
            if (class_exists($model)) {
                $model::addGlobalScope(new self);
            }
        }
    }

    /** The shop to stay inside, or null when nothing is to be hidden. */
    public static function shop()
    {
        // hasUser(): do not start a login check from inside a query
        if (! auth()->hasUser() || request()->is(...self::PUBLIC_PATHS)) {
            return null;
        }
        $user = auth()->user();
        if (! $user instanceof \App\User || SaasAccess::can($user, '')) {
            return null;
        }

        return $user->business_id;
    }

    public function apply(Builder $builder, Model $model)
    {
        $shop = self::shop();
        if ($shop === null) {
            return;
        }

        $child = self::CHILDREN[get_class($model)] ?? null;
        if ($child) {
            [$column, $parent] = $child;
            $builder->whereExists(function ($query) use ($model, $column, $parent, $shop) {
                $query->selectRaw('1')->from($parent.' as shop_parent')
                    ->whereColumn('shop_parent.id', $model->qualifyColumn($column))
                    ->where('shop_parent.business_id', $shop);
            });

            return;
        }

        $builder->where(function ($query) use ($model, $shop) {
            $query->where($model->qualifyColumn('business_id'), $shop)->orWhereNull($model->qualifyColumn('business_id'));
        });
    }
}
