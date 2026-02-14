<?php

namespace App\Filament\Admin\Resources\TrainingProgresses\Pages;

use App\Filament\Admin\Resources\TrainingProgressResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainingProgresses extends ListRecords
{
    protected static string $resource = TrainingProgressResource::class;

    protected function getHeaderActions(): array
    {
        // Removed CreateAction to make it read-only
        return [];
    }
}
