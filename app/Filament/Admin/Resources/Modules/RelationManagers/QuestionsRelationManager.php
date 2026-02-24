<?php

namespace App\Filament\Admin\Resources\Modules\RelationManagers;

use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Textarea::make('question_text')
                ->label('Isi Pertanyaan')
                ->required()
                ->columnSpanFull(),

            Forms\Components\TextInput::make('option_a')->required(),
            Forms\Components\TextInput::make('option_b')->required(),
            Forms\Components\TextInput::make('option_c')->required(),
            Forms\Components\TextInput::make('option_d'),

            Forms\Components\Select::make('correct_answer')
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
                    ->limit(80),

                Tables\Columns\TextColumn::make('correct_answer')
                    ->badge(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}