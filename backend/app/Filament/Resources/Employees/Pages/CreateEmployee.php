<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $createUserAccount = (bool) ($data['create_user_account'] ?? false);
        unset($data['create_user_account']);

        return app(CreateEmployeeAction::class)->execute($data, $createUserAccount);
    }
}
