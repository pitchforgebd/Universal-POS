<?php

namespace Modules\Superadmin\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Modules\Superadmin\Utils\FeeUtil;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** The income report as a workbook: months, packages, districts, lost shops and every payment. */
class IncomeExport implements WithMultipleSheets
{
    protected $report;

    protected $payments;

    public function __construct(array $report, $payments)
    {
        $this->report = $report;
        $this->payments = $payments;
    }

    public function sheets(): array
    {
        $t = fn ($k) => __('superadmin::saas.'.$k);
        $groups = fn ($rows) => $rows->map(fn ($r) => [$this->safe($r->label), (float) $r->total, (int) $r->shops])->all();
        $r = $this->report;

        return [
            $this->sheet($t('by_month'), [$t('month'), $t('received'), $t('new_shops'), $t('lost_shops')], array_merge(
                array_map(fn ($m) => [$m['label'], $m['received'], $m['new'], $m['lost']], $r['months']),
                [[$t('total'), $r['total'], $r['new'], $r['lost']->count()]]
            )),
            $this->sheet($t('by_package'), [$t('package'), $t('received'), $t('shops')], $groups($r['packages'])),
            $this->sheet($t('by_district'), [$t('district'), $t('received'), $t('shops')], $groups($r['districts'])),
            $this->sheet($t('lost_shops'), [$t('shop'), $t('mobile'), $t('package'), $t('ended_on'), $t('fee')],
                $r['lost']->map(fn ($s) => [$this->safe($s->name), $this->safe($s->mobile), $this->safe($s->package_name), $s->end_date, (float) $s->package_price])->all()),
            $this->sheet($t('payments'), [$t('date'), $t('shop'), $t('district'), $t('package'), $t('amount'), $t('method'), $t('reference'), $t('received_by')],
                $this->payments->map(fn ($p) => [$p->paid_on, $this->safe($p->shop), $this->safe($p->district), $this->safe($p->package), (float) $p->amount, FeeUtil::methodLabel($p->method), $this->safe($p->reference), $this->safe($p->receiver)])->all()),
        ];
    }

    /** Text typed by people must not run as a formula in Excel. */
    protected function safe($text)
    {
        return preg_match('/^[=+\-@]/', (string) $text) ? "'".$text : $text;
    }

    protected function sheet($title, array $head, array $rows)
    {
        return new class($title, $head, $rows) implements FromArray, ShouldAutoSize, WithStrictNullComparison, WithStyles, WithTitle
        {
            public function __construct(protected $title, protected $head, protected $rows)
            {
            }

            public function array(): array
            {
                return array_merge([$this->head], $this->rows);
            }

            public function title(): string
            {
                return mb_substr(preg_replace('/[\[\]*:\/\\\\?]/u', ' ', $this->title), 0, 31);
            }

            public function styles(Worksheet $sheet)
            {
                return [1 => ['font' => ['bold' => true]]];
            }
        };
    }
}
