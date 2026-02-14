<?php

namespace App\Filament\Admin\Resources\Modules\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    public function form(Form $form): Form
    {
        // For simplicity when creating/editing from the module page,
        // we'll just use a simple form. The full form is available in the main "Questions" menu.
        return $form
            ->schema([
                Forms\Components\Textarea::make('question_text')
                    ->label('Isi Pertanyaan')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('option_a')->label('Opsi A')->required(),
                Forms\Components\TextInput::make('option_b')->label('Opsi B')->required(),
                Forms\Components\TextInput::make('option_c')->label('Opsi C')->required(),
                Forms\Components\TextInput::make('option_d')->label('Opsi D (Opsional)'),
                Forms\Components\Select::make('correct_answer')
                    ->label('Kunci Jawaban Benar')
                    ->options([
                        'a' => 'Opsi A',
                        'b' => 'Opsi B',
                        'c' => 'Opsi C',
                        'd' => 'Opsi D',
                    ])
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question_text')
            ->columns([
                Tables\Columns\TextColumn::make('question_text')
                    ->label('Isi Pertanyaan')
                    ->limit(80),
                Tables\Columns\TextColumn::make('correct_answer')
                    ->label('Jawaban')
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
