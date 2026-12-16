<?php

namespace App\Filament\Resources\WorkLocations\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WorkLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Textarea::make('address')
                    ->required()
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('latitude')
                    ->numeric()
                    ->minValue(-90)
                    ->maxValue(90)
                    ->step(0.0000001)
                    ->required(),
                TextInput::make('longitude')
                    ->numeric()
                    ->minValue(-180)
                    ->maxValue(180)
                    ->step(0.0000001)
                    ->required(),
                TextInput::make('geofence_radius_meters')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(100)
                    ->required(),
                TextInput::make('maximum_gps_accuracy_meters')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(30)
                    ->required(),
                Toggle::make('allow_low_accuracy_flag')
                    ->default(false),
                TextInput::make('flagged_accuracy_ceiling_meters')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(80)
                    ->required(),
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),
            ]);
    }
}
