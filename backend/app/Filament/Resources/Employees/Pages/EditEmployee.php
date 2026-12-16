<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Domain\Employees\Actions\UpdateEmployeeAction;
use App\Domain\Employees\Models\Employee;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $createUserAccount = (bool) ($data['create_user_account'] ?? false);
        unset($data['create_user_account']);

        /** @var Employee $record */
        return app(UpdateEmployeeAction::class)->execute($record, $data, $createUserAccount);
    }
}
