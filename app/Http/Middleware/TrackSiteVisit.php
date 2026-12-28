<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->isMethod('GET')
            && ! $request->expectsJson()
            && ! $request->ajax()
            && ! $request->is('api/*', 'up')
        ) {
            $this->recordVisit($request);
        }

        return $next($request);
    }

    private function recordVisit(Request $request): void
    {
        try {
            $today = now()->toDateString();
            $now = now();
            $rawIdentifier = $request->hasSession() ? $request->session()->getId() : ($request->ip() ?? 'unknown');
            $visitorHash = hash('sha256', $today.'|'.$rawIdentifier.'|'.config('app.key'));

            DB::table('site_visits')->updateOrInsert(
                [
                    'visit_date' => $today,
                    'visitor_hash' => $visitorHash,
                ],
                [
                    'last_seen_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            Cache::forget('simapel_site_visit_stats_v2');
        } catch (\Throwable) {
            try {
                DB::statement('CREATE TABLE IF NOT EXISTS site_visits (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    visit_date DATE NOT NULL,
                    visitor_hash VARCHAR(64) NOT NULL,
                    last_seen_at TIMESTAMP NULL DEFAULT NULL,
                    created_at TIMESTAMP NULL DEFAULT NULL,
                    updated_at TIMESTAMP NULL DEFAULT NULL,
                    UNIQUE KEY site_visits_date_hash_unique (visit_date, visitor_hash),
                    KEY site_visits_last_seen_index (last_seen_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
            } catch (\Throwable) {
                // Abaikan jika gagal membuat tabel.
            }
        }
    }
}
