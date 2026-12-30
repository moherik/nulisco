<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->maxLength(255),
                TextInput::make('slug')
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('status')
                    ->options(PostStatus::class)
                    ->default(PostStatus::Published)
                    ->required(),
                Select::make('visibility')
                    ->options(PostVisibility::class)
                    ->default(PostVisibility::Public)
                    ->required(),
                Textarea::make('excerpt')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->rows(12)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
