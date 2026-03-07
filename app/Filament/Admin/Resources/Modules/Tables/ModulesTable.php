<?php

namespace App\Filament\Admin\Resources\Modules\Tables;

use App\Jobs\GenerateQuestionsForModuleJob;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ModulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('order_priority', 'asc')
            ->emptyStateHeading('Belum Ada Modul Pelatihan')
            ->emptyStateDescription('Buat modul dan tambahkan materi untuk mulai melatih AI.')
            ->columns([
            TextColumn::make('title')
            ->label('Judul Modul')
            ->icon('heroicon-o-book-open')
            ->searchable()
            ->sortable(),

            TextColumn::make('department')
            ->label('Departemen')
            ->badge()
            ->color(fn(string $state): string => match ($state) {
            'HRD' => 'warning',
            'Produksi' => 'success',
            'Gudang' => 'danger',
            'IT Support' => 'info',
            default => 'gray',
        })
            ->default('General (Semua)')
            ->sortable()
            ->searchable(),

            TextColumn::make('order_priority')
            ->label('Urutan')
            ->badge()
            ->color('gray')
            ->sortable(),

            TextColumn::make('updated_at')
            ->label('Terakhir Diubah')
            ->dateTime('d M Y H:i')
            ->sortable(),
        ])
            ->filters([
            //
        ])
            ->actions([
            Action::make('generate_questions')
            ->label('Generate Soal AI')
            ->icon('heroicon-o-sparkles')
            ->requiresConfirmation()
            ->modalHeading('Generate Soal dengan AI')
            ->modalDescription(
            'Apakah Anda yakin? Ini akan menghapus semua soal yang ada untuk modul ini dan menggantinya dengan yang baru dari AI. Proses ini berjalan di latar belakang.'
        )
            ->action(function ($record) {
            GenerateQuestionsForModuleJob::dispatch($record->id);

            Notification::make()
                ->title('Proses Dimulai')
                ->success()
                ->body('AI sedang membuat soal. Refresh halaman beberapa saat lagi untuk melihat hasilnya.')
                ->send();
        }),

            EditAction::make(),
        ])
            ->bulkActions([
            BulkActionGroup::make([
                DeleteBulkAction::make(),
            ]),
        ]);
    }
}
