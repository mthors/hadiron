<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Domain\Employees\Enums\EmploymentStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('employee_number')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                TextInput::make('first_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('last_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('phone')
                    ->tel()
                    ->required()
                    ->maxLength(50),
                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('position_id')
                    ->relationship('position', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('primary_work_location_id')
                    ->relationship('primaryWorkLocation', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('supervisor_employee_id')
                    ->label('Supervisor')
                    ->relationship('supervisor', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->full_name)
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('employment_status')
                    ->options(EmploymentStatus::options())
                    ->default(EmploymentStatus::ACTIVE->value)
                    ->required(),
                DatePicker::make('hire_date')
                    ->required(),
                DatePicker::make('termination_date')
                    ->nullable(),
                DatePicker::make('date_of_birth')
                    ->nullable(),
                Select::make('gender')
                    ->options([
                        'male' => 'Male',
                        'female' => 'Female',
                    ])
                    ->nullable(),
                Textarea::make('address')
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('emergency_contact_name')
                    ->maxLength(255),
                TextInput::make('emergency_contact_phone')
                    ->tel()
                    ->maxLength(50),
                FileUpload::make('profile_photo_path')
                    ->label('Profile Photo')
                    ->disk('private')
                    ->directory('employee-photos')
                    ->visibility('private')
                    ->image()
                    ->maxSize(2048),
                Toggle::make('create_user_account')
                    ->label('Create Linked User Account')
                    ->dehydrated(true)
                    ->visible(fn ($record): bool => $record === null || $record->user_id === null),
            ]);
    }
}
