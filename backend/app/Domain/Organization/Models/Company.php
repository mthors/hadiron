<?php

namespace App\Domain\Organization\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'name',
        'legal_name',
        'business_registration_number',
        'email',
        'phone',
        'address',
        'timezone',
        'locale',
        'currency',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'timezone' => 'string',
            'locale' => 'string',
            'currency' => 'string',
        ];
    }
}
