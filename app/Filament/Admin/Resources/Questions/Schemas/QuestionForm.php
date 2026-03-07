<?php

namespace App\Filament\Admin\Resources\Questions\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class QuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

            Section::make('Detail Pertanyaan')
            ->description('Pilih modul terkait dan isikan pertanyaan.')
            ->icon('heroicon-o-question-mark-circle')
            ->aside()
            ->schema([

                Select::make('module_id')
                ->relationship('module', 'title')
                ->searchable()
                ->preload()
                ->prefixIcon('heroicon-o-book-open')
                ->label('Pilih Modul Induk')
                ->required(),

                Textarea::make('question_text')
                ->label('Isi Pertanyaan')
                ->required()
                ->rows(4)
                ->columnSpanFull(),

                Textarea::make('explanation')
                ->label('Penjelasan Jawaban (Opsional)')
                ->hint('Disarankan untuk mengisi agar peserta mengerti kenapa jawaban tersebut benar.')
                ->rows(3)
                ->nullable()
                ->columnSpanFull(),

            ])
            ->columns(1),

            Section::make('Opsi Jawaban')
            ->description('Isi opsi jawaban dan pilih salah satu sebagai kunci jawaban yang benar.')
            ->icon('heroicon-o-list-bullet')
            ->aside()
            ->schema([

                TextInput::make('option_a')
                ->label('Opsi A')
                ->prefix('A')
                ->required()
                ->columnSpanFull(),

                TextInput::make('option_b')
                ->label('Opsi B')
                ->prefix('B')
                ->required()
                ->columnSpanFull(),

                TextInput::make('option_c')
                ->label('Opsi C')
                ->prefix('C')
                ->required()
                ->columnSpanFull(),

                TextInput::make('option_d')
                ->label('Opsi D (Opsional)')
                ->prefix('D')
                ->nullable()
                ->columnSpanFull(),

                Select::make('correct_answer')
                ->label('Kunci Jawaban Benar')
                ->prefixIcon('heroicon-o-check-circle')
                ->options([
                    'a' => 'Opsi A',
                    'b' => 'Opsi B',
                    'c' => 'Opsi C',
                    'd' => 'Opsi D',
                ])
                ->required()
                ->columnSpanFull(),

            ])
            ->columns(2),

        ]);
    }
}