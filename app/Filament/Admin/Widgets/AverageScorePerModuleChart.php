<?php

namespace App\Filament\Admin\Widgets;

use App\Models\TrainingProgress;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AverageScorePerModuleChart extends ChartWidget
{
    protected ?string $heading = 'Rata-rata Skor per Modul';

    protected static ?int $sort = 4;

    protected function getData(): array
    {
        $results = TrainingProgress::query()
            ->join('modules', 'training_progress.current_module_id', '=', 'modules.id')
            ->where('training_progress.status', 'completed')
            ->select(
            'modules.title',
            DB::raw('ROUND(AVG(training_progress.score), 1) as avg_score')
        )
            ->groupBy('modules.id', 'modules.title')
            ->orderBy('avg_score', 'desc')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Rata-rata Skor',
                    'data' => $results->pluck('avg_score')->toArray(),
                    'backgroundColor' => [
                        '#6366f1', // indigo
                        '#8b5cf6', // violet
                        '#a78bfa', // violet-400
                        '#c084fc', // purple-400
                        '#d946ef', // fuchsia-500
                        '#e879f9', // fuchsia-400
                        '#f0abfc', // fuchsia-300
                        '#7c3aed', // violet-600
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
                        'text' => 'Skor',
                    ],
                ],
            ],
        ];
    }
}
