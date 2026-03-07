<?php

namespace App\Filament\Admin\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Employee;

class LeaderboardWidget extends BaseWidget
{
    protected static ?string $heading = '🏆 Leaderboard Karyawan';

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
            Employee::query()
            ->withSum(['trainingProgresses as total_score' => function ($query) {
            $query->where('status', 'completed');
        }], 'score')
            ->withCount(['trainingProgresses as modules_completed' => function ($query) {
            $query->where('status', 'completed');
        }])
        )
            ->columns([
            TextColumn::make('rank')
            ->label('#')
            ->rowIndex()
            ->width('50px'),

            TextColumn::make('name')
            ->label('Nama')
            ->searchable()
            ->weight('bold'),

            TextColumn::make('department')
            ->label('Departemen')
            ->badge()
            ->color('info'),

            TextColumn::make('modules_completed')
            ->label('Modul Selesai')
            ->alignCenter()
            ->suffix(' modul'),

            TextColumn::make('total_score')
            ->label('Total Skor')
            ->alignCenter()
            ->weight('bold')
            ->color('success')
            ->suffix(' poin')
            ->sortable(),
        ])
            ->defaultSort('total_score', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(10);
    }
}
