<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('username')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                TextInput::make('email')
                    ->label('Alamat email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                Textarea::make('bio')
                    ->rows(4)
                    ->columnSpanFull(),
                TextInput::make('website')
                    ->url()
                    ->maxLength(255),
                Toggle::make('is_admin')
                    ->label('Administrator'),
                DateTimePicker::make('suspended_at')
                    ->label('Ditangguhkan pada'),
            ]);
    }
}
