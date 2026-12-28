<div class="settings-drawer-backdrop" data-drawer-backdrop="training-detail-filter-drawer" data-drawer-close="training-detail-filter-drawer"></div>
<button type="button" class="sticky-trapezoid-tab" data-drawer-toggle="training-detail-filter-drawer" aria-expanded="false" aria-controls="training-detail-filter-drawer" aria-label="Buka Filter Kelengkapan" title="Filter Kelengkapan">
    <svg viewBox="0 0 28 160" width="28" height="160" aria-hidden="true">
        <path d="M28 0 L28 160 L8 144 Q0 138 0 126 L0 34 Q0 22 8 16 Z" />
    </svg>
</button>
<aside id="training-detail-filter-drawer" class="settings-drawer" aria-labelledby="td-filter-title">
    <div class="settings-drawer-head">
        <h2 id="td-filter-title" class="mb-0">Filter Kelengkapan</h2>
        <div class="settings-drawer-actions">
            <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-td-reset aria-label="Reset filter" title="Reset filter">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36" />
                    <polyline points="21 3 21 9 15 9" />
                </svg>
            </button>
            <button type="button" class="btn btn-outline btn-sm drawer-icon-btn" data-drawer-close="training-detail-filter-drawer" aria-label="Tutup" title="Tutup">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
    </div>
    <div class="settings-drawer-body stack">
        <div class="card-lite" data-td-summary>Memuat ringkasan kelengkapan…</div>

        <div class="field">
            <label for="td-filter-status">Status kelengkapan</label>
            <select id="td-filter-status" data-td-status>
                <option value="all">Semua bagian</option>
                <option value="empty">Hanya yang masih kosong</option>
                <option value="filled">Sudah terisi</option>
            </select>
        </div>

        <div class="field">
            <label for="td-filter-section">Bagian kelompok data</label>
            <select id="td-filter-section" data-td-section>
                <option value="all">Semua bagian</option>
            </select>
        </div>

        <div class="field">
            <label for="td-filter-search">Cari nama bagian</label>
            <input id="td-filter-search" type="search" placeholder="Contoh: tautan, kuota, silabus…" data-td-search>
        </div>
    </div>
</aside>
