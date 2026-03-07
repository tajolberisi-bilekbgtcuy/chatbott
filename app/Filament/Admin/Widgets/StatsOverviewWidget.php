<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Employee;
use App\Models\Module;
use App\Models\TrainingProgress;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalEmployees = Employee::count();
        $totalModules = Module::count();
        $totalCertificates = TrainingProgress::where('status', 'completed')
            ->whereNotNull('certificate_path')
            ->count();
        $ongoingTrainings = TrainingProgress::where('status', 'ongoing')->count();

        return [
            Stat::make('Total Karyawan', $totalEmployees)
            ->description('Karyawan terdaftar')
            ->descriptionIcon('heroicon-o-users')
            ->color('primary')
            ->chart($this->getEmployeeTrend()),

            Stat::make('Total Modul', $totalModules)
            ->description('Modul pelatihan aktif')
            ->descriptionIcon('heroicon-o-book-open')
            ->color('info'),

            Stat::make('Sertifikat Terbit', $totalCertificates)
            ->description('Sertifikat yang telah diterbitkan')
            ->descriptionIcon('heroicon-o-academic-cap')
            ->color('success')
            ->chart($this->getCertificateTrend()),

            Stat::make('Training Aktif', $ongoingTrainings)
            ->description('Training sedang berlangsung')
            ->descriptionIcon('heroicon-o-arrow-path')
            ->color('warning'),
        ];
    }

    /**
     * Mini trend line for employees (last 6 months)
     */
    private function getEmployeeTrend(): array
    {
        $data = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $data[] = Employee::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }
        return $data;
    }

    /**
     * Mini trend line for certificates (last 6 months)
     */
    private function getCertificateTrend(): array
    {
        $data = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $data[] = TrainingProgress::where('status', 'completed')
                ->whereNotNull('certificate_path')
                ->whereYear('completed_at', $date->year)
                ->whereMonth('completed_at', $date->month)
                ->count();
        }
        return $data;
    }
}
