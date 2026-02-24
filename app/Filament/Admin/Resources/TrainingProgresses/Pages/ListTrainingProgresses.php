<?php

namespace App\Filament\Admin\Resources\TrainingProgresses\Pages;

use App\Exports\TrainingProgressExport;
use App\Filament\Admin\Resources\TrainingProgressResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListTrainingProgresses extends ListRecords
{
    protected static string $resource = TrainingProgressResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export Laporan')
                ->icon('heroicon-o-document-arrow-down')
                ->action(function () {
                    return Excel::download(
                        new TrainingProgressExport,
                        'laporan-training-progress-' . now()->format('Y-m-d') . '.xlsx'
                    );
                }),
        ];
    }
}