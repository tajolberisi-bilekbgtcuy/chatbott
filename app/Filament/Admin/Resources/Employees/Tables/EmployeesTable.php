<?php

namespace App\Filament\Admin\Resources\Employees\Tables;

use Filament\Tables\Table;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('profile_picture')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl(url('/images/default-avatar.png')),

                TextColumn::make('name')
                    ->label('Nama Karyawan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee_id_number')
                    ->label('NIK')
                    ->copyable()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('whatsapp_no')
                    ->label('WhatsApp')
                    ->searchable(),

                TextColumn::make('department')
                    ->label('Departemen')
                    ->badge()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tgl Terdaftar')
                    ->dateTime('d M Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            // ✅ Action per row
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])

            // ✅ Bulk action tetap pakai ini
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }
}
