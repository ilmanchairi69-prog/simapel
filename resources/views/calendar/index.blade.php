@extends('layouts.app')

@section('title', 'Kalender Pelatihan')

@section('content')
<div class="page-head">
    <div>
        <h1>Kalender &amp; Agenda Pelatihan</h1>
        <p>Pantau jadwal pelatihan BLSDM Komdigi Yogyakarta secara visual, lengkap dengan rekap matriks dan daftar kegiatan.</p>
    </div>
</div>

    <section id="cal-monthly" class="card" aria-label="Kalender bulanan pelatihan">
        <div class="cal-head">
            <div>
                <div class="cal-kicker">JADWAL KEGIATAN</div>
                <h2 id="cal-active-title">{{ $monthsData[($month ?? (int) $today->format('n')) - 1]['name'] ?? 'Desember' }} {{ $year }}</h2>
                <p class="muted">Geser kanan/kiri atau pilih tanggal untuk melihat kegiatan.</p>
            </div>
        </div>
        <div class="cal-carousel" data-initial-slide="#cal-month-{{ $month ?? (int) $today->format('n') }}" aria-label="Geser kanan atau kiri untuk pindah bulan">
            @foreach ($monthsData as $mSlide)
                <div id="cal-month-{{ $mSlide['month'] }}" class="cal-slide" data-month-num="{{ $mSlide['month'] }}" data-month-title="{{ $mSlide['name'] }} {{ $year }}">

                    <div class="cal-month-grid" role="grid" aria-label="Kalender {{ $mSlide['name'] }} {{ $year }}">
                        <div class="cal-weekdays" role="row">
                            <div class="cal-wd sun">Min</div>
                            <div class="cal-wd">Sen</div>
                            <div class="cal-wd">Sel</div>
                            <div class="cal-wd">Rab</div>
                            <div class="cal-wd">Kam</div>
                            <div class="cal-wd">Jum</div>
                            <div class="cal-wd sat">Sab</div>
                        </div>
                        @foreach ($mSlide['weeks'] as $week)
                            <div class="cal-week" role="row">
                                @foreach ($week as $cell)
                                    @php($hasItems = count($cell['items']) > 0)
                                    <a href="{{ route('calendar.index', ['year' => $year, 'month' => $mSlide['month'], 'date' => $cell['key'], 'team' => $teamFilter, 'tab' => 'calendar']) }}#cal-month-{{ $mSlide['month'] }}"
                                       @class([
                                           'cal-day',
                                           'out-month' => ! $cell['inMonth'],
                                           'is-today' => $cell['isToday'],
                                           'is-selected' => $cell['isSelected'],
                                           'has-items' => $hasItems,
                                       ])
                                       role="gridcell"
                                       @if ($cell['isSelected']) aria-selected="true" @endif>
                                        <span class="cal-day-num">{{ $cell['day'] }}</span>
                                        @if ($hasItems)
                                            <span class="cal-day-dots" aria-label="{{ count($cell['items']) }} pelatihan">
                                                @foreach (array_slice($cell['items'], 0, 3) as $dotItem)
                                                    @php($dc = strtolower($dotItem->team?->code?->value ?? 'other'))
                                                    @php($dcClass = in_array($dc, ['dea', 'gta', 'ta', 'vsga'], true) ? 'dot-'.$dc : 'dot-other')
                                                    <span class="cal-dot {{ $dcClass }}"></span>
                                                @endforeach
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="cal-bottom-bar">
            <a class="btn btn-outline cal-today-btn" href="{{ route('calendar.index', ['year' => (int) $today->format('Y'), 'month' => (int) $today->format('n'), 'date' => $today->format('Y-m-d'), 'team' => $teamFilter, 'tab' => 'calendar']) }}#cal-month-{{ (int) $today->format('n') }}" title="Hari Ini" aria-label="Hari Ini"><span class="cal-today-icon" aria-hidden="true"><span class="cal-today-top"></span><span class="cal-today-num">{{ (int) $today->format('j') }}</span></span></a>
            @php($shortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'])
            <div class="cal-month-pills" role="navigation" aria-label="Navigasi bulan {{ $year }}">
                <span class="cal-year-divider">{{ $year }}</span>
                @foreach ($shortMonths as $mNum => $mLabel)
                    <a href="#cal-month-{{ $mNum }}"
                       @class(['cal-month-pill', 'is-active' => $mNum === ($month ?? (int) $today->format('n'))])
                       data-slide-index="{{ $mNum }}"
                       aria-pressed="{{ $mNum === ($month ?? (int) $today->format('n')) ? 'true' : 'false' }}">{{ $mLabel }}</a>
                @endforeach
                @if ($year < 2035)
                    <span class="cal-year-divider">{{ $year + 1 }}</span>
                    <a href="{{ route('calendar.index', ['year' => $year + 1, 'month' => 1, 'team' => $teamFilter, 'tab' => 'calendar']) }}#cal-month-1"
                       class="cal-month-pill"
                       aria-pressed="false">Jan</a>
                @endif
            </div>
        </div>

        <div class="cal-selected-panel">
            <h3>{{ $selectedDate->translatedFormat('l, d F Y') }}</h3>
            @if ($selectedItems === [])
                <p class="muted">Tidak ada kegiatan pelatihan pada tanggal ini.</p>
                @if ($canCreate && $selectedDate->greaterThanOrEqualTo($today))
                    @php($createParams = ['year' => (int) $selectedDate->format('Y'), 'month' => (int) $selectedDate->format('n'), 'day' => (int) $selectedDate->format('j')])
                    @if ($teamFilter)
                        @php($createParams['team'] = $teamFilter)
                    @endif
                    <a class="btn btn-outline mt-10" href="{{ route('trainings.create', $createParams) }}">+ Tambah Draft di Bulan {{ $monthName }}</a>
                @endif
            @else
                <div class="cal-agenda-list">
                    @foreach ($selectedItems as $item)
                        @php($code = strtolower($item->team?->code?->value ?? 'other'))
                        @php($academyClass = in_array($code, ['dea', 'gta', 'ta', 'vsga'], true) ? 'academy-'.$code : 'academy-other')
                        @php($targetCount = $item->participant_target ?? $item->registration_quota)
                        <article class="cal-agenda-card">
                            <div class="cal-agenda-date">
                                <span class="cal-agenda-dd">{{ $item->training_start?->format('d') ?? '--' }}</span>
                                <span class="cal-agenda-mm">{{ mb_strtoupper($item->training_start?->translatedFormat('M Y') ?? '-') }}</span>
                            </div>
                            <div class="cal-agenda-body">
                                <div class="cal-agenda-meta">
                                    <span class="calendar-pill {{ $academyClass }}">{{ $item->team?->code?->value ?? 'N/A' }}</span>
                                    @if ($targetCount)
                                    @endif
                                </div>
                                <h4 class="cal-agenda-title">{{ $item->name }}</h4>
                                <p class="muted cal-agenda-loc">
                                    {{ $item->partner_location ?: ($item->partner?->name ?: ($item->region?->label() ?? 'Lokasi belum diisi')) }}
                                    @if ($item->training_start && $item->training_end && $item->training_end->ne($item->training_start))
                                        · {{ $item->training_start->format('d/m/Y') }} – {{ $item->training_end->format('d/m/Y') }}
                                    @endif
                                </p>
                                <a class="cal-agenda-link" href="{{ route('trainings.show', $item) }}">Lihat detail →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

<button type="button" class="sticky-trapezoid-tab" data-drawer-toggle="calendar-filter-drawer" aria-expanded="false" aria-controls="calendar-filter-drawer" aria-label="Buka panel Filter Kalender" title="Filter & Pencarian Kalender">
    <svg viewBox="0 0 28 160" width="28" height="160" aria-hidden="true">
        <path d="M28 0 L28 160 L8 144 Q0 138 0 126 L0 34 Q0 22 8 16 Z" />
    </svg>
</button>

<div class="settings-drawer-backdrop" data-drawer-backdrop="calendar-filter-drawer" data-drawer-close="calendar-filter-drawer"></div>

<aside id="calendar-filter-drawer" class="settings-drawer" aria-label="Panel Filter Kalender">
    <div class="settings-drawer-head">
        <h2>Filter &amp; Pencarian</h2>
        <div class="settings-drawer-actions">
            <a class="btn btn-outline btn-sm drawer-icon-btn" href="{{ route('calendar.index') }}" aria-label="Reset filter" title="Reset filter">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36" />
                    <polyline points="21 3 21 9 15 9" />
                </svg>
            </a>
            <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-drawer-close="calendar-filter-drawer" aria-label="Tutup" title="Tutup">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
    </div>
    <div class="settings-drawer-body">
        <form method="GET" action="{{ route('calendar.index') }}" class="stack" data-auto-filter>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="field">
                <label for="calendar-year">Tahun</label>
                <select id="calendar-year" name="year">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="calendar-month">Bulan</label>
                <select id="calendar-month" name="month">
                    @foreach ($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected($month === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="calendar-team">Tim kerja</label>
                <select id="calendar-team" name="team">
                    <option value="">Semua tim</option>
                    @foreach ($teamCodes as $code)
                        <option value="{{ $code->value }}" @selected($teamFilter === $code->value)>{{ $code->defaultName() }} ({{ $code->value }})</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</aside>
@endsection
