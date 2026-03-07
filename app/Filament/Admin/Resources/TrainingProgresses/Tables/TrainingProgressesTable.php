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
            ->striped()
            ->defaultSort('completed_at', 'desc')
            ->emptyStateHeading('Belum Ada Progres')
            ->emptyStateDescription('Saat ini belum ada karyawan yang memulai atau menyelesaikan materi pelatihan.')
            ->columns([
            TextColumn::make('employee.name')
            ->label('Nama Karyawan')
            ->icon('heroicon-o-user')
            ->searchable()
            ->sortable(),

            TextColumn::make('module.title')
            ->label('Modul Pelatihan')
            ->icon('heroicon-o-book-open')
            ->searchable()
            ->sortable(),

            TextColumn::make('status')
            ->label('Status')
            ->badge()
            ->icon(fn(string $state): string => match ($state) {
            'ongoing' => 'heroicon-o-clock',
            'completed' => 'heroicon-o-check-circle',
            'failed' => 'heroicon-o-x-circle',
            default => 'heroicon-o-question-mark-circle',
        })
            ->color(fn(string $state): string => match ($state) {
            'ongoing' => 'gray',
            'completed' => 'success',
            'failed' => 'danger',
            default => 'gray',
        })
            ->searchable()
            ->sortable(),

            TextColumn::make('score')
            ->label('Skor')
            ->badge()
            ->color(fn($state): string => $state >= 70 ? 'success' : 'danger')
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
            ->actions([
            Action::make('download_certificate')
            ->label('Unduh Sertifikat')
            ->icon('heroicon-o-document-arrow-down')
            ->color('success')
            ->visible(fn($record) => $record->status === 'completed' && $record->certificate_path)
            ->action(fn($record) => \Illuminate\Support\Facades\Storage::disk('public')->download($record->certificate_path)),
        ])
            ->bulkActions([]); // nonaktifkan bulk action
    }
}
