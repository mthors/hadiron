<?php

namespace App\Filament\Resources\EmployeeSchedules\Pages;

use App\Domain\Employees\Models\Employee;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Scheduling\Actions\GenerateEmployeeSchedulesAction;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\Shift;
use App\Filament\Resources\EmployeeSchedules\EmployeeScheduleResource;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListEmployeeSchedules extends ListRecords
{
    protected static string $resource = EmployeeScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('generateSchedules')
                ->label('Generate Schedules')
                ->color('primary')
                ->form([
                    Select::make('employee_ids')
                        ->label('Employees')
                        ->options(fn (): array => Employee::query()
                            ->orderBy('first_name')
                            ->get()
                            ->mapWithKeys(fn (Employee $employee): array => [$employee->id => "{$employee->employee_number} — {$employee->full_name}"])
                            ->all())
                        ->multiple()
                        ->searchable()
                        ->required(),
                    Select::make('shift_id')
                        ->label('Shift')
                        ->options(fn (): array => Shift::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->required(),
                    Select::make('work_location_id')
                        ->label('Work Location')
                        ->options(fn (): array => WorkLocation::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->required(),
                    DatePicker::make('start_date')
                        ->required(),
                    DatePicker::make('end_date')
                        ->required(),
                    Select::make('schedule_status')
                        ->options(ScheduleStatus::options())
                        ->default(ScheduleStatus::PUBLISHED->value)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $shift = Shift::findOrFail($data['shift_id']);
                    $location = WorkLocation::findOrFail($data['work_location_id']);

                    $created = app(GenerateEmployeeSchedulesAction::class)->execute(
                        employeeIds: $data['employee_ids'],
                        shift: $shift,
                        workLocation: $location,
                        startDate: CarbonImmutable::parse($data['start_date']),
                        endDate: CarbonImmutable::parse($data['end_date']),
                        createdBy: Auth::user(),
                        status: ScheduleStatus::from($data['schedule_status']),
                    );

                    Notification::make()
                        ->title("Generated {$created->count()} schedule(s).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
