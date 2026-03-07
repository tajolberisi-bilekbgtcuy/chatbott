<?php

namespace App\Filament\Admin\Widgets;

use App\Models\TrainingProgress;
use Filament\Widgets\ChartWidget;

class TrainingProgressStatusChart extends ChartWidget
{
    protected ?string $heading = 'Garis Besar Status Pelatihan';

    protected static ?int $sort = 2; // Order on dashboard

    protected function getData(): array
    {
        $completed = TrainingProgress::where('status', 'completed')->count();
        $ongoing = TrainingProgress::where('status', 'ongoing')->count();
        $failed = TrainingProgress::where('status', 'failed')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Total Pelatihan',
                    'data' => [$completed, $ongoing, $failed],
                    'backgroundColor' => [
                        '#10b981', // emerald-500 (Success)
                        '#94a3b8', // slate-400 (Ongoing)
                        '#f43f5e', // rose-500 (Failed)
                    ],
                ],
            ],
            'labels' => ['Selesai', 'Sedang Berjalan', 'Gagal'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
