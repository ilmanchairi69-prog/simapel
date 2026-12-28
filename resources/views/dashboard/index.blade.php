@extends('layouts.app')

@section('title', 'Dashboard')

@php($counts = $overview['counts'])
@php($hasMyActions = $overview['my_documents'] !== [] || $overview['my_missing_links'] !== [])
@php($isDashboardQuiet = ! $hasMyActions && $counts['running'] === 0 && $counts['incomplete'] === 0 && $counts['closing_soon'] === 0 && $counts['conflicts'] === 0)

@section('content')
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Ringkasan pelatihan berjalan dan pekerjaan yang menunggu Anda.</p>
    </div>
</div>

<section class="grid-4 mb-18" aria-label="Ringkasan pelatihan">
    <div class="stat"><span class="stat-icon" aria-hidden="true">◧</span><div class="stat-label">Pelatihan berjalan</div><div class="stat-value">{{ $counts['running'] }}</div></div>
    <div class="stat"><span class="stat-icon amber" aria-hidden="true">▤</span><div class="stat-label">Berkas belum lengkap</div><div class="stat-value">{{ $counts['incomplete'] }}</div></div>
    <div class="stat"><span class="stat-icon violet" aria-hidden="true">◷</span><div class="stat-label">Segera berakhir</div><div class="stat-value">{{ $counts['closing_soon'] }}</div></div>
    <div class="stat"><span class="stat-icon amber" aria-hidden="true">⚠</span><div class="stat-label">Bentrok penugasan</div><div class="stat-value">{{ $counts['conflicts'] }}</div></div>
</section>

<section class="cal-kpi-grid" aria-label="Ringkasan agenda pelatihan">
    <div class="stat">
        <span class="stat-icon" aria-hidden="true">▦</span>
        <div class="stat-label">Pelatihan tercatat</div>
        <div class="stat-value">{{ $calKpi['total'] }}</div>
        <div class="cal-kpi-sub">Tahun {{ $calKpi['year'] }}</div>
    </div>
    <div class="stat">
        <span class="stat-icon violet" aria-hidden="true">◷</span>
        <div class="stat-label">Akan datang</div>
        <div class="stat-value">{{ $calKpi['upcoming'] }}</div>
        <div class="cal-kpi-sub">Hari ini s.d. akhir {{ $calKpi['monthName'] }}</div>
    </div>
    <div class="stat">
        <span class="stat-icon" aria-hidden="true">◰</span>
        <div class="stat-label">Bulan {{ $calKpi['monthName'] }}</div>
        <div class="stat-value">{{ $calKpi['thisMonth'] }}</div>
        <div class="cal-kpi-sub">Sesuai bulan berjalan</div>
    </div>
</section>

@if ($isDashboardQuiet)
    <section class="card dashboard-empty-overview" aria-labelledby="overview-empty-heading">
        <div class="dashboard-donut" aria-hidden="true"><span>0<small>aktif</small></span></div>
        <div>
            <p class="dashboard-kicker">Kondisi saat ini</p>
            <h2 id="overview-empty-heading">Belum ada pelatihan yang perlu dipantau.</h2>
            <p class="muted">Dashboard akan menampilkan perkembangan pelatihan, kelengkapan berkas, dan peringatan saat data tersedia.</p>
            <ul class="dashboard-zero-legend" aria-label="Ringkasan kondisi pelatihan">
                <li><span class="legend-dot blue"></span>Pelatihan berjalan <strong>0</strong></li>
                <li><span class="legend-dot amber"></span>Berkas belum lengkap <strong>0</strong></li>
                <li><span class="legend-dot violet"></span>Segera berakhir <strong>0</strong></li>
                <li><span class="legend-dot red"></span>Bentrok penugasan <strong>0</strong></li>
            </ul>
        </div>
    </section>
@endif

@if ($hasMyActions)
    <section class="card dashboard-actions" aria-labelledby="todo-heading">
            <h2 id="todo-heading">Perlu tindakan saya</h2>
            <ul class="list-clean stack">
                @foreach ($overview['my_documents'] as $item)
                    <li>
                        <span class="badge warning">{{ $item['document']->type->label() }}</span>
                        <a href="{{ route('trainings.show', $item['training']->id) }}">{{ $item['training']->details->name }}</a>
                        <div class="muted">
                            {{ $item['document']->type->fullLabel() }} · {{ $item['document']->status->label() }}
                            · tenggat {{ $item['deadline']?->format('d-m-Y') ?? 'belum ditetapkan' }}
                        </div>
                    </li>
                @endforeach
                @foreach ($overview['my_missing_links'] as $training)
                    <li>
                        <span class="badge warning">Link peserta</span>
                        <a href="{{ route('trainings.show', $training->id) }}">{{ $training->details->name }}</a>
                        <div class="muted">Anda Admin pelatihan ini; pendaftaran sudah ditutup tetapi link daftar peserta belum diisi.</div>
                    </li>
                @endforeach
                @foreach ($delegationRequests ?? [] as $dReq)
                    <li>
                        <div class="between">
                            <div class="row">
                                <span class="badge warning">Pengajuan Delegasi</span>
                                <a href="{{ route('trainings.show', $dReq['training_id']) }}"><strong>{{ $dReq['training_name'] }}</strong></a>
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route('trainings.show', $dReq['training_id']) }}">Delegasikan</a>
                        </div>
                        <div class="muted">Sekretaris mengajukan delegasi untuk berkas {{ $dReq['doc_label'] }} yang belum didelegasikan.</div>
                    </li>
                @endforeach
                @foreach ($secretaryReminders ?? [] as $sRem)
                    <li>
                        <div class="between">
                            <div class="row">
                                <span class="badge blue">Pengingat Sekretaris</span>
                                <a href="{{ route('trainings.show', $sRem['training_id']) }}"><strong>{{ $sRem['training_name'] }}</strong></a>
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route('trainings.documents.edit', [$sRem['training_id'], $sRem['doc_id']]) }}">Perbarui</a>
                        </div>
                        <div class="muted">Berkas {{ $sRem['doc_label'] }} masih berstatus {{ $sRem['status_label'] }} dan perlu dilengkapi.</div>
                    </li>
                @endforeach
                @foreach ($ketuaReminders ?? [] as $kRem)
                    <li>
                        <div class="between">
                            <div class="row">
                                <span class="badge warning">Pengingat Ketua Tim</span>
                                <a href="{{ route('trainings.show', $kRem['training_id']) }}"><strong>{{ $kRem['training_name'] }}</strong></a>
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route('trainings.show', $kRem['training_id']) }}">Pantau</a>
                        </div>
                        <div class="muted">Berkas {{ $kRem['doc_label'] }} ({{ $kRem['status_label'] }}) mendekati/melewati tenggat ({{ $kRem['deadline_label'] }}).</div>
                    </li>
                @endforeach
            </ul>
    </section>
@endif

<section class="card" aria-labelledby="running-heading">
    <h2 id="running-heading">Pelatihan berjalan</h2>
    @if ($overview['running'] === [])
        <div class="empty">Tidak ada pelatihan yang sedang dalam masa pendaftaran atau pelaksanaan.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Pelatihan</th><th>Pelaksanaan</th><th>Status</th><th>Peringatan</th></tr></thead>
                <tbody>
                    @foreach ($overview['running'] as $row)
                        @php($schedule = $row['training']->details->schedule)
                        <tr class="clickable-row" data-row-href="{{ route('trainings.show', $row['training']->id) }}">
                            <td><a href="{{ route('trainings.show', $row['training']->id) }}">{{ $row['training']->details->name }}</a></td>
                            <td class="nowrap">{{ $schedule->trainingStart?->format('d-m-Y') }} s.d. {{ $schedule->trainingEnd?->format('d-m-Y') }}</td>
                            <td>
                                <div class="pill-row">
                                    <span @class(['badge', 'success' => $row['training']->isFinal(), 'warning' => ! $row['training']->isFinal()])>{{ $row['training']->status->label() }}</span>
                                    @if ($row['phase'])
                                        <span class="{{ \App\View\TrainingPhases::badgeClass($row['phase']) }}">{{ $row['phase']->label() }}</span>
                                    @endif
                                </div>
                            </td>
                            <td><div class="pill-row"><x-training.alert-badges :alerts="$row['alerts']" /></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
