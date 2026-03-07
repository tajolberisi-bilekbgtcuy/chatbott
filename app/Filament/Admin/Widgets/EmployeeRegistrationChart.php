<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Employee;
use Filament\Widgets\ChartWidget;

class EmployeeRegistrationChart extends ChartWidget
{
    protected ?string $heading = 'Grafik Penerimaan Karyawan (6 Bulan Terakhir)';

    protected static ?int $sort = 3; // Order on dashboard

    protected function getData(): array
    {
        $months = [];
        $data = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y'); // ex: Jan 2024

            $count = Employee::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();

            $data[] = $count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Karyawan Baru',
                    'data' => $data,
                    'backgroundColor' => '#3b82f6', // blue-500
                    'borderColor' => '#3b82f6',
                    'fill' => 'start',
                ],
            ],
            'labels' => $months,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
