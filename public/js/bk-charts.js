/* One look for every Highcharts graph in the panel.
   Loaded right after vendor.js, before any chart is created. */
(function() {
    var H = window.Highcharts;
    if (!H || !document.body) { return; }

    var css = getComputedStyle(document.body);
    var token = function(name, fallback) { return (css.getPropertyValue(name) || '').trim() || fallback; };
    var ink = token('--bk-text', '#0f172a');
    var muted = token('--bk-muted', '#5f6b7e');
    var mono = '"JetBrains Mono", Consolas, monospace';
    var text = window.BK_CHART_TEXT || {};

    // unit is 'money' or 'qty', set per chart in PHP (chart.bkUnit)
    function amount(value, unit) {
        if (window.__currency_trans_from_en && window.__currency_symbol !== undefined) {
            var whole = Math.round(value) === value;
            return unit === 'qty'
                ? __currency_trans_from_en(value, false, false, whole ? 0 : 2)
                : __currency_trans_from_en(value, true, false, whole ? 0 : 2);
        }
        return H.numberFormat(value, 0);
    }
    function unitOf(chart) { return chart.options.chart.bkUnit || 'money'; }
    function esc(s) { return $('<i>').text(s == null ? '' : s).html(); }

    H.setOptions({
        // fixed order, checked for colour blindness
        colors: [token('--bk-accent', '#1d4ed8'), '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17'],
        chart: {
            backgroundColor: 'transparent',
            style: { fontFamily: css.fontFamily },
            spacing: [12, 4, 8, 4],
            events: {
                load: function() {
                    var chart = this;
                    var has = chart.series.some(function(s) {
                        return (s.options.data || []).some(function(d) {
                            return Number(d && typeof d === 'object' ? d.y : d);
                        });
                    });
                    if (!has) {
                        $(chart.renderTo).addClass('bk-chart-empty').attr('data-empty', text.empty || 'No data');
                    }
                }
            }
        },
        title: { text: null },
        credits: { enabled: false },
        xAxis: {
            lineColor: 'rgba(15,23,42,0.14)',
            tickLength: 0,
            labels: { style: { color: muted, fontSize: '12px' } }
        },
        yAxis: {
            gridLineColor: 'rgba(15,23,42,0.07)',
            title: { text: null },
            labels: {
                style: { color: muted, fontSize: '11px', fontFamily: mono },
                formatter: function() { return amount(this.value, 'qty'); }
            }
        },
        legend: {
            align: 'left',
            verticalAlign: 'top',
            symbolRadius: 3,
            symbolHeight: 10,
            itemStyle: { color: ink, fontWeight: '500', fontSize: '12px' }
        },
        tooltip: {
            shared: true,
            useHTML: true,
            backgroundColor: '#ffffff',
            borderColor: 'rgba(15,23,42,0.14)',
            borderWidth: 1,
            borderRadius: 10,
            shadow: false,
            padding: 12,
            style: { color: ink, fontSize: '12px' },
            formatter: function() {
                var points = this.points || [this.point];
                var unit = unitOf(points[0].series.chart);
                var sum = 0;
                var rows = '';
                points.forEach(function(p) {
                    sum += p.y;
                    if (points.length > 1 && p.y) {
                        rows += '<div class="bk-tip-row"><i style="background:' + esc(p.series.color) + '"></i>' +
                            '<span>' + esc(p.series.name) + '</span><b>' + esc(amount(p.y, unit)) + '</b></div>';
                    }
                });
                var label = points.length > 1 ? text.total : points[0].series.name;
                var head = points[0].key !== undefined ? points[0].key : this.x;
                return '<div class="bk-tip"><strong>' + esc(amount(sum, unit)) + '</strong>' +
                    '<small>' + esc(head) + (label ? ' &middot; ' + esc(label) : '') + '</small>' + rows + '</div>';
            }
        },
        plotOptions: {
            series: { animation: false }, // the redraw below would cut an opening animation short
            column: { maxPointWidth: 24, borderWidth: 0, groupPadding: 0.12, pointPadding: 0.04, minPointLength: 0,
                states: { hover: { brightness: 0.12 } } },
            bar: { maxPointWidth: 20, borderWidth: 0, groupPadding: 0.1, pointPadding: 0.05,
                states: { hover: { brightness: 0.12 } },
                dataLabels: {
                    enabled: true,
                    crop: false,
                    overflow: 'allow',
                    style: { color: ink, fontSize: '12px', fontWeight: '600', textOutline: 'none' },
                    formatter: function() { return amount(this.y, unitOf(this.series.chart)); }
                } },
            line: { lineWidth: 2, marker: { enabled: false, radius: 4 } },
            pie: { borderColor: '#ffffff', borderWidth: 2 }
        }
    });

    // rounded at the value end only, flat on the baseline; in a stack only the top piece
    H.wrap(H.seriesTypes.column.prototype, 'translate', function(proceed) {
        proceed.apply(this, [].slice.call(arguments, 1));
        var series = this;
        var stacked = !!series.options.stacking;
        series.points.forEach(function(p) {
            var a = p.shapeArgs;
            if (!a || !(p.y > 0) || a.height < 1 || a.d) { return; }
            var x = a.x, y = a.y, w = a.width, h = a.height;
            var top = !stacked || !series.chart.series.some(function(o) {
                return o.visible && o.index < series.index && o.options.stacking && o.yData && o.yData[p.index] > 0;
            });
            var gap = stacked && !top && h > 4 ? 2 : 0;
            y += gap; h -= gap;
            var r = top ? Math.min(4, w / 2, h) : 0;
            p.dlBox = { x: a.x, y: a.y, width: a.width, height: a.height }; // where the amount is placed
            p.shapeType = 'path';
            p.shapeArgs = { d: ['M', x, y + h, 'L', x, y + r, 'Q', x, y, x + r, y, 'L', x + w - r, y,
                'Q', x + w, y, x + w, y + r, 'L', x + w, y + h, 'Z'] };
        });
    });

    window.bkChartAmount = amount;

    // Runs fn(charts) once both the charts and the shop's currency settings are ready.
    // The two become ready in either order, depending on the browser cache.
    window.bkChartsReady = function(fn) {
        $(function() {
            var go = function() { setTimeout(function() { fn(H.charts.filter(Boolean)); }, 0); };
            if (document.readyState === 'complete') { go(); } else { $(window).on('load', go); }
        });
    };
    bkChartsReady(function(charts) {
        charts.forEach(function(c) {
            c.yAxis.forEach(function(a) { a.isDirty = true; });
            c.series.forEach(function(s) { s.isDirty = true; });
            c.redraw(false);
        });
    });
})();
