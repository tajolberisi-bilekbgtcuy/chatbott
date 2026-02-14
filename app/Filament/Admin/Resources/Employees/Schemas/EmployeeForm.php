<?php

namespace App\Filament\Admin\Resources\Employees\Schemas;

use Filament\Schemas\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Select;
use Filament\Schemas\Components\TextInput;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Profil')
                    ->description('Lengkapi data diri dan foto karyawan untuk memudahkan identifikasi.')
                    ->schema([
                        // Fitur Utama: Upload Foto Profil untuk membedakan nama yang sama
                        FileUpload::make('profile_picture')
                            ->label('Foto Profil')
                            ->image()
                            ->avatar() // Tampilan bulat agar konsisten dengan tabel
                            ->directory('employees') // Folder di storage/app/public/employees
                            ->imageEditor() // Memungkinkan HRD memotong foto agar pas
                            ->columnSpanFull(),

                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->placeholder('Masukkan nama lengkap karyawan')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('employee_id_number')
                            ->label('NIK / Nomor Induk')
                            ->placeholder('Contoh: 123456789')
                            ->required()
                            ->unique(ignoreRecord: true),

                        TextInput::make('whatsapp_no')
                            ->label('Nomor WhatsApp')
                            ->placeholder('Contoh: 08123456789')
                            ->tel()
                            ->required()
                            ->unique(ignoreRecord: true),

                        Select::make('department')
                            ->label('Departemen')
                            ->options([
                                'HRD' => 'HRD',
                                'Produksi' => 'Produksi',
                                'Gudang' => 'Gudang',
                                'IT Support' => 'IT Support',
                            ])
                            ->required()
                            ->native(false), // Tampilan dropdown lebih modern
                    ])->columns(2),
            ]);
    }
}