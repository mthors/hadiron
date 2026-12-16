<?php

namespace App\Domain\Audit\Models;

use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAction extends Model
{
    use HasFactory;
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'request_type',
        'request_id',
        'approver_user_id',
        'action',
        'comments',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'request_type' => ApprovalRequestType::class,
            'action' => ApprovalActionType::class,
            'acted_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
