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
                    ->schema([

                        Select::make('module_id')
                            ->relationship('module', 'title')
                            ->searchable()
                            ->preload()
                            ->label('Pilih Modul Induk')
                            ->required(),

                        Textarea::make('question_text')
                            ->label('Isi Pertanyaan')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),

                        Textarea::make('explanation')
                            ->label('Penjelasan Jawaban (Opsional)')
                            ->rows(3)
                            ->nullable()
                            ->columnSpanFull(),

                    ])
                    ->columns(1),

                Section::make('Opsi Jawaban')
                    ->description('Isi opsi jawaban dan pilih salah satu sebagai kunci jawaban yang benar.')
                    ->schema([

                        TextInput::make('option_a')
                            ->label('Opsi A')
                            ->required(),

                        TextInput::make('option_b')
                            ->label('Opsi B')
                            ->required(),

                        TextInput::make('option_c')
                            ->label('Opsi C')
                            ->required(),

                        TextInput::make('option_d')
                            ->label('Opsi D (Opsional)')
                            ->nullable(),

                        Select::make('correct_answer')
                            ->label('Kunci Jawaban Benar')
                            ->options([
                                'a' => 'Opsi A',
                                'b' => 'Opsi B',
                                'c' => 'Opsi C',
                                'd' => 'Opsi D',
                            ])
                            ->required(),

                    ])
                    ->columns(2),

            ]);
    }
}