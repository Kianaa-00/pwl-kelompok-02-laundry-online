<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ServerTiming
{
    /**
     * Catat durasi total request dan query SQL khusus saat environment local/testing.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            return $next($request);
        }

        $startTime = microtime(true);
        $queryCount = 0;
        $queryTimeMs = 0.0;

        DB::listen(static function ($query) use (&$queryCount, &$queryTimeMs): void {
            $queryCount++;
            $queryTimeMs += $query->time;
        });

        $response = $next($request);

        $totalMs = (microtime(true) - $startTime) * 1000;

        $response->headers->set(
            'Server-Timing',
            sprintf('app;dur=%.1f, db;dur=%.1f;desc="%d queries"', $totalMs, $queryTimeMs, $queryCount)
        );
        $response->headers->set('X-DB-Query-Count', (string) $queryCount);

        return $response;
    }
}