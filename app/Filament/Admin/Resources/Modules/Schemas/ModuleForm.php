<?php

namespace App\Filament\Admin\Resources\Modules\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Textarea;
use Filament\Schemas\Components\TextInput;
use Filament\Schemas\Schema;

class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Modul Pelatihan')
                    ->description('Masukkan judul, deskripsi, dan urutan modul untuk kurikulum.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Modul')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi Singkat')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('order_priority')
                            ->label('Urutan Modul')
                            ->required()
                            ->numeric()
                            ->default(1)
                            ->minValue(1),
                    ]),
            ]);
    }
}
