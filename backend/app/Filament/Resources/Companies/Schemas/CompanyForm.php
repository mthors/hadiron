<?php

namespace App\Filament\Resources\Companies\Schemas;

use DateTimeZone;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        $timezones = array_combine(
            DateTimeZone::listIdentifiers(),
            DateTimeZone::listIdentifiers(),
        );

        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('legal_name')
                    ->maxLength(255),
                TextInput::make('business_registration_number')
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->tel()
                    ->maxLength(50),
                Textarea::make('address')
                    ->rows(3)
                    ->columnSpanFull(),
                Select::make('timezone')
                    ->options($timezones)
                    ->searchable()
                    ->default('Asia/Jakarta')
                    ->required(),
                TextInput::make('locale')
                    ->default('id-ID')
                    ->required()
                    ->maxLength(20),
                TextInput::make('currency')
                    ->default('IDR')
                    ->required()
                    ->maxLength(10),
                FileUpload::make('logo_path')
                    ->label('Company Logo')
                    ->disk('private')
                    ->directory('company-logos')
                    ->visibility('private')
                    ->image()
                    ->maxSize(2048),
            ]);
    }
}
