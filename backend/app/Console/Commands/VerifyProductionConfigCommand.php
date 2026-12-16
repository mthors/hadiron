<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class VerifyProductionConfigCommand extends Command
{
    protected $signature = 'app:verify-production-config';

    protected $description = 'Verify production security settings, storage writability, and DB/Redis connectivity';

    public function handle(): int
    {
        $failures = [];

        if (config('app.debug') === true) {
            $failures[] = 'APP_DEBUG must be false in production.';
        }

        if (empty(config('app.key'))) {
            $failures[] = 'APP_KEY is not set.';
        }

        if (config('app.env') === 'production' && config('session.secure') !== true) {
            $failures[] = 'SESSION_SECURE_COOKIE must be true in production.';
        }

        try {
            $probe = '.verify-probe-'.Str::uuid()->toString();
            if (! Storage::disk('private')->put($probe, 'ok')) {
                $failures[] = 'Private storage disk is not writable.';
            } else {
                Storage::disk('private')->delete($probe);
            }
        } catch (Throwable $e) {
            $failures[] = 'Private storage check failed: '.$e->getMessage();
        }

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            $failures[] = 'PostgreSQL connection failed: '.$e->getMessage();
        }

        try {
            Redis::connection()->ping();
        } catch (Throwable $e) {
            $failures[] = 'Redis connection failed: '.$e->getMessage();
        }

        if ($failures !== []) {
            foreach ($failures as $failure) {
                $this->error($failure);
            }

            return self::FAILURE;
        }

        $this->info('All production configuration checks passed.');

        return self::SUCCESS;
    }
}
