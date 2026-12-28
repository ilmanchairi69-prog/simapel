@php
    $visitStats = \Illuminate\Support\Facades\Cache::remember('simapel_site_visit_stats_v2', 30, function (): array {
        try {
            $now = now();
            $today = $now->toDateString();
            $yesterday = $now->copy()->subDay()->toDateString();
            $weekStart = $now->copy()->startOfWeek()->toDateString();
            $lastWeekStart = $now->copy()->subWeek()->startOfWeek()->toDateString();
            $lastWeekEnd = $now->copy()->subWeek()->endOfWeek()->toDateString();
            $monthStart = $now->copy()->startOfMonth()->toDateString();
            $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
            $lastMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

            return [
                'today' => \Illuminate\Support\Facades\DB::table('site_visits')->where('visit_date', $today)->count(),
                'yesterday' => \Illuminate\Support\Facades\DB::table('site_visits')->where('visit_date', $yesterday)->count(),
                'week' => \Illuminate\Support\Facades\DB::table('site_visits')->where('visit_date', '>=', $weekStart)->count(),
                'last_week' => \Illuminate\Support\Facades\DB::table('site_visits')->whereBetween('visit_date', [$lastWeekStart, $lastWeekEnd])->count(),
                'month' => \Illuminate\Support\Facades\DB::table('site_visits')->where('visit_date', '>=', $monthStart)->count(),
                'last_month' => \Illuminate\Support\Facades\DB::table('site_visits')->whereBetween('visit_date', [$lastMonthStart, $lastMonthEnd])->count(),
                'total' => \Illuminate\Support\Facades\DB::table('site_visits')->count(),
            ];
        } catch (\Throwable) {
            return [
                'today' => 0,
                'yesterday' => 0,
                'week' => 0,
                'last_week' => 0,
                'month' => 0,
                'last_month' => 0,
                'total' => 0,
            ];
        }
    });
@endphp

<div class="visitor-widget" data-visitor-widget>
    <div id="visitor-stats-card" class="visitor-card" role="dialog" aria-label="Jumlah Kunjungan" hidden>
        <div class="visitor-card-head">
            <span class="visitor-card-title">Jumlah Kunjungan</span>
            <button type="button" class="dialog-close visitor-close" data-visitor-close aria-label="Tutup">&times;</button>
        </div>
        <div class="visitor-list">
            <div class="visitor-row">
                <span class="visitor-stat-label">Hari Ini</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['today'], 0, ',', '.') }}</strong>
            </div>
            <div class="visitor-row">
                <span class="visitor-stat-label">Kemarin</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['yesterday'], 0, ',', '.') }}</strong>
            </div>
            <div class="visitor-row">
                <span class="visitor-stat-label">Minggu Ini</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['week'], 0, ',', '.') }}</strong>
            </div>
            <div class="visitor-row">
                <span class="visitor-stat-label">Minggu Lalu</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['last_week'], 0, ',', '.') }}</strong>
            </div>
            <div class="visitor-row">
                <span class="visitor-stat-label">Bulan Ini</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['month'], 0, ',', '.') }}</strong>
            </div>
            <div class="visitor-row">
                <span class="visitor-stat-label">Bulan Lalu</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['last_month'], 0, ',', '.') }}</strong>
            </div>
            <div class="visitor-row">
                <span class="visitor-stat-label">Total Kunjungan</span>
                <strong class="visitor-stat-value">{{ number_format($visitStats['total'], 0, ',', '.') }}</strong>
            </div>
        </div>
        <p class="visitor-footnote">Terhitung sejak pencatatan dimulai.</p>
    </div>

    <button type="button" class="visitor-pill" data-visitor-toggle aria-expanded="false" aria-controls="visitor-stats-card">
        <span class="visitor-dot" aria-hidden="true"></span>
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <line x1="2" y1="12" x2="22" y2="12" />
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
        </svg>
        <span>Kunjungan · {{ number_format($visitStats['today'], 0, ',', '.') }} Hari Ini</span>
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="18 15 12 9 6 15" />
        </svg>
    </button>
</div>
