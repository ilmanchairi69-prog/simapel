<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class BackupController extends Controller
{
    private const BACKUP_RELATIVE_PATH = 'app/backups/simapel-latest-backup.json';

    private const AUTO_CONFIG_RELATIVE_PATH = 'app/backups/auto-backup-config.json';

    /**
     * Tabel sistem yang tidak ikut ditimpa saat restore agar sesi login & migrasi tetap aman.
     *
     * @var list<string>
     */
    private const EXCLUDED_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks'];

    public function index(): View
    {
        $this->runAutoBackupIfDue();
        $autoConfig = $this->readAutoConfig();
        $path = $this->backupPath();
        $slot = null;

        if (is_file($path)) {
            $raw = file_get_contents($path);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;

            if (is_array($decoded) && isset($decoded['meta'])) {
                $createdAt = CarbonImmutable::parse((string) ($decoded['meta']['created_at'] ?? 'now'))
                    ->timezone('Asia/Jakarta');

                $slot = [
                    'exists' => true,
                    'created_at_label' => $createdAt->translatedFormat('l, d M Y H:i').' WIB',
                    'created_by' => (string) ($decoded['meta']['created_by'] ?? 'Super Admin'),
                    'tables_count' => (int) ($decoded['meta']['tables_count'] ?? 0),
                    'records_count' => (int) ($decoded['meta']['records_count'] ?? 0),
                    'size_label' => $this->formatBytes((int) filesize($path)),
                ];
            }
        }

        $lastAutoLabel = null;
        if (! empty($autoConfig['last_auto_run_at'])) {
            $lastAutoLabel = CarbonImmutable::parse((string) $autoConfig['last_auto_run_at'])
                ->timezone('Asia/Jakarta')
                ->translatedFormat('l, d M Y H:i').' WIB';
        }

        return view('backups.index', [
            'slot' => $slot,
            'autoEnabled' => (bool) ($autoConfig['enabled'] ?? false),
            'lastAutoLabel' => $lastAutoLabel,
        ]);
    }

    public function toggleAuto(): RedirectResponse
    {
        $config = $this->readAutoConfig();
        $nextEnabled = ! ((bool) ($config['enabled'] ?? false));
        $config['enabled'] = $nextEnabled;
        $this->writeAutoConfig($config);

        $message = $nextEnabled
            ? 'Pencadangan otomatis harian (1 slot) diaktifkan.'
            : 'Pencadangan otomatis harian dinonaktifkan.';

        return redirect()->route('backups.index')->with('success', $message);
    }

    public function store(Request $request): RedirectResponse
    {
        $creator = (string) ($request->user()?->name ?? 'Super Admin');

        if (! $this->createBackupFile($creator)) {
            return redirect()->route('backups.index')->with('error', 'Gagal menyimpan file cadangan ke server.');
        }

        return redirect()->route('backups.index')->with('success', 'Cadangan data berhasil diperbarui (1 slot aktif).');
    }

    public function runAutoBackupIfDue(): void
    {
        $config = $this->readAutoConfig();
        if (! ((bool) ($config['enabled'] ?? false))) {
            return;
        }

        $lastRun = ! empty($config['last_auto_run_at'])
            ? CarbonImmutable::parse((string) $config['last_auto_run_at'])
            : null;

        if ($lastRun !== null && $lastRun->diffInHours(now('Asia/Jakarta')) < 24) {
            return;
        }

        if ($this->createBackupFile('Otomatis Harian')) {
            $config['last_auto_run_at'] = now('Asia/Jakarta')->toIso8601String();
            $this->writeAutoConfig($config);
        }
    }

    private function createBackupFile(string $creatorName): bool
    {
        $path = $this->backupPath();
        $dir = dirname($path);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tables = [];
        $recordsCount = 0;

        foreach ($this->applicationTables() as $table) {
            $rows = DB::table($table)
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all();

            $tables[$table] = $rows;
            $recordsCount += count($rows);
        }

        $payload = [
            'meta' => [
                'app' => 'SIMAPEL',
                'created_at' => now('Asia/Jakarta')->toIso8601String(),
                'created_by' => $creatorName,
                'tables_count' => count($tables),
                'records_count' => $recordsCount,
            ],
            'tables' => $tables,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return is_string($json) && file_put_contents($path, $json) !== false;
    }

    /**
     * @return array{enabled: bool, last_auto_run_at: string|null}
     */
    private function readAutoConfig(): array
    {
        $path = storage_path(self::AUTO_CONFIG_RELATIVE_PATH);
        if (! is_file($path)) {
            return ['enabled' => false, 'last_auto_run_at' => null];
        }

        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return ['enabled' => false, 'last_auto_run_at' => null];
        }

        return [
            'enabled' => (bool) ($decoded['enabled'] ?? false),
            'last_auto_run_at' => isset($decoded['last_auto_run_at']) ? (string) $decoded['last_auto_run_at'] : null,
        ];
    }

    /**
     * @param  array{enabled: bool, last_auto_run_at: string|null}  $config
     */
    private function writeAutoConfig(array $config): void
    {
        $path = storage_path(self::AUTO_CONFIG_RELATIVE_PATH);
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, json_encode($config, JSON_PRETTY_PRINT));
    }

    public function restore(): RedirectResponse
    {
        $path = $this->backupPath();

        if (! is_file($path)) {
            return redirect()->route('backups.index')->with('error', 'Belum ada file cadangan yang tersimpan.');
        }

        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded) || ! isset($decoded['tables']) || ! is_array($decoded['tables'])) {
            return redirect()->route('backups.index')->with('error', 'Format file cadangan tidak valid.');
        }

        $driver = DB::getDriverName();

        try {
            $this->setForeignKeyChecks($driver, false);

            foreach ($decoded['tables'] as $table => $rows) {
                if (! is_string($table) || in_array($table, self::EXCLUDED_TABLES, true) || ! Schema::hasTable($table)) {
                    continue;
                }

                DB::table($table)->delete();

                if (is_array($rows) && $rows !== []) {
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            }
        } finally {
            $this->setForeignKeyChecks($driver, true);
        }

        return redirect()->route('backups.index')->with('success', 'Data berhasil dipulihkan dari cadangan terakhir.');
    }

    public function download(): BinaryFileResponse|RedirectResponse
    {
        $path = $this->backupPath();

        if (! is_file($path)) {
            return redirect()->route('backups.index')->with('error', 'Belum ada file cadangan untuk diunduh.');
        }

        return response()->download($path, 'simapel-backup-'.now('Asia/Jakarta')->format('Y-m-d_His').'.json');
    }

    public function destroy(): RedirectResponse
    {
        $path = $this->backupPath();

        if (is_file($path)) {
            $trashDir = storage_path('app/backups_trash');
            if (! is_dir($trashDir)) {
                mkdir($trashDir, 0755, true);
            }

            // Bersihkan file karantina yang sudah kedaluwarsa (> 10 menit).
            foreach (glob($trashDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $oldFile) {
                if (is_file($oldFile) && (time() - filemtime($oldFile)) > 600) {
                    @unlink($oldFile);
                }
            }

            $trashPath = $trashDir . DIRECTORY_SEPARATOR . 'backup-' . now()->format('YmdHis') . '.json';
            if (@rename($path, $trashPath)) {
                session()->put('undo_delete_payload', [
                    'type' => 'backup_file',
                    'trash_path' => $trashPath,
                    'target_path' => $path,
                ]);
            } else {
                @unlink($path);
            }
        }

        return redirect()->route('backups.index')
            ->with('success', 'Slot cadangan data telah dihapus.')
            ->with('can_undo_delete', true);
    }

    private function backupPath(): string
    {
        return storage_path(self::BACKUP_RELATIVE_PATH);
    }

    /**
     * @return list<string>
     */
    private function applicationTables(): array
    {
        $allTables = Schema::getTableListing(schemaQualified: false);

        return array_values(array_filter(
            $allTables,
            fn (string $table): bool => ! in_array($table, self::EXCLUDED_TABLES, true)
        ));
    }

    private function setForeignKeyChecks(string $driver, bool $enabled): void
    {
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS='.($enabled ? '1' : '0'));
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = '.($enabled ? 'ON' : 'OFF'));
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 2).' MB';
    }
}
