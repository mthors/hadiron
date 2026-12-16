<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');

            Redis::connection()->ping();

            $probe = '.health-probe-'.Str::uuid()->toString();
            $written = Storage::disk('private')->put($probe, 'ok');
            if (! $written) {
                return response()->json(['status' => 'degraded'], 503);
            }
            Storage::disk('private')->delete($probe);

            return response()->json(['status' => 'ok'], 200);
        } catch (Throwable) {
            return response()->json(['status' => 'degraded'], 503);
        }
    }
}
