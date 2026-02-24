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
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Modul')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('order_priority')
                    ->label('Urutan')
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
