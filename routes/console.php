<?php

// Perintah artisan berbasis class berada di app/Console/Commands dan dimuat otomatis.
// Jadwal (scheduler) didaftarkan di sini bila dibutuhkan, mis. retensi audit log.

\Illuminate\Support\Facades\Schedule::call(function (): void {
    app(\App\Http\Controllers\Admin\BackupController::class)->runAutoBackupIfDue();
})->daily();
