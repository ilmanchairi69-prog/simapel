@extends('layouts.app')

@section('title', 'Pelatihan')

@section('content')
<div class="page-head">
    <div>
        <h1>Pelatihan</h1>
        <p>Informasi pelatihan per tim kerja.</p>
    </div>
    <div class="row">
        <a class="btn btn-outline" href="{{ route('trainings.export', array_merge(request()->only(['team', 'status', 'from', 'to']), ['format' => 'xls'])) }}">Export Excel (.xls)</a>
        <a class="btn btn-outline" href="{{ route('trainings.export', array_merge(request()->only(['team', 'status', 'from', 'to']), ['format' => 'print'])) }}" target="_blank" rel="noopener">Export PDF / Cetak</a>
        <a class="btn btn-outline" href="{{ route('trainings.export', array_merge(request()->only(['team', 'status', 'from', 'to']), ['format' => 'zip'])) }}">Export Folder Pertanggungjawaban (.zip)</a>
        @can('create-training')
            <a class="btn" href="{{ route('trainings.create') }}">＋ Draft pelatihan</a>
        @endcan
    </div>
</div>

<section class="card" aria-labelledby="list-heading">
    <div class="between mb-10 flex-wrap gap-10">
        <h2 id="list-heading">Daftar pelatihan</h2>
        @if (! empty($filters['team']) || ! empty($filters['status']) || $selectedMonth !== null || $selectedYear !== null || ! empty($filters['q']))
            <span class="badge blue">Filter aktif</span>
        @endif
    </div>
    @if ($trainings->isEmpty())
        <div class="empty">Belum ada pelatihan yang sesuai filter.</div>
    @else
        @php
            $fmtRange = static function ($start, $end): string {
                if ($start === null && $end === null) {
                    return 'Belum dijadwalkan';
                }
                if ($start === null) {
                    return 's.d. '.$end->translatedFormat('j M Y');
                }
                if ($end === null || $start->format('Y-m-d') === $end->format('Y-m-d')) {
                    return $start->translatedFormat('j M Y');
                }
                if ($start->format('Y-m') === $end->format('Y-m')) {
                    return $start->format('j').'–'.$end->translatedFormat('j M Y');
                }
                if ($start->format('Y') === $end->format('Y')) {
                    return $start->translatedFormat('j M').' – '.$end->translatedFormat('j M Y');
                }

                return $start->translatedFormat('j M Y').' – '.$end->translatedFormat('j M Y');
            };
            $agendaGroups = $trainings->getCollection()->groupBy(function ($t): string {
                return $t->training_start !== null
                    ? $t->training_start->translatedFormat('F Y')
                    : 'Belum Dijadwalkan';
            });
        @endphp
        <div class="agenda-list">
            @foreach ($agendaGroups as $monthLabel => $groupItems)
                <div class="agenda-group">
                    <div class="agenda-month-head">{{ $monthLabel }}</div>
                    @foreach ($groupItems as $training)
                        @php($tc = strtolower($training->team->code->value))
                        @php($teamClass = in_array($tc, ['asn', 'dta', 'kdd'], true) ? 'team-'.$tc : '')
                        <div class="agenda-row">
                            <div class="agenda-day-col">
                                @if ($training->training_start)
                                    <span class="agenda-day-num">{{ $training->training_start->format('j') }}</span>
                                    <span class="agenda-day-wd">{{ $training->training_start->translatedFormat('D') }}</span>
                                @else
                                    <span class="agenda-day-num muted">—</span>
                                    <span class="agenda-day-wd">Draft</span>
                                @endif
                            </div>
                            <article class="agenda-card">
                                <div class="agenda-card-top">
                                    <span class="calendar-pill {{ $teamClass }}">{{ $training->team->code->value }}</span>
                                    <span class="muted">{{ $fmtRange($training->training_start, $training->training_end) }}</span>
                                    @if ($sopStatus[$training->team->code->value]['missing'])
                                        <x-sop.missing-badge :team="$training->team->code->value" />
                                    @endif
                                </div>
                                <a class="agenda-card-title" href="{{ route('trainings.show', $training) }}">{{ $training->name }}</a>
                                <div class="muted agenda-card-meta">
                                    {{ $training->partner_location ?: ($training->partner?->name ?: ($training->region?->label() ?? 'Lokasi belum diisi')) }}
                                    @if ($training->level)
                                        · {{ $training->level->fullLabel() }}
                                    @endif
                                </div>
                                <div class="pill-row mt-8">
                                    <x-training.status-badges :training="$training" :phase="$phases->for($training)" />
                                    @if (($alerts[$training->id] ?? []) !== [])
                                        <x-training.alert-badges :alerts="$alerts[$training->id]" />
                                    @endif
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
        {{ $trainings->links('partials.pagination') }}
    @endif
</section>

<button type="button" class="sticky-trapezoid-tab" data-drawer-toggle="trainings-filter-drawer" aria-expanded="false" aria-controls="trainings-filter-drawer" aria-label="Buka panel Filter Pelatihan" title="Filter Pelatihan">
    <svg viewBox="0 0 28 160" width="28" height="160" aria-hidden="true">
        <path d="M28 0 L28 160 L8 144 Q0 138 0 126 L0 34 Q0 22 8 16 Z" />
    </svg>
</button>

<div class="settings-drawer-backdrop" data-drawer-backdrop="trainings-filter-drawer" data-drawer-close="trainings-filter-drawer"></div>

<aside id="trainings-filter-drawer" class="settings-drawer" aria-label="Panel Filter Pelatihan">
    <div class="settings-drawer-head">
        <h2>Filter Pelatihan</h2>
        <div class="settings-drawer-actions">
            <a class="btn btn-outline btn-sm drawer-icon-btn" href="{{ route('trainings.index') }}" aria-label="Reset filter" title="Reset filter">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36" />
                    <polyline points="21 3 21 9 15 9" />
                </svg>
            </a>
            <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-drawer-close="trainings-filter-drawer" aria-label="Tutup" title="Tutup">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
    </div>
    <div class="settings-drawer-body">
        <form method="GET" action="{{ route('trainings.index') }}" class="stack" data-auto-filter>
            <div class="field">
                <label for="filter-q">Nama pelatihan</label>
                <input id="filter-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama pelatihan…">
            </div>
            <div class="field">
                <label for="team">Tim kerja</label>
                <select id="team" name="team">
                    <option value="">Semua tim</option>
                    @foreach ($teamCodes as $code)
                        <option value="{{ $code->value }}" @selected(($filters['team'] ?? null) === $code->value)>{{ $code->defaultName() }} ({{ $code->value }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <optgroup label="Status administrasi">
                        @foreach ($statuses as $case)
                            <option value="{{ $case->value }}" @selected(($filters['status'] ?? null) === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Status waktu">
                        @foreach ($phaseCases as $case)
                            <option value="{{ $case->value }}" @selected(($filters['status'] ?? null) === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="field">
                <label for="filter-month">Bulan</label>
                <select id="filter-month" name="month">
                    <option value="">Semua Bulan</option>
                    @foreach ($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected($selectedMonth === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="filter-year">Tahun</label>
                <select id="filter-year" name="year">
                    <option value="">Semua Tahun</option>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($selectedYear === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</aside>
@endsection
