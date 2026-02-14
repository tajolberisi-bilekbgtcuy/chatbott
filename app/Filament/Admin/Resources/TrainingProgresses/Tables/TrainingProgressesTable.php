<?php

namespace App\Filament\Admin\Resources\TrainingProgresses\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingProgressesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Nama Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('module.title')
                    ->label('Modul Pelatihan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ongoing' => 'warning',
                        'completed' => 'success',
                        'failed' => 'danger',
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('score')
                    ->label('Skor')
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->label('Tanggal Selesai')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                // Filters for status or department can be added here later
            ])
            // Remove all actions to make it read-only
            ->recordActions([])
            ->toolbarActions([]);
    }
}
