@if (session('success') || session('warning') || session('info') || $errors->any())
    <div class="toast-stack" aria-live="polite">
        @if (session('success'))
            <div class="toast-item is-success" role="status" data-toast>
                <span class="toast-icon" aria-hidden="true">✓</span>
                <div class="toast-body">{{ session('success') }}</div>
                <div class="toast-actions">
                    @if (session('can_undo_delete') && session()->has('undo_delete_payload'))
                        <form method="POST" action="{{ route('undo.delete') }}" class="toast-undo-form">
                            @csrf
                            <button type="submit" class="toast-undo-btn">Urungkan</button>
                        </form>
                    @endif
                    <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>
                </div>
                <span class="toast-progress" aria-hidden="true"></span>
            </div>
        @endif
        @if (session('warning'))
            <div class="toast-item is-warning" role="status" data-toast>
                <span class="toast-icon" aria-hidden="true">!</span>
                <div class="toast-body">{{ session('warning') }}</div>
                <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>
                <span class="toast-progress" aria-hidden="true"></span>
            </div>
        @endif
        @if (session('info'))
            <div class="toast-item is-info" role="status" data-toast>
                <span class="toast-icon" aria-hidden="true">i</span>
                <div class="toast-body">{{ session('info') }}</div>
                <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>
                <span class="toast-progress" aria-hidden="true"></span>
            </div>
        @endif
        @if ($errors->any())
            <div class="toast-item is-error" role="alert" data-toast>
                <span class="toast-icon" aria-hidden="true">✕</span>
                <div class="toast-body">
                    <strong>Perlu diperiksa</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>
                <span class="toast-progress" aria-hidden="true"></span>
            </div>
        @endif
    </div>
@endif
