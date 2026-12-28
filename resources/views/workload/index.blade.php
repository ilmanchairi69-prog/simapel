@extends('layouts.app')

@section('title', 'Beban Kerja')

@section('content')
<div class="page-head">
    <div>
        <h1>Beban Kerja</h1>
        <p>Jumlah pelatihan yang dilaksanakan tiap pegawai per {{ $granularity === \App\Domain\Workload\Granularity::Minggu ? 'minggu' : 'bulan' }}, {{ $range->longLabel() }}. Dihitung berdasarkan tanggal pelaksanaan pelatihan (tatap muka daring/luring).</p>
    </div>
</div>

<section class="card" aria-labelledby="matrix-heading">
    <div class="between">
        <h2 id="matrix-heading">Matriks pegawai × periode</h2>
        <div class="load-legend help" aria-label="Keterangan warna">
            <span class="load-swatch load-1">1</span> 1 pelatihan
            <span class="load-swatch load-2">2</span> 2 pelatihan
            <span class="load-swatch load-3">3+</span> 3 atau lebih
            <span class="load-swatch load-conflict">⚠</span> bentrok hari pelaksanaan (tatap muka daring/luring)
        </div>
    </div>
    @if ($rows === [])
        <div class="empty">Tidak ada pegawai untuk filter ini.</div>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Jumlah pelatihan per pegawai per periode; tanda ⚠ menunjukkan bentrok penugasan.</caption>
                <thead>
                    <tr>
                        <th scope="col" class="sticky-col">Pegawai</th>
                        @foreach ($periods as $period)
                            <th scope="col" class="text-right nowrap">{{ $period->label }}</th>
                        @endforeach
                        <th scope="col" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="sticky-col">
                                <div class="workload-emp-name">
                                    <a href="{{ route('workload.show', ['employee' => $row['employee']->id] + $query) }}">{{ $row['employee']->name }}</a>
                                    @if ($row['conflict'])
                                        <span class="badge warning workload-conflict-tag" title="Ada 2+ pelatihan yang hari pelaksanaannya (training_start s.d. training_end) beririsan">⚠ Bentrok</span>
                                    @endif
                                </div>
                                @if ($row['employee']->jabatan)
                                    <div class="muted workload-emp-role">{{ $row['employee']->jabatan }}</div>
                                @endif
                            </th>
                            @foreach ($row['cells'] as $index => $cell)
                                @php
                                    $fmtRange = static function ($start, $end): string {
                                        if ($start === null || $end === null) {
                                            return '-';
                                        }
                                        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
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
                                    $cellTrainings = [];
                                    $execRanges = [];
                                    foreach ($cell->trainingIds as $tid) {
                                        $tr = $trainingMap->get($tid);
                                        if ($tr !== null) {
                                            $cellTrainings[] = [
                                                'name' => $tr->name,
                                                'dates' => $fmtRange($tr->training_start, $tr->training_end),
                                            ];
                                            if ($tr->training_start && $tr->training_end) {
                                                $execRanges[] = [$tr->training_start, $tr->training_end];
                                            }
                                        }
                                    }
                                    $overlapLabels = [];
                                    if ($cell->conflict) {
                                        $n = count($execRanges);
                                        for ($i = 0; $i < $n; $i++) {
                                            for ($j = $i + 1; $j < $n; $j++) {
                                                $s = $execRanges[$i][0] > $execRanges[$j][0] ? $execRanges[$i][0] : $execRanges[$j][0];
                                                $e = $execRanges[$i][1] < $execRanges[$j][1] ? $execRanges[$i][1] : $execRanges[$j][1];
                                                if ($s <= $e) {
                                                    $lbl = $fmtRange($s, $e);
                                                    $overlapLabels[$lbl] = $lbl;
                                                }
                                            }
                                        }
                                    }
                                @endphp
                                <td @class(['load-cell', 'load-'.$cell->intensity(), 'load-conflict' => $cell->conflict])
                                    data-workload-cell
                                    data-employee="{{ $row['employee']->name }}"
                                    data-period="{{ $periods[$index]->label }}"
                                    data-conflict="{{ $cell->conflict ? '1' : '0' }}"
                                    data-overlap-dates="{{ implode(', ', $overlapLabels) }}"
                                    data-trainings="{{ json_encode($cellTrainings) }}">
                                    {{ $cell->count() }}@if ($cell->conflict) ⚠@endif
                                    <span class="sr-only">pelatihan pada {{ $periods[$index]->label }}{{ $cell->conflict ? ', bentrok' : '' }}</span>
                                </td>
                            @endforeach
                            <td class="text-right"><strong>{{ $row['total'] }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<button type="button" class="sticky-trapezoid-tab" data-drawer-toggle="workload-filter-drawer" aria-expanded="false" aria-controls="workload-filter-drawer" aria-label="Buka panel Filter Beban Kerja" title="Filter & Pencarian Beban Kerja">
    <svg viewBox="0 0 28 160" width="28" height="160" aria-hidden="true">
        <path d="M28 0 L28 160 L8 144 Q0 138 0 126 L0 34 Q0 22 8 16 Z" />
    </svg>
</button>

<div class="settings-drawer-backdrop" data-drawer-backdrop="workload-filter-drawer" data-drawer-close="workload-filter-drawer"></div>

<aside id="workload-filter-drawer" class="settings-drawer" aria-label="Panel Filter Beban Kerja">
    <div class="settings-drawer-head">
        <h2>Filter &amp; Pencarian</h2>
        <div class="settings-drawer-actions">
            <a class="btn btn-outline btn-sm drawer-icon-btn" href="{{ route('workload.index') }}" aria-label="Reset filter" title="Reset filter">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36" />
                    <polyline points="21 3 21 9 15 9" />
                </svg>
            </a>
            <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-drawer-close="workload-filter-drawer" aria-label="Tutup" title="Tutup">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
    </div>
    <div class="settings-drawer-body">
        <form method="GET" action="{{ route('workload.index') }}" class="stack" data-auto-filter>
            <div class="field">
                <label for="from">Dari tanggal</label>
                <input id="from" type="date" name="from" value="{{ $range->start->format('Y-m-d') }}">
                @error('from')<p class="help text-accent">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="to">Sampai tanggal</label>
                <input id="to" type="date" name="to" value="{{ $range->end->format('Y-m-d') }}">
                @error('to')<p class="help text-accent">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="granularity">Tampilan</label>
                <select id="granularity" name="granularity">
                    @foreach ($granularities as $option)
                        <option value="{{ $option->value }}" @selected($option === $granularity)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="team">Tim kerja</label>
                <select id="team" name="team">
                    <option value="">Semua tim</option>
                    @foreach ($teamCodes as $code)
                        <option value="{{ $code->value }}" @selected($code === $team)>{{ $code->defaultName() }} ({{ $code->value }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="q">Cari nama pegawai</label>
                <input id="q" type="text" name="q" value="{{ $search }}" maxlength="150" placeholder="Cari nama pegawai...">
            </div>
            <div class="field">
                <label for="status">Status / beban tugas</label>
                <select id="status" name="status">
                    <option value="">Semua status / tugas</option>
                    <option value="conflict" @selected($status === 'conflict')>Bentrok penugasan (⚠)</option>
                    <option value="load_1" @selected($status === 'load_1')>1 pelatihan</option>
                    <option value="load_2" @selected($status === 'load_2')>2 pelatihan</option>
                    <option value="load_3plus" @selected($status === 'load_3plus')>3+ pelatihan</option>
                    <option value="has_task" @selected($status === 'has_task')>Ada tugas (≥ 1 pelatihan)</option>
                    <option value="empty" @selected($status === 'empty')>Kosong (0 pelatihan)</option>
                </select>
            </div>
        </form>
    </div>
</aside>

@php
    $authUser = auth()->user();
    $myTrainings = [];
    if ($authUser !== null) {
        $seenIds = [];
        foreach ($rows as $row) {
            if ((int) $row['employee']->id !== (int) $authUser->id) {
                continue;
            }
            foreach ($row['cells'] as $cell) {
                foreach ($cell->trainingIds as $tid) {
                    if (isset($seenIds[$tid])) {
                        continue;
                    }
                    $tr = $trainingMap->get($tid);
                    if ($tr !== null && $tr->training_start !== null) {
                        $seenIds[$tid] = true;
                        $myTrainings[] = $tr;
                    }
                }
            }
        }
        usort($myTrainings, static fn ($a, $b) => $a->training_start <=> $b->training_start);
    }

    $conflictTrainingIds = [];
    $myCount = count($myTrainings);
    for ($i = 0; $i < $myCount; $i++) {
        for ($j = $i + 1; $j < $myCount; $j++) {
            $aEnd = $myTrainings[$i]->training_end ?? $myTrainings[$i]->training_start;
            $bEnd = $myTrainings[$j]->training_end ?? $myTrainings[$j]->training_start;
            if ($myTrainings[$i]->training_start <= $bEnd && $myTrainings[$j]->training_start <= $aEnd) {
                $conflictTrainingIds[$myTrainings[$i]->id] = true;
                $conflictTrainingIds[$myTrainings[$j]->id] = true;
            }
        }
    }

    $myGrouped = [];
    foreach ($myTrainings as $tr) {
        $mKey = $tr->training_start->format('Y-m');
        if (! isset($myGrouped[$mKey])) {
            $myGrouped[$mKey] = [
                'label' => $tr->training_start->translatedFormat('F Y'),
                'items' => [],
            ];
        }
        $myGrouped[$mKey]['items'][] = $tr;
    }
@endphp

<section class="card mt-20" aria-labelledby="my-workload-list-heading">
    <div class="between mb-12">
        <div>
            <h2 id="my-workload-list-heading">Daftar Beban Kerja Saya</h2>
            <p class="muted">Jadwal pelatihan Anda pada periode ini ({{ $authUser?->name ?? '-' }}), lengkap dengan penanda jadwal beririsan.</p>
        </div>
        @if ($authUser !== null)
            <a class="btn btn-outline btn-sm" href="{{ route('workload.show', ['employee' => $authUser->id] + $query) }}">Detail Profil Saya</a>
        @endif
    </div>

    @if ($myGrouped === [])
        <div class="empty">Tidak ada penugasan pelatihan untuk akun Anda pada periode ini.</div>
    @else
        <div class="agenda-list">
            @foreach ($myGrouped as $group)
                <div class="agenda-group">
                    <div class="agenda-month-head">{{ $group['label'] }}</div>
                    @foreach ($group['items'] as $tr)
                        @php($isOverlap = isset($conflictTrainingIds[$tr->id]))
                        <div class="agenda-row" data-date="{{ $tr->training_start->format('Y-m-d') }}">
                            <div class="agenda-day-col">
                                <span class="agenda-day-num">{{ $tr->training_start->format('j') }}</span>
                                <span class="agenda-day-wd">{{ $tr->training_start->translatedFormat('D') }}</span>
                            </div>
                            <div class="agenda-card">
                                <div class="agenda-card-top">
                                    <a class="agenda-card-title" href="{{ route('trainings.show', $tr) }}">{{ $tr->name }}</a>
                                    <div class="row">
                                        @if ($isOverlap)
                                            <span class="badge warning">⚠ Beririsan</span>
                                        @endif
                                        @if ($tr->team_code)
                                            <span class="badge blue">{{ $tr->team_code }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="agenda-card-meta">
                                    <span>{{ $tr->training_start->translatedFormat('j M Y') }}@if ($tr->training_end && $tr->training_end->format('Y-m-d') !== $tr->training_start->format('Y-m-d')) – {{ $tr->training_end->translatedFormat('j M Y') }}@endif</span>
                                    @if ($tr->partner_location)
                                        <span>· {{ $tr->partner_location }}</span>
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
