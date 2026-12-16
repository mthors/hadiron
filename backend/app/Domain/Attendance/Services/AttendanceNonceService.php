<?php

namespace App\Domain\Attendance\Services;

use Illuminate\Support\Facades\Redis;

class AttendanceNonceService
{
    private const TTL_SECONDS = 120;

    public function generate(string $employeeId): string
    {
        $nonce = bin2hex(random_bytes(24));
        Redis::connection()->setex($this->key($employeeId, $nonce), self::TTL_SECONDS, '1');

        return $nonce;
    }

    public function consume(string $employeeId, string $nonce): bool
    {
        if ($nonce === '') {
            return false;
        }

        return (int) Redis::connection()->del($this->key($employeeId, $nonce)) === 1;
    }

    private function key(string $employeeId, string $nonce): string
    {
        return "attendance:nonce:{$employeeId}:{$nonce}";
    }
}
