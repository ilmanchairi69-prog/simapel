@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
<div class="page-head">
    <div>
        <h1>Pengaturan</h1>
        <p>Ketentuan SOP berversi per tahun anggaran, serta link umum dan panduan tim kerja.</p>
    </div>
</div>

<section class="card" aria-labelledby="sop-heading">
    <div class="between">
        <div>
            <h2 id="sop-heading">Ketentuan SOP tahun anggaran {{ $year }}</h2>
            <p class="muted mb-0">Tenggat dihitung dalam hari setelah pendaftaran ditutup (H+n). Pelatihan menyimpan salinan ketentuan saat difinalisasi.</p>
        </div>
        <form method="GET" action="{{ route('settings.index') }}" class="row">
            <label for="year" class="sr-only">Tahun anggaran</label>
            <select id="year" name="year">
                @foreach ($years as $option)
                    <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline">Tampilkan</button>
        </form>
    </div>

    @foreach ($teamCodes as $code)
        @php
            $status = $sopStatus[$code->value];
            $versions = $provisions->get($code->value, collect());
        @endphp
        <article class="stage-card" aria-labelledby="sop-{{ $code->value }}">
            <div class="stage-head">
                <div class="stage-title">
                    <div class="stage-number">{{ $code->value }}</div>
                    <div>
                        <h3 id="sop-{{ $code->value }}">{{ $code->defaultName() }}</h3>
                        <div class="pill-row">
                            @if ($status['missing'])
                                <x-sop.missing-badge :team="$code->value" />
                            @elseif ($status['fallback'])
                                <x-sop.fallback-badge :year="$status['year']" :used-year="$status['resolved']?->provision->fiscalYear" />
                            @else
                                <span class="badge success">Berlaku hari ini ({{ $status['resolved']?->provision->fiscalYear }})</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="sop-actions-row">
                    <a class="btn btn-sm" href="{{ route('sop-provisions.create', ['team' => $code->value, 'year' => $year]) }}">＋ Draf baru {{ $code->value }} {{ $year }}</a>
                    <form method="POST" action="{{ route('sop-provisions.copy') }}">
                        @csrf
                        <input type="hidden" name="team" value="{{ $code->value }}">
                        <input type="hidden" name="year" value="{{ $year }}">
                        <button type="submit" class="btn btn-outline btn-sm" data-confirm="Salin ketentuan {{ $code->value }} tahun {{ $year - 1 }} menjadi draf {{ $year }}?">Salin dari {{ $year - 1 }}</button>
                    </form>
                </div>
            </div>

            @if ($versions->isEmpty())
                <div class="empty mt-12">Belum ada ketentuan {{ $code->value }} untuk tahun {{ $year }}.</div>
            @else
                @php
                    $hasDraft = $versions->contains(fn ($v) => $v->status === \App\Domain\Sop\SopProvisionStatus::Draf);
                @endphp
                <div class="table-wrap mt-12">
                    <table>
                        <thead>
                            <tr><th>Status</th><th>SOP</th><th>Mulai berlaku</th><th>BAP</th><th>SK</th><th>ST</th><th>Siap</th>@if ($hasDraft)<th><span class="sr-only">Aksi</span></th>@endif</tr>
                        </thead>
                        <tbody>
                            @foreach ($versions as $provision)
                                <tr class="clickable-row" data-dialog-open="edit-sop-{{ $provision->id }}">
                                    <td>
                                        <span @class(['badge', 'success' => $provision->status === \App\Domain\Sop\SopProvisionStatus::Berlaku, 'warning' => $provision->status === \App\Domain\Sop\SopProvisionStatus::Draf])>{{ $provision->status->label() }}</span>
                                        @if ($provision->superseded_from)
                                            <div class="muted">sejak {{ $provision->superseded_from->format('d-m-Y') }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $provision->sop_number ?? 'Nomor belum diisi' }}
                                        @php
                                            $defaultSopUrls = [
                                                'DTA' => 'https://drive.google.com/file/d/15x1-xU4jyPYi4gZCHNnio__ecmAoo7SH/view?usp=sharing',
                                                'KDD' => 'https://drive.google.com/file/d/1XtepQPLkRgWgphAxAC2MrfmxZHk7AcJ1/view?usp=sharing',
                                                'ASN' => 'https://drive.google.com/file/d/1h1HXWEkpvSOtJ9ry3au3Du1SlAJ-SAr6/view?usp=sharing',
                                            ];
                                            $sopUrl = $provision->sop_url ?: ($defaultSopUrls[$code->value] ?? null);
                                        @endphp
                                        @if ($sopUrl)
                                            <div><a href="{{ $sopUrl }}" target="_blank" rel="noopener noreferrer">Buka SOP ↗</a></div>
                                        @else
                                            <div class="muted">Link SOP belum diisi</div>
                                        @endif
                                        @if ($provision->note)
                                            <div class="help">{{ $provision->note }}</div>
                                        @endif
                                    </td>
                                    <td class="nowrap">{{ $provision->effective_from->format('d-m-Y') }}</td>
                                    <td>H+{{ $provision->bap_days }}</td>
                                    <td>H+{{ $provision->sk_days }}</td>
                                    <td>H+{{ $provision->st_days }}</td>
                                    <td>H+{{ $provision->ready_days }}</td>
                                    @if ($hasDraft)
                                        <td>
                                            @if ($provision->status === \App\Domain\Sop\SopProvisionStatus::Draf)
                                                <div class="sop-actions-row">
                                                    <form method="POST" action="{{ route('sop-provisions.activate', $provision) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm" data-confirm="Berlakukan ketentuan {{ $code->value }} {{ $year }} mulai {{ $provision->effective_from->format('d-m-Y') }}? Ketentuan yang sedang berlaku akan diganti.">Berlakukan<span class="sr-only"> {{ $code->value }}</span></button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @foreach ($versions as $provision)
                    <dialog id="edit-sop-{{ $provision->id }}" class="app-dialog" aria-labelledby="edit-sop-heading-{{ $provision->id }}">
                        <div class="dialog-head">
                            <h2 id="edit-sop-heading-{{ $provision->id }}">Edit Ketentuan SOP ({{ $code->value }} {{ $year }})</h2>
                            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup">&times;</button>
                        </div>
                        <form method="POST" action="{{ route('sop-provisions.update-metadata', $provision) }}" class="stack">
                            @csrf
                            @method('PATCH')
                            <div class="field">
                                <label for="edit-sop-number-{{ $provision->id }}">Nomor SOP</label>
                                <input id="edit-sop-number-{{ $provision->id }}" type="text" name="sop_number" maxlength="120" value="{{ $provision->sop_number }}" placeholder="Contoh: 437/BLSDM.34/OT.02.02/07/2026">
                            </div>
                            <div class="field">
                                <label for="edit-sop-effective-date-{{ $provision->id }}">Tanggal efektif SOP</label>
                                <input id="edit-sop-effective-date-{{ $provision->id }}" type="date" name="sop_effective_date" value="{{ $provision->sop_effective_date?->format('Y-m-d') }}">
                            </div>
                            <div class="field">
                                <label for="edit-sop-url-{{ $provision->id }}">Link SOP</label>
                                <input id="edit-sop-url-{{ $provision->id }}" type="url" name="sop_url" maxlength="2048" value="{{ $provision->sop_url }}" placeholder="https://">
                            </div>
                            <div class="field">
                                <label for="edit-effective-from-{{ $provision->id }}">Tanggal mulai berlaku di aplikasi</label>
                                <input id="edit-effective-from-{{ $provision->id }}" type="date" name="effective_from" required value="{{ $provision->effective_from?->format('Y-m-d') }}">
                            </div>
                            <div class="field">
                                <label for="edit-note-{{ $provision->id }}">Catatan</label>
                                <textarea id="edit-note-{{ $provision->id }}" name="note" rows="3" maxlength="2000" placeholder="Catatan atau keterangan ketentuan SOP...">{{ $provision->note }}</textarea>
                            </div>
                            <div class="row">
                                <button type="submit" class="btn">Simpan Perubahan</button>
                                <button type="button" class="btn btn-danger" data-dialog-open="delete-sop-{{ $provision->id }}">Hapus</button>
                                <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
                            </div>
                        </form>
                    </dialog>
                    <dialog id="delete-sop-{{ $provision->id }}" class="app-dialog" aria-labelledby="delete-sop-heading-{{ $provision->id }}">
                        <div class="dialog-head">
                            <h2 id="delete-sop-heading-{{ $provision->id }}">Konfirmasi Hapus Ketentuan SOP</h2>
                            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup">&times;</button>
                        </div>
                        <div class="stack">
                            <p>Anda yakin ingin menghapus permanen ketentuan SOP <strong>{{ $provision->sop_number ?: $code->value }}</strong> ({{ $year }})?</p>
                            <form method="POST" action="{{ route('sop-provisions.destroy', $provision) }}" class="row">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Ya, Hapus Permanen</button>
                                <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
                            </form>
                        </div>
                    </dialog>
                @endforeach
            @endif
        </article>
    @endforeach
</section>

<button type="button" class="sticky-trapezoid-tab" data-drawer-toggle="settings-drawer" aria-expanded="false" aria-controls="settings-drawer" aria-label="Buka pengaturan Link & Ambang" title="Link Umum & Panduan Pendaftaran">
    <svg viewBox="0 0 28 160" width="28" height="160" aria-hidden="true">
        <path d="M28 0 L28 160 L8 144 Q0 138 0 126 L0 34 Q0 22 8 16 Z" />
    </svg>
</button>

<div class="settings-drawer-backdrop" data-drawer-backdrop="settings-drawer" data-drawer-close="settings-drawer"></div>

<aside id="settings-drawer" class="settings-drawer" aria-label="Panel Link Umum dan Panduan Tim">
    <div class="settings-drawer-head">
        <h2>Link &amp; Ambang</h2>
        <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-drawer-close="settings-drawer" aria-label="Tutup" title="Tutup">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </div>
    <div class="settings-drawer-body">
        <section class="card" aria-labelledby="global-heading">
            <h3 id="global-heading">Link umum dan ambang</h3>
            <form method="POST" action="{{ route('settings.global.update') }}" class="stack">
                @csrf
                @method('PUT')
                @foreach ($globalSettings as $setting)
                    <div class="field">
                        <label for="{{ $setting->value }}">{{ $setting->label() }}</label>
                        @if ($setting === \App\Domain\Settings\GlobalSetting::ClosingSoonDays)
                            <input id="{{ $setting->value }}" type="number" name="{{ $setting->value }}" min="1" max="60" required value="{{ old($setting->value, $settings[$setting->value]) }}">
                        @else
                            <input id="{{ $setting->value }}" type="url" name="{{ $setting->value }}" maxlength="2048" placeholder="https://" value="{{ old($setting->value, $settings[$setting->value]) }}">
                        @endif
                    </div>
                @endforeach
                <div><button type="submit" class="btn">Simpan pengaturan umum</button></div>
            </form>
        </section>

        <section class="card" aria-labelledby="guide-heading">
            <h3 id="guide-heading">Link panduan pendaftaran per tim kerja {{ $currentYear }}</h3>
            @forelse ($teams as $team)
                <form method="POST" action="{{ route('settings.team-guide.update', $team) }}" class="output-row stack">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="guide-{{ $team->id }}">{{ $team->label() }}</label>
                        <input id="guide-{{ $team->id }}" type="url" name="registration_guide_url" maxlength="2048" placeholder="https://" value="{{ $team->registration_guide_url }}">
                    </div>
                    <div><button type="submit" class="btn btn-sm">Simpan link {{ $team->code->value }}</button></div>
                </form>
            @empty
                <div class="empty">Belum ada tim kerja untuk tahun {{ $currentYear }}.</div>
            @endforelse
        </section>
    </div>
</aside>

@if (session('sop_delete_error'))
    @php($sopDeleteError = session('sop_delete_error'))
    <dialog id="sop-delete-error-dialog" class="app-dialog" aria-labelledby="sop-delete-error-heading" data-dialog-open-on-load>
        <div class="dialog-head">
            <h2 id="sop-delete-error-heading">Tidak Dapat Menghapus Ketentuan SOP</h2>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup">&times;</button>
        </div>
        <div class="stack">
            <p><strong>{{ $sopDeleteError['sop_label'] ?? 'Ketentuan SOP ini' }}</strong> tidak dapat dihapus karena masih digunakan sebagai acuan pada <strong>{{ $sopDeleteError['total'] ?? 0 }} data pelatihan</strong> berikut:</p>
            <ul class="list-clean">
                @foreach ($sopDeleteError['trainings'] ?? [] as $trainingItem)
                    <li>{{ $trainingItem }}</li>
                @endforeach
                @if (($sopDeleteError['remaining'] ?? 0) > 0)
                    <li class="muted">dan {{ $sopDeleteError['remaining'] }} pelatihan lainnya</li>
                @endif
            </ul>
            <p>Silakan lepaskan atau perbarui acuan ketentuan SOP pada data pelatihan terkait terlebih dahulu sebelum menghapus ketentuan ini.</p>
            <div><button type="button" class="btn" data-dialog-close>Mengerti</button></div>
        </div>
    </dialog>
@endif
@endsection
