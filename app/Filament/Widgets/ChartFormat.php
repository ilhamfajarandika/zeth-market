<?php

namespace App\Filament\Widgets;

use Filament\Support\RawJs;

/**
 * Opsi Chart.js bersama untuk grafik dashboard yang nilainya Rupiah.
 */
final class ChartFormat
{
    /**
     * @param  'x'|'y'  $axis  sumbu nilai; 'x' berarti batang horizontal
     */
    public static function rupiahOptions(string $axis): RawJs
    {
        $indexAxis = $axis === 'x' ? 'y' : 'x';

        return RawJs::make(<<<JS
            {
                indexAxis: '{$indexAxis}',
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => ' ' + new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(context.parsed.{$axis}),
                        },
                    },
                },
                scales: {
                    {$axis}: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => 'Rp' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value),
                        },
                    },
                },
            }
            JS);
    }
}
