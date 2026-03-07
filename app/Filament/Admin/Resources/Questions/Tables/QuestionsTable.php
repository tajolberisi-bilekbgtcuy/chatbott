<?php

namespace App\Filament\Admin\Resources\Questions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuestionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('Modul Belum Memiliki Soal')
            ->emptyStateDescription('Tambahkan soal secara manual atau gunakan fitur Generate AI di halaman Modul.')
            ->columns([
            TextColumn::make('question_text')
            ->label('Isi Pertanyaan')
            ->limit(50)
            ->wrap()
            ->searchable(),
            TextColumn::make('module.title')
            ->label('Modul')
            ->badge()
            ->color('gray')
            ->searchable()
            ->sortable(),
            TextColumn::make('updated_at')
            ->label('Terakhir Diubah')
            ->dateTime('d M Y H:i')
            ->sortable(),
        ])
            ->filters([
            //
        ])
            ->recordActions([
            EditAction::make(),
        ])
            ->bulkActions([
            BulkActionGroup::make([
                DeleteBulkAction::make(),
            ]),
        ]);
    }
}
