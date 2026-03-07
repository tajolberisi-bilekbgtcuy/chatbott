<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Employee;
use App\Models\TrainingProgress;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class CompletionRateByDepartmentChart extends ChartWidget
{
    protected ?string $heading = 'Tingkat Penyelesaian per Departemen';

    protected static ?int $sort = 5;

    protected function getData(): array
    {
        // Get all departments that have employees
        $departments = Employee::select('department')
            ->distinct()
            ->whereNotNull('department')
            ->pluck('department');

        $labels = [];
        $completedData = [];
        $ongoingData = [];

        foreach ($departments as $department) {
            $employeeIds = Employee::where('department', $department)->pluck('id');

            $completed = TrainingProgress::whereIn('employee_id', $employeeIds)
                ->where('status', 'completed')
                ->count();

            $ongoing = TrainingProgress::whereIn('employee_id', $employeeIds)
                ->where('status', 'ongoing')
                ->count();

            $labels[] = \Illuminate\Support\Str::limit($department, 20);
            $completedData[] = $completed;
            $ongoingData[] = $ongoing;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Selesai',
                    'data' => $completedData,
                    'backgroundColor' => '#10b981',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Sedang Berjalan',
                    'data' => $ongoingData,
                    'backgroundColor' => '#f59e0b',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => false,
                ],
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah Training',
                    ],
                ],
            ],
        ];
    }
}
