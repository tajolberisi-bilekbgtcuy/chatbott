<?php

namespace App\Filament\Admin\Resources\TrainingProgresses\Tables;

use App\Exports\TrainingProgressExport;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Maatwebsite\Excel\Facades\Excel;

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
                        default => 'gray',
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
                // filter bisa ditambahkan nanti
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Ekspor ke Excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function () {
                        return Excel::download(
                            new TrainingProgressExport(),
                            'laporan-progres-training.xlsx'
                        );
                    }),
            ])
            ->actions([])       // read-only
            ->bulkActions([]);  // nonaktifkan bulk action
    }
}
