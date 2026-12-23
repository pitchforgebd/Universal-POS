<?php

namespace App\Charts;

use ConsoleTVs\Charts\Classes\Highcharts\Chart;

class CommonChart extends Chart
{
    /**
     * Initializes the chart.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Horizontal bars, one per label, with the amount written at the end of each bar.
     *
     * @param  string  $unit  money or qty
     */
    public static function barList(array $labels, string $name, array $values, string $unit = 'money')
    {
        $chart = new self;
        $chart->labels($labels)
            ->height(max(180, count($labels) * 38 + 60))
            ->options([
                // the top strip holds the download menu, the right side the amounts
                'chart' => ['bkUnit' => $unit, 'marginTop' => 34, 'marginRight' => $unit === 'money' ? 104 : 60],
                'legend' => ['enabled' => false],
                'yAxis' => [
                    'visible' => false,
                    'startOnTick' => false,
                    'endOnTick' => false,
                    'maxPadding' => 0,
                    // amounts below zero are written left of their bar
                    'minPadding' => $values && min($values) < 0 ? 0.5 : 0,
                ],
                'responsive' => ['rules' => [[
                    'condition' => ['maxWidth' => 420],
                    'chartOptions' => ['yAxis' => ['minPadding' => $values && min($values) < 0 ? 1 : 0]],
                ]]],
                'xAxis' => ['labels' => ['step' => 1]],
            ])
            ->dataset($name, 'bar', $values);

        return $chart;
    }
}
