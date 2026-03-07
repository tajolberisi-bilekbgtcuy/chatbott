<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrainingProgresses\Pages;
use App\Filament\Admin\Resources\TrainingProgresses\Tables\TrainingProgressesTable;
use App\Models\TrainingProgress;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TrainingProgressResource extends Resource
{
    protected static ?string $model = TrainingProgress::class;

    protected static ?string $recordTitleAttribute = 'id'; // Placeholder

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Sumber Daya Manusia';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = \App\Models\TrainingProgress::where('status', 'ongoing')->count();
        return $count > 0 ? (string)$count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning'; // Shows up as orange/yellow to get attention
    }

    // This resource is for reporting only. We will not define a form.
    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return TrainingProgressesTable::configure($table);
    }

    public static function getPages(): array
    {
        // Making it read-only by only allowing the list page.
        return [
            'index' => Pages\ListTrainingProgresses::route('/'),
        ];
    }
}
