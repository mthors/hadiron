<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Organization\Models\Company;
use Illuminate\Http\JsonResponse;

class ServerInfoController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $company = Company::query()->first();

        return $this->success([
            'company_name' => $company?->name ?? config('app.name', 'Hadiron'),
            'timezone' => $company?->timezone ?? 'Asia/Jakarta',
            'api_version' => 'v1',
        ]);
    }
}
