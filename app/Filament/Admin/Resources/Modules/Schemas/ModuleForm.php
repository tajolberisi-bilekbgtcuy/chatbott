<?php

namespace App\Filament\Admin\Resources\Modules\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;

class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Detail Modul Pelatihan')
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
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required(),
                ]),

            Section::make('Materi Pembelajaran')
                ->schema([
                    FileUpload::make('pdf_file')
                        ->label('Upload File PDF')
                        ->directory('modules/pdfs')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->downloadable()
                        ->openable()
                        ->nullable(),

                    TextInput::make('youtube_url')
                        ->label('Link YouTube')
                        ->url()
                        ->placeholder('https://youtube.com/watch?v=xxxx')
                        ->nullable(),
                ]),

        ]);
    }
}