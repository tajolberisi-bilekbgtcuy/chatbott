<?php

namespace App\Filament\Admin\Resources\Modules\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\DateTimePicker;

class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Detail Modul Pelatihan')
            ->description('Judul utama dan prioritas urutan tampil.')
            ->icon('heroicon-o-book-open')
            ->aside()
            ->schema([
                TextInput::make('title')
                ->label('Judul Modul')
                ->prefixIcon('heroicon-o-document-text')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

                \Filament\Forms\Components\Select::make('department')
                ->label('Peruntukan Departemen (Opsional)')
                ->options([
                    'HRD' => 'HRD',
                    'Produksi' => 'Produksi',
                    'Gudang' => 'Gudang',
                    'IT Support' => 'IT Support',
                ])
                ->nullable()
                ->helperText('Kosongkan jika materi ini wajib dipelajari oleh seluruh departemen (Pusat/General).')
                ->columnSpanFull(),

                Textarea::make('description')
                ->label('Deskripsi Singkat')
                ->rows(3)
                ->columnSpanFull(),

                TextInput::make('order_priority')
                ->label('Urutan Modul')
                ->prefixIcon('heroicon-o-list-bullet')
                ->numeric()
                ->default(1)
                ->minValue(1)
                ->required(),

                DateTimePicker::make('deadline')
                ->label('Batas Waktu / Deadline')
                ->prefixIcon('heroicon-o-calendar')
                ->helperText('Tentukan batas waktu pengerjaan modul ini (opsional).')
                ->nullable()
                ->columnSpanFull(),
            ]),

            Section::make('Materi Pembelajaran')
            ->description('File unduhan atau link video tutorial terkait modul ini.')
            ->icon('heroicon-o-academic-cap')
            ->aside()
            ->schema([
                FileUpload::make('pdf_file')
                ->label('Upload File PDF')
                ->directory('modules/pdfs')
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize(10240)
                ->helperText('Maksimum ukuran file: 10MB.')
                ->downloadable()
                ->openable()
                ->nullable()
                ->columnSpanFull(),

                TextInput::make('youtube_url')
                ->label('Link YouTube')
                ->prefixIcon('heroicon-o-video-camera')
                ->url()
                ->placeholder('https://youtube.com/watch?v=xxxx')
                ->helperText('Link valid untuk video penjelasan materi (opsional).')
                ->nullable()
                ->columnSpanFull(),
            ])
            ->columns(2),

        ]);
    }
}