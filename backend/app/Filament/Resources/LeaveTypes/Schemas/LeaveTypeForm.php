<?php

namespace App\Filament\Resources\LeaveTypes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LeaveTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('code')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                TextInput::make('annual_entitlement')
                    ->numeric()
                    ->minValue(0)
                    ->nullable(),
                Toggle::make('requires_documentation')
                    ->default(false),
                Toggle::make('is_paid')
                    ->default(true),
                Toggle::make('is_active')
                    ->default(true),
            ]);
    }
}
