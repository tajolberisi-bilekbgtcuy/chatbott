<?php

namespace App\Filament\Admin\Widgets;

use App\Models\TrainingProgress;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ModulePopularityChart extends ChartWidget
{
    protected ?string $heading = 'Modul Paling Populer';

    protected static ?int $sort = 6;

    protected function getData(): array
    {
        $results = TrainingProgress::query()
            ->join('modules', 'training_progress.current_module_id', '=', 'modules.id')
            ->select(
            'modules.title',
            DB::raw('COUNT(DISTINCT training_progress.employee_id) as participant_count')
        )
            ->groupBy('modules.id', 'modules.title')
            ->orderByDesc('participant_count')
            ->limit(10)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Peserta',
                    'data' => $results->pluck('participant_count')->toArray(),
                    'backgroundColor' => [
                        '#3b82f6', // blue
                        '#06b6d4', // cyan
                        '#14b8a6', // teal
                        '#22c55e', // green
                        '#84cc16', // lime
                        '#eab308', // yellow
                        '#f97316', // orange
                        '#ef4444', // red
                        '#ec4899', // pink
                        '#8b5cf6', // violet
                    ],
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $results->pluck('title')->map(function ($title) {
            return \Illuminate\Support\Str::limit($title, 25);
        })->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah Peserta',
                    ],
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                ],
            ],
        ];
    }
}
