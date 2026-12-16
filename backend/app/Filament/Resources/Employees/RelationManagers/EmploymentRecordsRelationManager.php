<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class EmploymentRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'employmentRecords';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employment_type')
                    ->options([
                        'PERMANENT' => 'Permanent',
                        'CONTRACT' => 'Contract',
                        'PROBATION' => 'Probation',
                        'INTERNSHIP' => 'Internship',
                    ])
                    ->required(),
                TextInput::make('contract_number')
                    ->maxLength(255),
                DatePicker::make('start_date')
                    ->required(),
                DatePicker::make('end_date')
                    ->nullable(),
                Select::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'COMPLETED' => 'Completed',
                        'TERMINATED' => 'Terminated',
                    ])
                    ->default('ACTIVE')
                    ->required(),
                TextInput::make('basic_salary')
                    ->label('Basic Salary (IDR)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->visible(fn (): bool => Auth::user()?->can('view_employee_salary') ?? false)
                    ->disabled(fn (): bool => ! (Auth::user()?->can('manage_employee_salary') ?? false))
                    ->dehydrated(fn (): bool => Auth::user()?->can('manage_employee_salary') ?? false),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('employment_type')
            ->columns([
                TextColumn::make('employment_type')
                    ->searchable(),
                TextColumn::make('contract_number')
                    ->placeholder('-'),
                TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->date()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('basic_salary')
                    ->label('Basic Salary (IDR)')
                    ->numeric()
                    ->visible(fn (): bool => Auth::user()?->can('view_employee_salary') ?? false),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
