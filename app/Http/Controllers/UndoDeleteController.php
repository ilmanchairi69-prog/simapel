<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

final class UndoDeleteController extends Controller
{
    private const ALLOWED_TABLES = [
        'partners',
        'users',
        'sop_provisions',
        'team_memberships',
    ];

    public function restore(): RedirectResponse
    {
        $payload = session()->pull('undo_delete_payload');

        if (! is_array($payload)) {
            return back()->with('warning', 'Data pemulihan sudah kedaluwarsa atau tidak tersedia.');
        }

        if (($payload['type'] ?? null) === 'backup_file') {
            $trashPath = (string) ($payload['trash_path'] ?? '');
            $targetPath = (string) ($payload['target_path'] ?? '');

            if ($trashPath === '' || $targetPath === '' || ! is_file($trashPath)) {
                return back()->with('warning', 'File cadangan sementara sudah kedaluwarsa atau tidak ditemukan.');
            }

            $targetDir = dirname($targetPath);
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            if (@rename($trashPath, $targetPath)) {
                return back()->with('success', 'Penghapusan slot cadangan data berhasil diurungkan.');
            }

            return back()->with('warning', 'Gagal memulihkan file cadangan data.');
        }

        if (empty($payload['table']) || empty($payload['record']) || ! is_array($payload['record'])) {
            return back()->with('warning', 'Data pemulihan sudah kedaluwarsa atau tidak tersedia.');
        }

        $table = (string) $payload['table'];
        if (! in_array($table, self::ALLOWED_TABLES, true)) {
            return back()->with('warning', 'Target pemulihan tidak valid.');
        }

        $record = $payload['record'];
        $id = $record['id'] ?? null;

        if ($id !== null && DB::table($table)->where('id', $id)->exists()) {
            return back()->with('info', 'Data sudah dipulihkan sebelumnya.');
        }

        DB::table($table)->insert($record);

        return back()->with('success', 'Penghapusan berhasil diurungkan.');
    }
}
