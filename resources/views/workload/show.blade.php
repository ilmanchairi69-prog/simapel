@extends('layouts.app')

@section('title', 'Beban Kerja Pegawai')

@section('content')
@php
    $gcalUrl = static function ($item) use ($locationMap): string {
        $exec = $item->conflictRange();
        $reminderDate = $exec->start->modify('-1 day');
        $startStr = $reminderDate->format('Ymd').'T210000';
        $endStr = $reminderDate->format('Ymd').'T211500';
        $totalDays = max(1, (int) $exec->start->diff($exec->end)->days + 1);
        $schedLabel = $exec->start->format('Y-m-d') === $exec->end->format('Y-m-d')
            ? $exec->start->format('d-m-Y')
            : $exec->start->format('d-m-Y').' s.d. '.$exec->end->format('d-m-Y');
        $loc = $locationMap[$item->trainingId] ?? '';

        $detailLines = [
            'Pelatihan: '.$item->trainingName.' ('.$item->teamCode.')',
            'Jadwal Pelaksanaan: '.$schedLabel.' (08.00–16.00 WIB)',
        ];
        if ($loc !== '') {
            $detailLines[] = 'Lokasi: '.$loc;
        }
        $detailLines[] = 'Peran: '.$item->role->label();
        $detailLines[] = 'Detail: '.route('trainings.show', $item->trainingId);
        $detailLines[] = 'Pengingat persiapan H-1 dari SIMAPEL BLSDM Komdigi Yogyakarta.';

        $params = [
            'action' => 'TEMPLATE',
            'text' => '[Besok 08.00] Persiapan: '.$item->trainingName,
            'dates' => $startStr.'/'.$endStr,
            'ctz' => 'Asia/Jakarta',
            'details' => implode("\n", $detailLines),
        ];
        if ($loc !== '') {
            $params['location'] = $loc;
        }
        if ($totalDays > 1) {
            $params['recur'] = 'RRULE:FREQ=DAILY;COUNT='.$totalDays;
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    };
@endphp
<div class="page-head">
    <div>
        <h1>{{ $employee?->name ?? 'Pegawai' }}</h1>
        <p>Penugasan {{ $range->longLabel() }}{{ $employee?->jabatan ? ' · '.$employee->jabatan : '' }}</p>
    </div>
    @if ($canViewAllWorkloads)
        <a class="btn btn-outline" href="{{ route('workload.index', $query) }}">← Beban Kerja</a>
    @else
        <a class="btn btn-outline workload-back-dashboard" href="{{ route('dashboard') }}">← Dashboard</a>
    @endif
</div>

<section class="card mb-16" aria-label="Kalender pelaksanaan pegawai">
    <div class="cal-head">
        <div>
            <div class="cal-kicker">KALENDER PELAKSANAAN</div>
            <h2 id="cal-active-title">{{ $monthsData[0]['name'] ?? 'Desember' }} {{ $monthsData[0]['year'] ?? '' }}</h2>
            <p class="muted">Pilih tanggal untuk melihat detail pelatihan pegawai.</p>
        </div>
    </div>
    <div class="cal-carousel" data-initial-slide="#cal-month-1" aria-label="Geser kanan atau kiri untuk pindah bulan">
        @foreach ($monthsData as $mSlide)
            <div id="cal-month-{{ $mSlide['index'] }}" class="cal-slide" data-month-num="{{ $mSlide['index'] }}" data-month-title="{{ $mSlide['name'] }} {{ $mSlide['year'] }}">

                <div class="cal-month-grid" role="grid" aria-label="Kalender {{ $mSlide['name'] }} {{ $mSlide['year'] }}">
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
                        <div class="cal-week-block">
                            <div class="cal-week" role="row">
                                @foreach ($week['days'] as $cell)
                                    <a href="{{ route('workload.show', ['employee' => $employee?->id ?? request()->route('employee')] + $query + ['date' => $cell['key']]) }}#cal-month-{{ $mSlide['index'] }}"
                                       @class([
                                           'cal-day',
                                           'cal-day-bar-mode',
                                           'out-month' => ! $cell['inMonth'],
                                           'is-today' => $cell['isToday'],
                                           'is-selected' => $cell['isSelected'],
                                           'is-conflict' => $cell['isConflict'],
                                       ])
                                       role="gridcell"
                                       @if ($cell['isSelected']) aria-selected="true" @endif>
                                        <span class="cal-day-num">{{ $cell['day'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                            @php
                                $weekStartKey = $week['days'][0]['key'];
                                $weekEndKey = $week['days'][6]['key'];
                                $weekBars = [];
                                foreach ($items as $wItem) {
                                    $wExec = $wItem->conflictRange();
                                    $wS = $wExec->start->format('Y-m-d');
                                    $wE = $wExec->end->format('Y-m-d');
                                    if ($wS <= $weekEndKey && $wE >= $weekStartKey) {
                                        $cS = $wS > $weekStartKey ? $wS : $weekStartKey;
                                        $cE = $wE < $weekEndKey ? $wE : $weekEndKey;
                                        $sIdx = 1;
                                        $eIdx = 7;
                                        foreach ($week['days'] as $dIdx => $dCell) {
                                            if ($dCell['key'] === $cS) $sIdx = $dIdx + 1;
                                            if ($dCell['key'] === $cE) $eIdx = $dIdx + 1;
                                        }
                                        $weekBars[] = [
                                            'start' => $sIdx,
                                            'span' => max(1, $eIdx - $sIdx + 1),
                                            'item' => $wItem,
                                        ];
                                    }
                                }
                            @endphp
                            @if ($weekBars !== [])
                                <div class="cal-week-bars">
                                    @foreach ($weekBars as $bar)
                                        <a href="{{ route('trainings.show', $bar['item']->trainingId) }}"
                                           class="cal-span-bar cal-cs-{{ $bar['start'] }} cal-sp-{{ $bar['span'] }}"
                                           title="{{ $bar['item']->teamCode }} · {{ $bar['item']->trainingName }}">{{ $bar['item']->teamCode }} · {{ $bar['item']->trainingName }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    @php
        $wToday = now('Asia/Jakarta');
        $wShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $prevYear = null;
    @endphp
    <div class="cal-bottom-bar">
        <a class="btn btn-outline cal-today-btn" href="{{ route('workload.show', ['employee' => $employee?->id ?? request()->route('employee')] + $query + ['date' => $wToday->format('Y-m-d')]) }}#cal-month-1" title="Hari Ini" aria-label="Hari Ini"><span class="cal-today-icon" aria-hidden="true"><span class="cal-today-top"></span><span class="cal-today-num">{{ (int) $wToday->format('j') }}</span></span></a>
        <div class="cal-month-pills" role="navigation" aria-label="Navigasi bulan pelaksanaan">
            @foreach ($monthsData as $mSlide)
                @if ($prevYear !== $mSlide['year'])
                    <span class="cal-year-divider">{{ $mSlide['year'] }}</span>
                    @php $prevYear = $mSlide['year']; @endphp
                @endif
                <a href="#cal-month-{{ $mSlide['index'] }}"
                   @class(['cal-month-pill', 'is-active' => $mSlide['index'] === 1])
                   data-slide-index="{{ $mSlide['index'] }}"
                   aria-pressed="{{ $mSlide['index'] === 1 ? 'true' : 'false' }}">{{ $wShort[(int) ($mSlide['month'] ?? $mSlide['index'])] ?? mb_substr($mSlide['name'], 0, 3) }}</a>
            @endforeach
        </div>
    </div>

    <div class="cal-selected-panel">
        <div class="row">
            <h3>{{ $selectedDate->translatedFormat('l, d F Y') }}</h3>
            @if ($selectedIsConflict)
                <span class="badge warning">⚠ Bentrok Pelaksanaan</span>
            @endif
        </div>
        @if ($selectedItems === [])
            <p class="muted">Tidak ada pelaksanaan pelatihan pada tanggal ini.</p>
        @else
            <div class="cal-agenda-list">
                @foreach ($selectedItems as $item)
                    <article class="cal-agenda-card">
                        <div class="cal-agenda-date">
                            <span class="cal-agenda-dd">{{ $selectedDate->format('d') }}</span>
                            <span class="cal-agenda-mm">{{ $selectedDate->translatedFormat('M') }}</span>
                        </div>
                        <div class="cal-agenda-body">
                            <div class="row mb-6">
                                <span class="badge">{{ $item->teamCode }}</span>
                                <span @class(['badge', 'success' => $item->role === \App\Domain\Workload\WorkloadRole::Admin, 'blue' => in_array($item->role, [\App\Domain\Workload\WorkloadRole::Ketua, \App\Domain\Workload\WorkloadRole::Sekretaris], true)])>{{ $item->role->label() }}</span>
                                @if ($item->role->countsForConflict() && in_array($item->trainingId, $conflicts, true))
                                    <span class="badge warning">⚠ Beririsan</span>
                                @endif
                            </div>
                            <h4 class="cal-agenda-title">{{ $item->trainingName }}</h4>
                            <p class="muted cal-agenda-loc">Pelaksanaan: {{ $item->conflictRange()->label() }}</p>
                            <div class="row">
                                <a class="cal-agenda-link" href="{{ route('trainings.show', $item->trainingId) }}">Lihat detail →</a>
                                @if ($isOwnProfile)
                                    <a class="btn btn-outline btn-sm gcal-btn" href="{{ $gcalUrl($item) }}" target="_blank" rel="noopener noreferrer" title="Tambahkan ke Google Calendar" aria-label="Tambahkan ke Google Calendar"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3" fill="#ffffff" stroke="#dadce0" stroke-width="1"/><path d="M3 6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v3H3V6z" fill="#4285f4"/><path d="M18 3h-3v6h6V6a3 3 0 0 0-3-3z" fill="#1967d2"/><path d="M18 9h3v9l-3 3V9z" fill="#fbbc04"/><path d="M3 18v-3h12v6H6a3 3 0 0 1-3-3z" fill="#34a853"/><path d="M15 15h6l-6 6v-6z" fill="#ea4335"/><rect x="7" y="8" width="10" height="9" rx="1" fill="#ffffff"/><text x="12" y="15" text-anchor="middle" font-size="7" font-weight="700" fill="#1967d2">31</text></svg></a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
@php
    $showGrouped = [];
    foreach ($items as $item) {
        $exec = $item->conflictRange();
        $cStart = \Carbon\CarbonImmutable::instance($exec->start);
        $mKey = $cStart->format('Y-m');
        if (! isset($showGrouped[$mKey])) {
            $showGrouped[$mKey] = [
                'label' => $cStart->translatedFormat('F Y'),
                'items' => [],
            ];
        }
        $showGrouped[$mKey]['items'][] = $item;
    }
    ksort($showGrouped);
@endphp
<section class="card mt-20" aria-labelledby="workload-agenda-list-heading">
    <div class="between mb-12">
        <div>
            <h2 id="workload-agenda-list-heading">Daftar Beban Kerja</h2>
            <p class="muted">Urutan jadwal pelatihan {{ $employee->name }} per bulan, lengkap dengan penanda jadwal beririsan.</p>
        </div>
    </div>

    @if ($showGrouped === [])
        <div class="empty">Tidak ada penugasan pelatihan pada periode ini.</div>
    @else
        <div class="agenda-list">
            @foreach ($showGrouped as $group)
                <div class="agenda-group">
                    <div class="agenda-month-head">{{ $group['label'] }}</div>
                    @foreach ($group['items'] as $item)
                        @php
                            $exec = $item->conflictRange();
                            $cStart = \Carbon\CarbonImmutable::instance($exec->start);
                            $cEnd = \Carbon\CarbonImmutable::instance($exec->end);
                            $conflictWith = [];
                            if ($item->role->countsForConflict()) {
                                foreach ($items as $other) {
                                    if ($other->trainingId !== $item->trainingId
                                        && $other->role->countsForConflict()
                                        && $item->role->conflictsWith($other->role)
                                        && $item->conflictRange()->overlaps($other->conflictRange())) {
                                        $s = $item->conflictRange()->start > $other->conflictRange()->start
                                            ? $item->conflictRange()->start
                                            : $other->conflictRange()->start;
                                        $e = $item->conflictRange()->end < $other->conflictRange()->end
                                            ? $item->conflictRange()->end
                                            : $other->conflictRange()->end;
                                        $ov = $s->format('Y-m-d') === $e->format('Y-m-d')
                                            ? $s->format('d/m')
                                            : ($s->format('Y-m') === $e->format('Y-m')
                                                ? $s->format('j').'–'.$e->format('j M')
                                                : $s->format('j M').' – '.$e->format('j M'));
                                        $conflictWith[$other->trainingId] = $other->trainingName.' ('.$ov.')';
                                    }
                                }
                            }
                            $isOverlap = $conflictWith !== [] || ($item->role->countsForConflict() && in_array($item->trainingId, $conflicts, true));
                        @endphp
                        <div class="agenda-row" data-date="{{ $cStart->format('Y-m-d') }}">
                            <div class="agenda-day-col">
                                <span class="agenda-day-num">{{ $cStart->format('j') }}</span>
                                <span class="agenda-day-wd">{{ $cStart->translatedFormat('D') }}</span>
                            </div>
                            <div class="agenda-card">
                                <div class="agenda-card-top">
                                    <a class="agenda-card-title" href="{{ route('trainings.show', $item->trainingId) }}">{{ $item->trainingName }}</a>
                                    <div class="row">
                                        @if ($conflictWith !== [])
                                            <span class="badge warning">⚠ Beririsan: {{ implode(', ', $conflictWith) }}</span>
                                        @elseif ($isOverlap)
                                            <span class="badge warning">⚠ Beririsan</span>
                                        @endif
                                        <span class="badge blue">{{ $item->role->label() }}</span>
                                    </div>
                                </div>
                                <div class="agenda-card-meta">
                                    <span>{{ $cStart->translatedFormat('j M Y') }}@if ($cEnd->format('Y-m-d') !== $cStart->format('Y-m-d')) – {{ $cEnd->translatedFormat('j M Y') }}@endif</span>
                                    @if ($isOwnProfile)
                                        <a class="btn btn-outline btn-sm nowrap gcal-btn" href="{{ $gcalUrl($item) }}" target="_blank" rel="noopener noreferrer" title="Tambahkan ke Google Calendar" aria-label="Tambahkan ke Google Calendar"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3" fill="#ffffff" stroke="#dadce0" stroke-width="1"/><path d="M3 6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v3H3V6z" fill="#4285f4"/><path d="M18 3h-3v6h6V6a3 3 0 0 0-3-3z" fill="#1967d2"/><path d="M18 9h3v9l-3 3V9z" fill="#fbbc04"/><path d="M3 18v-3h12v6H6a3 3 0 0 1-3-3z" fill="#34a853"/><path d="M15 15h6l-6 6v-6z" fill="#ea4335"/><rect x="7" y="8" width="10" height="9" rx="1" fill="#ffffff"/><text x="12" y="15" text-anchor="middle" font-size="7" font-weight="700" fill="#1967d2">31</text></svg></a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
