@extends('layouts.app')

@section('title', 'Mitra')

@php($canManage = auth()->user()?->can('manage-partners'))

@section('content')
<div class="page-head">
    <div>
        <h1>Mitra</h1>
        <p>Daftar mitra pelaksana pelatihan beserta wilayah kerjanya. Wilayah menentukan zona waktu di template WA (Bali: WITA).</p>
    </div>
</div>

<section class="card" aria-labelledby="list-heading">
        <div class="between partner-list-head">
            <h2 id="list-heading">Daftar mitra</h2>
            <form method="GET" action="{{ route('partners.index') }}" class="row partner-search">
                <label for="q" class="sr-only">Cari mitra</label>
                <input id="q" name="q" value="{{ $search }}" maxlength="150" placeholder="Cari nama mitra">
                <button type="submit" class="btn btn-outline">Cari</button>
            </form>
        </div>
        @if ($partners->isEmpty())
            <div class="empty">Belum ada mitra{{ $search !== '' ? ' yang sesuai' : '' }}.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nama</th><th>Wilayah kerja</th><th class="text-right">Pelatihan</th></tr></thead>
                    <tbody>
                        @foreach ($partners as $partner)
                            <tr @if ($canManage && $editing !== $partner->id) class="clickable-row" data-row-href="{{ route('partners.index', ['ubah' => $partner->id, 'q' => $search ?: null]) }}" @endif>
                                @if ($canManage && $editing === $partner->id)
                                    <td colspan="3">
                                        <form method="POST" action="{{ route('partners.update', $partner) }}" class="form-grid align-end">
                                            @csrf
                                            @method('PUT')
                                            <div class="field">
                                                <label for="partner_name-{{ $partner->id }}">Nama mitra</label>
                                                <input id="partner_name-{{ $partner->id }}" name="partner_name" maxlength="150" required value="{{ old('partner_name', $partner->name) }}">
                                            </div>
                                            <div class="field">
                                                <label for="work_region-{{ $partner->id }}">Wilayah kerja</label>
                                                <select id="work_region-{{ $partner->id }}" name="work_region" required>
                                                    @foreach ($regions as $region)
                                                        <option value="{{ $region->value }}" @selected(old('work_region', $partner->region->value) === $region->value)>{{ $region->label() }} ({{ $region->timezoneLabel() }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="field full row">
                                                <button type="submit" class="btn btn-sm">Simpan</button>
                                                <button type="submit" form="delete-partner-{{ $partner->id }}" class="btn btn-danger btn-sm" data-confirm="Hapus mitra {{ $partner->name }}? Tindakan ini tidak dapat dibatalkan.">Hapus</button>
                                                <a class="btn btn-outline btn-sm" href="{{ route('partners.index') }}">Batal</a>
                                            </div>
                                        </form>
                                        <form id="delete-partner-{{ $partner->id }}" method="POST" action="{{ route('partners.destroy', $partner) }}">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                @else
                                    <td>
                                        {{ $partner->name }}
                                        @if ($canManage)
                                            <a class="sr-only" href="{{ route('partners.index', ['ubah' => $partner->id, 'q' => $search ?: null]) }}">Ubah {{ $partner->name }}</a>
                                        @endif
                                    </td>
                                    <td>{{ $partner->region->label() }} <span class="muted">({{ $partner->region->timezoneLabel() }})</span></td>
                                    <td class="text-right">{{ $partner->trainings_count }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $partners->links('partials.pagination') }}
        @endif
 </section>

@if ($canManage)
    @php($addDrawerOpen = $errors->any() && ! $editing)
    <button type="button" class="sticky-trapezoid-tab{{ $addDrawerOpen ? ' is-open' : '' }}" data-drawer-toggle="add-partner-drawer" aria-expanded="{{ $addDrawerOpen ? 'true' : 'false' }}" aria-controls="add-partner-drawer" aria-label="Buka form Tambah mitra" title="Tambah mitra">
        <svg viewBox="0 0 28 160" width="28" height="160" aria-hidden="true">
            <path d="M28 0 L28 160 L8 144 Q0 138 0 126 L0 34 Q0 22 8 16 Z" />
        </svg>
    </button>

    <div class="settings-drawer-backdrop{{ $addDrawerOpen ? ' is-open' : '' }}" data-drawer-backdrop="add-partner-drawer" data-drawer-close="add-partner-drawer"></div>

    <aside id="add-partner-drawer" class="settings-drawer{{ $addDrawerOpen ? ' is-open' : '' }}" aria-labelledby="add-heading">
        <div class="settings-drawer-head">
            <h2 id="add-heading" class="mb-0">Tambah mitra</h2>
            <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-drawer-close="add-partner-drawer" aria-label="Tutup" title="Tutup">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
        <div class="settings-drawer-body">
            <form method="POST" action="{{ route('partners.store') }}" class="stack">
                @csrf
                <div class="field">
                    <label for="partner_name">Nama mitra</label>
                    <input id="partner_name" name="partner_name" maxlength="150" required value="{{ $editing ? '' : old('partner_name') }}">
                    @error('partner_name')<p class="help text-accent">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="work_region">Wilayah kerja</label>
                    <select id="work_region" name="work_region" required>
                        <option value="">— Pilih —</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->value }}" @selected(! $editing && old('work_region') === $region->value)>{{ $region->label() }} ({{ $region->timezoneLabel() }})</option>
                        @endforeach
                    </select>
                    @error('work_region')<p class="help text-accent">{{ $message }}</p>@enderror
                </div>
                <p class="help">Nama yang sama setelah dinormalisasi (huruf besar/kecil, tanda baca) ditolak agar tidak ada duplikat.</p>
                <div><button type="submit" class="btn">Tambah mitra</button></div>
            </form>
        </div>
    </aside>
@endif

@if (session('partner_delete_error') || session('error'))
    @php($partnerError = session('partner_delete_error'))
    <dialog id="partner-error-dialog" class="app-dialog" aria-labelledby="partner-error-heading" data-dialog-open-on-load>
        <div class="dialog-head">
            <h2 id="partner-error-heading">Tidak Dapat Menghapus Mitra</h2>
            <button type="button" class="dialog-close" data-dialog-close aria-label="Tutup">&times;</button>
        </div>
        <div class="stack">
            @if ($partnerError)
                <p>Mitra <strong>{{ $partnerError['name'] ?? '' }}</strong> tidak dapat dihapus karena masih memiliki <strong>{{ $partnerError['total'] ?? 0 }} jadwal pelatihan</strong> terkait berikut:</p>
                <ul class="list-clean">
                    @foreach ($partnerError['trainings'] ?? [] as $trainingItem)
                        <li>{{ $trainingItem }}</li>
                    @endforeach
                    @if (($partnerError['remaining'] ?? 0) > 0)
                        <li class="muted">dan {{ $partnerError['remaining'] }} pelatihan lainnya</li>
                    @endif
                </ul>
                <p>Hapus atau pindahkan data pelatihan tersebut terlebih dahulu sebelum menghapus mitra ini.</p>
            @else
                <p>{{ session('error') }}</p>
            @endif
            <div><button type="button" class="btn" data-dialog-close>Mengerti</button></div>
        </div>
    </dialog>
@endif
@endsection
