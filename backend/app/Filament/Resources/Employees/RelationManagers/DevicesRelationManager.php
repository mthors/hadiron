<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use App\Domain\Employees\Actions\ApproveDeviceAction;
use App\Domain\Employees\Actions\RegisterDeviceAction;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class DevicesRelationManager extends RelationManager
{
    protected static string $relationship = 'devices';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('device_identifier')
                    ->required()
                    ->maxLength(255),
                Select::make('platform')
                    ->options([
                        'android' => 'Android',
                        'ios' => 'iOS',
                    ])
                    ->required(),
                TextInput::make('device_name')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('device_name')
            ->columns([
                TextColumn::make('device_name')
                    ->searchable(),
                TextColumn::make('device_identifier')
                    ->searchable(),
                TextColumn::make('platform'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('registered_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextColumn::make('revoked_at')
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data): Model {
                        /** @var Employee $employee */
                        $employee = $this->getOwnerRecord();

                        return app(RegisterDeviceAction::class)->execute(
                            employee: $employee,
                            deviceIdentifier: $data['device_identifier'],
                            platform: $data['platform'],
                            deviceName: $data['device_name'],
                        );
                    }),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (EmployeeDevice $record): bool => $record->status === DeviceStatus::PENDING_APPROVAL
                        && (Auth::user()?->can('approve', $record) ?? false))
                    ->action(function (EmployeeDevice $record): void {
                        $approver = Auth::user();

                        if ($approver !== null) {
                            app(ApproveDeviceAction::class)->execute($record, $approver);
                        }
                    }),
            ]);
    }
}
