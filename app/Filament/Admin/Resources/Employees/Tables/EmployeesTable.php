<?php

namespace App\Filament\Admin\Resources\Employees\Tables;

use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                // Kolom Foto Profil untuk membedakan nama yang sama
                ImageColumn::make('profile_picture')
                    ->label('Foto')
                    ->circular() // Tampilan bulat agar estetik
                    ->defaultImageUrl(url('/images/default-avatar.png')), // Opsional: jika foto kosong

                TextColumn::make('name')
                    ->label('Nama Karyawan')
                    ->searchable() // Memudahkan HRD mencari nama spesifik
                    ->sortable(),

                TextColumn::make('employee_id_number')
                    ->label('NIK')
                    ->copyable() // Memudahkan HRD menyalin NIK
                    ->searchable()
                    ->sortable(),

                TextColumn::make('whatsapp_no')
                    ->label('WhatsApp')
                    ->searchable(),

                TextColumn::make('department')
                    ->label('Departemen')
                    ->badge() // Menampilkan dalam bentuk badge agar rapi
                    ->color('info')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tgl Terdaftar')
                    ->dateTime('d M Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Anda bisa menambahkan filter departemen di sini nanti
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}