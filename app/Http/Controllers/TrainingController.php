<?php

namespace App\Http\Controllers;

use App\Application\Administration\DocumentAccess;
use App\Application\Administration\TrainingAlertsQuery;
use App\Application\Assignment\TrainingWorkload;
use App\Application\Training\Contracts\TrainingRepository;
use App\Application\Training\CreateTrainingDraft;
use App\Application\Training\FinalizeTraining;
use App\Application\Training\TrainingAccess;
use App\Application\Training\TrainingPreparation;
use App\Application\Training\UpdateTraining;
use App\Domain\Administration\DocumentDeadline;
use App\Domain\Administration\DocumentType;
use App\Domain\Organization\TeamRole;
use App\Domain\Organization\WorkTeamCode;
use App\Domain\Shared\RegistrationDeadline;
use App\Domain\Shared\WorkRegion;
use App\Domain\Training\Certification;
use App\Domain\Training\ExecutionMode;
use App\Domain\Training\LearningPathSequence;
use App\Domain\Training\ParticipantCategory;
use App\Domain\Training\Training;
use App\Domain\Training\TrainingDetails;
use App\Domain\Training\TrainingLevel;
use App\Domain\Training\TrainingMethod;
use App\Domain\Training\TrainingPhase;
use App\Domain\Training\TrainingStatus;
use App\Domain\Training\Zonation;
use App\Http\Requests\Training\TrainingRequest;
use App\Models\AdministrativeDocumentRecord;
use App\Models\LearningPathRecord;
use App\Models\PartnerRecord;
use App\Models\TeamMembership;
use App\Models\TrainingRecord;
use App\Models\WorkTeam;
use App\View\TeamRoleBadges;
use App\View\TeamSopStatus;
use App\View\TrainingPhases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

final class TrainingController extends Controller
{
    public function export(Request $request, TrainingPhases $phases, TrainingRepository $repository, TrainingAlertsQuery $alertsQuery): StreamedResponse|BinaryFileResponse|View
    {
        $filters = $request->validate([
            'team' => ['nullable', 'string', 'in:'.implode(',', array_column(WorkTeamCode::cases(), 'value'))],
            'status' => ['nullable', 'string', 'in:'.implode(',', [...array_column(TrainingStatus::cases(), 'value'), ...array_column(TrainingPhase::cases(), 'value')])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'format' => ['nullable', 'string', 'in:csv,xls,print,zip'],
        ]);

        $query = TrainingRecord::query()->with(['team', 'learningPath', 'partner', 'assignments']);

        if (! empty($filters['team'])) {
            $query->whereHas('team', fn ($team) => $team->where('code', $filters['team']));
        }

        $status = $filters['status'] ?? null;

        if ($status !== null && ($statusCase = TrainingStatus::tryFrom($status)) !== null) {
            $query->where('status', $statusCase);
        } elseif ($status !== null && ($phase = TrainingPhase::tryFrom($status)) !== null) {
            $phases->scope($query, $phase);
        }

        if (! empty($filters['from'])) {
            $query->whereNotNull('training_end')->where('training_end', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereNotNull('training_start')->where('training_start', '<=', $filters['to']);
        }

        $trainings = $query
            ->orderByRaw('COALESCE(training_start, registration_start, created_at) ASC')
            ->get();

        $alerts = [];
        foreach ($trainings as $record) {
            $domain = $repository->find($record->id);
            $alerts[$record->id] = $domain === null ? [] : $alertsQuery->for($domain);
        }
        $printedAt = now('Asia/Jakarta')->translatedFormat('d F Y H:i').' WIB';

        $filterParts = [];
        if (! empty($filters['team'])) {
            $filterParts[] = 'Tim Kerja: '.$filters['team'];
        }
        if (! empty($filters['status'])) {
            $filterParts[] = 'Status: '.$filters['status'];
        }
        if (! empty($filters['from']) || ! empty($filters['to'])) {
            $filterParts[] = 'Pelaksanaan: '.($filters['from'] ?? '...').' s.d. '.($filters['to'] ?? '...');
        }
        $filterSummary = $filterParts !== [] ? implode(' | ', $filterParts) : 'Semua data (tanpa filter)';

        $rows = [];
        foreach ($trainings as $index => $training) {
            $regStart = $training->registration_start?->format('d/m/Y') ?? '-';
            $regEnd = $training->registration_end?->format('d/m/Y') ?? '-';
            $trainStart = $training->training_start?->format('d/m/Y') ?? '-';
            $trainEnd = $training->training_end?->format('d/m/Y') ?? '-';

            $subTitle = $training->level?->fullLabel() ?? 'Level belum diisi';
            if ($training->learningPath) {
                $subTitle .= ' · '.$training->learningPath->name;
            }

            $trainingAlerts = $alerts[$training->id] ?? [];
            $alertText = $trainingAlerts !== []
                ? implode('; ', array_map(
                    fn (\App\Domain\Administration\TrainingAlert $alert): string => $alert->label.($alert->detail !== '' ? ' ('.$alert->detail.')' : ''),
                    $trainingAlerts
                ))
                : '-';

            $locationParts = array_filter([
                $training->method?->label(),
                $training->execution?->label(),
                $training->partner_location ?? $training->partner?->name,
            ]);
            $location = $locationParts !== [] ? implode(' - ', $locationParts) : '-';

            $statusText = ($training->status?->label() ?? '-').' ('.($phases->for($training)?->label() ?? 'Jadwal belum lengkap').')';
            if ($alertText !== '-') {
                $statusText .= ' | '.$alertText;
            }

            $monthDate = $training->training_start ?? $training->registration_start;
            $monthLabel = $monthDate !== null
                ? mb_strtoupper($monthDate->translatedFormat('F Y'))
                : 'JADWAL BELUM LENGKAP';

            $rows[] = [
                'month_label' => $monthLabel,
                'no' => $index + 1,
                'period' => $regStart.' s.d. '.$regEnd,
                'location' => $location,
                'academy' => $training->team?->code?->value ? $training->team->code->value.' '.($training->training_start?->format('Y') ?? '') : '-',
                'target_participants' => $training->participant_target ?? $training->registration_quota ?? '-',
                'execution' => $trainStart.' s.d. '.$trainEnd,
                'theme' => $training->name.' ('.$subTitle.')',
                'spf' => $training->sop_number ?? '-',
                'spf_creator' => '-',
                'batch' => $training->batch ?? '-',
                'venue' => $training->partner?->name ?? $training->partner_location ?? '-',
                'status_notes' => $statusText,
            ];
        }

        if (($filters['format'] ?? 'xls') === 'print') {
            return view('trainings.export-print', [
                'rows' => $rows,
                'filterSummary' => $filterSummary,
                'printedAt' => $printedAt,
            ]);
        }

        if (($filters['format'] ?? 'xls') === 'zip') {
            return $this->exportAccountabilityZip($trainings, $rows, $filterSummary, $printedAt);
        }

        $filename = 'laporan-pelatihan-simapel-'.now('Asia/Jakarta')->format('Y-m-d_His').'.xls';

        return response()->streamDownload(function () use ($rows, $filterSummary, $printedAt): void {
            echo $this->buildExcelHtml($rows, $filterSummary, $printedAt);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * @param  Collection<int, TrainingRecord>  $trainings
     * @param  list<array<string, mixed>>  $rows
     */
    private function exportAccountabilityZip(Collection $trainings, array $rows, string $filterSummary, string $printedAt): BinaryFileResponse
    {
        $rootFolder = '1. Folder pertanggungjawaban pelatihan';
        $zipPath = tempnam(sys_get_temp_dir(), 'simapel_pj_');
        if ($zipPath === false) {
            abort(500, 'Gagal membuat file sementara.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal membuka arsip ZIP.');
        }

        $zip->addFromString($rootFolder.'/Rekap_Master_Jadwal_Pelatihan.xls', $this->buildExcelHtml($rows, $filterSummary, $printedAt));

        $trainingIds = $trainings->pluck('id')->all();
        $docsByTraining = AdministrativeDocumentRecord::query()
            ->whereIn('training_id', $trainingIds)
            ->get()
            ->groupBy('training_id');

        $userIds = $trainings->flatMap(fn (TrainingRecord $t) => $t->assignments->pluck('user_id'))
            ->merge($docsByTraining->flatten()->pluck('assignee_id'))
            ->filter()
            ->unique()
            ->all();
        $userNames = \App\Models\User::query()->whereIn('id', $userIds)->pluck('name', 'id');

        foreach ($trainings as $index => $training) {
            $row = $rows[$index] ?? [];
            $datePrefix = $training->training_start?->format('Ymd') ?? '00000000';
            $safeName = trim((string) preg_replace('/[\\\\\\/\\:\\*\\?\\"\\<\\>\\|]+/', '-', $training->name));
            $subFolder = $rootFolder.'/'.$datePrefix.' - '.($safeName !== '' ? $safeName : 'Pelatihan-'.$training->id);

            $docs = $docsByTraining->get($training->id, collect())->keyBy(fn (AdministrativeDocumentRecord $d): string => $d->type->value);
            $docRowsHtml = '';
            $docTxtLines = [];
            foreach (DocumentType::cases() as $docType) {
                /** @var AdministrativeDocumentRecord|null $doc */
                $doc = $docs->get($docType->value);
                $days = match ($docType) {
                    DocumentType::Bap => $training->sop_bap_days,
                    DocumentType::Sk => $training->sop_sk_days,
                    DocumentType::St => $training->sop_st_days,
                };
                $deadlineLabel = $days !== null ? 'H+'.$days : '-';
                $docStatus = $doc?->status?->label() ?? 'Belum';
                $docNumDate = trim(($doc?->number ?? '-').' '.($doc?->document_date?->format('d/m/Y') ?? ''));
                $ownerName = $doc?->assignee_id ? ($userNames[$doc->assignee_id] ?? 'ID #'.$doc->assignee_id) : '-';
                $docUrl = $doc?->file_url ?? '-';
                $urlHtml = $docUrl !== '-' ? '<a href="'.e($docUrl).'" target="_blank">'.e($docUrl).'</a>' : '-';

                $docRowsHtml .= '<tr>'
                    .'<td>'.e($docType->label()).'</td>'
                    .'<td>'.e($deadlineLabel).'</td>'
                    .'<td>'.e($docStatus).'</td>'
                    .'<td>'.e($docNumDate).'</td>'
                    .'<td>'.e($ownerName).'</td>'
                    .'<td>'.$urlHtml.'</td>'
                    .'</tr>';

                $docTxtLines[] = sprintf(
                    '- %s | Tenggat: %s | Status: %s | No/Tgl: %s | PJ: %s | URL: %s',
                    $docType->label(),
                    $deadlineLabel,
                    $docStatus,
                    $docNumDate,
                    $ownerName,
                    $docUrl
                );
            }

            $assignRowsHtml = '';
            $assignTxtLines = [];
            if ($training->assignments->isEmpty()) {
                $assignRowsHtml = '<tr><td colspan="3">Belum ada penugasan tercatat.</td></tr>';
                $assignTxtLines[] = '- Belum ada penugasan tercatat.';
            } else {
                foreach ($training->assignments as $assignment) {
                    $empName = $userNames[$assignment->user_id] ?? 'Pegawai ID #'.$assignment->user_id;
                    $roleLabel = $assignment->role?->label() ?? '-';
                    $note = $assignment->conflict_reason ?? '-';
                    $assignRowsHtml .= '<tr><td>'.e($empName).'</td><td>'.e($roleLabel).'</td><td>'.e($note).'</td></tr>';
                    $assignTxtLines[] = '- '.$empName.' | Peran: '.$roleLabel.' | Keterangan: '.$note;
                }
            }

            $summaryHtml = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>'.e($training->name).'</title>'
                .'<style>body{font-family:Calibri,Arial,sans-serif;font-size:11pt;color:#111;margin:20px;}h2,h3{color:#0070C0;}table{width:100%;border-collapse:collapse;margin-bottom:16px;}th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left;vertical-align:top;}th{background:#f1f5f9;width:28%;}</style>'
                .'</head><body>'
                .'<h2>Laporan Pertanggungjawaban Kegiatan: '.e($training->name).'</h2>'
                .'<h3>1. Identitas, Jadwal &amp; Tautan Umum</h3>'
                .'<table>'
                .'<tr><th>Tim Kerja / Akademi</th><td>'.e((string) ($row['academy'] ?? '-')).'</td></tr>'
                .'<tr><th>Batch</th><td>'.e((string) ($training->batch ?? '-')).'</td></tr>'
                .'<tr><th>Status &amp; Tahapan</th><td>'.e((string) ($row['status_notes'] ?? '-')).'</td></tr>'
                .'<tr><th>Jadwal Pendaftaran</th><td>'.e((string) ($row['period'] ?? '-')).'</td></tr>'
                .'<tr><th>Jadwal Pelaksanaan</th><td>'.e((string) ($row['execution'] ?? '-')).'</td></tr>'
                .'<tr><th>Wilayah / Mitra / Lokasi</th><td>'.e($training->region?->label() ?? '-').' · '.e($training->partner?->name ?? '-').' · '.e($training->partner_location ?? '-').'</td></tr>'
                .'<tr><th>Link Pendaftaran</th><td>'.e($training->registration_url ?? '-').'</td></tr>'
                .'<tr><th>Link Silabus</th><td>'.e($training->syllabus_url ?? '-').'</td></tr>'
                .'<tr><th>Link Daftar Peserta</th><td>'.e($training->participant_list_url ?? '-').'</td></tr>'
                .'</table>'
                .'<h3>2. Kategori &amp; Kuota</h3>'
                .'<table>'
                .'<tr><th>Metode / Pelaksana</th><td>'.e($training->method?->label() ?? '-').' / '.e($training->execution?->label() ?? '-').'</td></tr>'
                .'<tr><th>Level / Sertifikasi</th><td>'.e($training->level?->fullLabel() ?? '-').' / '.e($training->certification?->label() ?? '-').'</td></tr>'
                .'<tr><th>CoC Menampilkan Nilai</th><td>'.($training->coc_shows_score === null ? '-' : ($training->coc_shows_score ? 'Ya' : 'Tidak')).'</td></tr>'
                .'<tr><th>Kategori Peserta / Zonasi</th><td>'.e($training->participant_category?->label() ?? '-').' / '.e($training->zonation?->label() ?? '-').'</td></tr>'
                .'<tr><th>Jumlah JP / Target / Kuota</th><td>'.e((string) ($training->lesson_hours ?? '-')).' JP · Target: '.e((string) ($training->participant_target ?? '-')).' · Kuota: '.e((string) ($training->registration_quota ?? '-')).'</td></tr>'
                .'</table>'
                .'<h3>3. Kelengkapan Administrasi (SOP: '.e($training->sop_number ?? '-').' v'.e((string) ($training->sop_version ?? '-')).')</h3>'
                .'<table><thead><tr><th>Dokumen</th><th>Tenggat</th><th>Status</th><th>Nomor &amp; Tanggal</th><th>Penanggung Jawab</th><th>URL Bukti</th></tr></thead>'
                .'<tbody>'.$docRowsHtml.'</tbody></table>'
                .'<h3>4. Daftar Penugasan Pegawai</h3>'
                .'<table><thead><tr><th>Nama Pegawai</th><th>Peran</th><th>Keterangan</th></tr></thead>'
                .'<tbody>'.$assignRowsHtml.'</tbody></table>'
                .'</body></html>';

            $zip->addFromString($subFolder.'/01_Laporan_Pertanggungjawaban_Kegiatan.html', $summaryHtml);

            $lines = array_merge([
                'REKAP TAUTAN & ADMINISTRASI KEGIATAN',
                '====================================',
                'Kegiatan  : '.$training->name,
                'Tim Kerja : '.($row['academy'] ?? '-').' | Batch: '.($training->batch ?? '-'),
                'SOP Acuan : '.($training->sop_number ?? '-').' (Versi '.($training->sop_version ?? '-').')',
                'Link SOP  : '.($training->sop_url ?? '-'),
                '',
                'Tautan Umum:',
                '- Pendaftaran    : '.($training->registration_url ?? '-'),
                '- Silabus        : '.($training->syllabus_url ?? '-'),
                '- Daftar Peserta : '.($training->participant_list_url ?? '-'),
                '',
                'Kelengkapan Dokumen Administrasi:',
            ], $docTxtLines, [
                '',
                'Daftar Penugasan Pegawai:',
            ], $assignTxtLines);

            $zip->addFromString($subFolder.'/02_Rekap_Tautan_dan_Administrasi.txt', implode("\r\n", $lines));
        }

        $zip->close();

        $downloadName = 'folder-pertanggungjawaban-pelatihan-'.now('Asia/Jakarta')->format('Y-m-d_His').'.zip';

        return response()->download($zipPath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function buildExcelHtml(array $rows, string $filterSummary, string $printedAt): string
    {
        ob_start();
        echo "\xEF\xBB\xBF";
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta charset="utf-8"></head><body>';
        echo '<table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:11pt;">';
        echo '<tr><td colspan="12" style="font-size:14pt;font-weight:bold;border:none;">Laporan Data Pelatihan - SIMAPEL (BLSDM Komdigi Yogyakarta)</td></tr>';
        echo '<tr><td colspan="12" style="border:none;">Filter: '.e($filterSummary).' | Tanggal Cetak: '.e($printedAt).'</td></tr>';
        echo '<tr><td colspan="12" style="border:none;">&nbsp;</td></tr>';
        echo '<tr style="background-color:#0070C0;color:#FFFFFF;font-weight:bold;text-align:center;">'
            .'<th>No</th>'
            .'<th>Tanggal Periode</th>'
            .'<th>Lokasi (Online/Offline-Nama Kab/Kota/Prov)</th>'
            .'<th>Akademi</th>'
            .'<th>Target Peserta</th>'
            .'<th>Tanggal Pelaksanaan</th>'
            .'<th>Tema</th>'
            .'<th>Surat Permohonan Fasilitasi (SPF)</th>'
            .'<th>Pembuat SPF</th>'
            .'<th>Batch Akademi</th>'
            .'<th>Venue</th>'
            .'<th>Status &amp; Catatan Kendala</th>'
            .'</tr>';

        $currentMonth = null;
        foreach ($rows as $row) {
            if ($row['month_label'] !== $currentMonth) {
                $currentMonth = $row['month_label'];
                echo '<tr style="background-color:#00B0F0;color:#000000;font-weight:bold;">'
                    .'<td colspan="12">'.e((string) $currentMonth).'</td>'
                    .'</tr>';
            }

            echo '<tr style="vertical-align:top;">'
                .'<td style="text-align:center;">'.e((string) $row['no']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['period']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['location']).'</td>'
                .'<td style="text-align:center;">'.e((string) $row['academy']).'</td>'
                .'<td style="text-align:center;">'.e((string) $row['target_participants']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['execution']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['theme']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['spf']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['spf_creator']).'</td>'
                .'<td style="text-align:center;">'.e((string) $row['batch']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['venue']).'</td>'
                .'<td style="white-space:normal;">'.e((string) $row['status_notes']).'</td>'
                .'</tr>';
        }

        echo '</table></body></html>';

        return (string) ob_get_clean();
    }

    public function index(Request $request, TrainingPhases $phases, TeamSopStatus $sopStatus, TrainingRepository $repository, TrainingAlertsQuery $alertsQuery): View
    {
        $filters = $request->validate([
            'team' => ['nullable', 'string', 'in:'.implode(',', array_column(WorkTeamCode::cases(), 'value'))],
            'status' => ['nullable', 'string', 'in:'.implode(',', [...array_column(TrainingStatus::cases(), 'value'), ...array_column(TrainingPhase::cases(), 'value')])],
            'q' => ['nullable', 'string', 'max:150'],
            'view' => ['nullable', 'string', 'in:agenda,table'],
        ]);

        // Filter Bulan & Tahun (aman: nilai invalid diabaikan tanpa error 500)
        $rawMonth = $request->query('month');
        $selectedMonth = (is_numeric($rawMonth) && (int) $rawMonth >= 1 && (int) $rawMonth <= 12) ? (int) $rawMonth : null;

        $rawYear = $request->query('year');
        $selectedYear = (is_numeric($rawYear) && strlen(trim((string) $rawYear)) === 4 && (int) $rawYear >= 2020 && (int) $rawYear <= 2035) ? (int) $rawYear : null;

        $availableYears = TrainingRecord::query()
            ->whereNotNull('training_start')
            ->pluck('training_start')
            ->map(fn ($date): int => (int) $date->format('Y'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $currentYear = (int) now('Asia/Jakarta')->format('Y');
        foreach ([$currentYear, $currentYear + 1] as $requiredYear) {
            if ($requiredYear <= 2035 && ! in_array($requiredYear, $availableYears, true)) {
                $availableYears[] = $requiredYear;
            }
        }
        rsort($availableYears);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $viewMode = $filters['view'] ?? 'agenda';

        $query = TrainingRecord::query()->with(['team', 'learningPath', 'partner']);

        if (! empty(trim((string) ($filters['q'] ?? '')))) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $filters['q'])).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', $term)
                    ->orWhere('partner_location', 'like', $term)
                    ->orWhereHas('partner', fn ($p) => $p->where('name', 'like', $term));
            });
        }

        if (! empty($filters['team'])) {
            $query->whereHas('team', fn ($team) => $team->where('code', $filters['team']));
        }

        $status = $filters['status'] ?? null;

        if ($status !== null && ($statusCase = TrainingStatus::tryFrom($status)) !== null) {
            $query->where('status', $statusCase);
        } elseif ($status !== null && ($phase = TrainingPhase::tryFrom($status)) !== null) {
            $phases->scope($query, $phase);
        }

        // Periode: irisan rentang pelaksanaan terhadap Bulan & Tahun yang dipilih (selaras /calendar).
        if ($selectedYear !== null && $selectedMonth !== null) {
            $startOfMonth = \Carbon\CarbonImmutable::create($selectedYear, $selectedMonth, 1)->startOfMonth()->format('Y-m-d');
            $endOfMonth = \Carbon\CarbonImmutable::create($selectedYear, $selectedMonth, 1)->endOfMonth()->format('Y-m-d');
            $query->whereNotNull('training_start')
                ->where('training_start', '<=', $endOfMonth)
                ->where(function ($sub) use ($startOfMonth): void {
                    $sub->where('training_end', '>=', $startOfMonth)
                        ->orWhere(function ($n) use ($startOfMonth): void {
                            $n->whereNull('training_end')->where('training_start', '>=', $startOfMonth);
                        });
                });
        } elseif ($selectedYear !== null) {
            $startOfYear = sprintf('%04d-01-01', $selectedYear);
            $endOfYear = sprintf('%04d-12-31', $selectedYear);
            $query->whereNotNull('training_start')
                ->where('training_start', '<=', $endOfYear)
                ->where(function ($sub) use ($startOfYear): void {
                    $sub->where('training_end', '>=', $startOfYear)
                        ->orWhere(function ($n) use ($startOfYear): void {
                            $n->whereNull('training_end')->where('training_start', '>=', $startOfYear);
                        });
                });
        } elseif ($selectedMonth !== null) {
            $query->where(function ($sub) use ($selectedMonth): void {
                $sub->whereMonth('training_start', $selectedMonth)
                    ->orWhereMonth('training_end', $selectedMonth);
            });
        }

        $trainings = $query
            ->orderByRaw('training_start IS NULL')
            ->orderByDesc('training_start')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $alerts = [];

        foreach ($trainings as $record) {
            $domain = $repository->find($record->id);
            $alerts[$record->id] = $domain === null ? [] : $alertsQuery->for($domain);
        }

        return view('trainings.index', [
            'trainings' => $trainings,
            'alerts' => $alerts,
            'phases' => $phases,
            'filters' => $filters,
            'viewMode' => $viewMode,
            'months' => $months,
            'years' => $availableYears,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'teamCodes' => WorkTeamCode::cases(),
            'statuses' => TrainingStatus::cases(),
            'phaseCases' => TrainingPhase::cases(),
            'sopStatus' => $sopStatus->forAll(),
        ]);
    }

    public function create(Request $request, TrainingAccess $access, TeamSopStatus $sopStatus): View
    {
        $teams = $this->teamsFor($access->creatableTeamIds((int) $request->user()?->getAuthIdentifier()));
        $draft = new TrainingRecord;

        $location = trim((string) $request->query('location', ''));
        if ($location !== '' && $location !== 'Belum ditentukan') {
            $draft->partner_location = mb_substr($location, 0, 255);
        }

        $prefillYear = $request->integer('year');
        $prefillMonth = $request->integer('month');
        if ($prefillYear >= 2020 && $prefillYear <= 2035 && $prefillMonth >= 1 && $prefillMonth <= 12) {
            $maxDay = \Carbon\CarbonImmutable::create($prefillYear, $prefillMonth, 1)->daysInMonth;
            $rawDay = $request->integer('day');
            $prefillDay = ($rawDay >= 1 && $rawDay <= $maxDay) ? $rawDay : 1;
            $draft->training_start = \Carbon\CarbonImmutable::create($prefillYear, $prefillMonth, $prefillDay);
        }

        $selectedTeamId = null;
        $teamParam = $request->query('team');
        if (is_string($teamParam) && trim($teamParam) !== '') {
            $teamCode = WorkTeamCode::tryFrom(strtoupper(trim($teamParam)));
            if ($teamCode !== null) {
                $matchedTeam = $teams->firstWhere('code', $teamCode);
                if ($matchedTeam !== null) {
                    $selectedTeamId = $matchedTeam->id;
                }
            } elseif (ctype_digit(trim($teamParam))) {
                $selectedTeamId = (int) trim($teamParam);
                $matchedTeam = $teams->firstWhere('id', $selectedTeamId);
            }
        }

        if ($draft->training_start !== null && isset($matchedTeam) && $matchedTeam !== null) {
            $sop = $sopStatus->for($matchedTeam->code);
            $readyDays = $sop['ready_days'] ?? ($sop['provision']->ready_days ?? null);
            if (is_numeric($readyDays) && (int) $readyDays > 0) {
                $draft->registration_end = $draft->training_start->subDays((int) $readyDays);
            }
        }

        return view('trainings.form', $this->formData($draft, $teams, $sopStatus) + [
            'selectedTeamId' => $selectedTeamId,
        ]);
    }

    public function store(TrainingRequest $request, CreateTrainingDraft $createDraft): RedirectResponse
    {
        $id = $createDraft->handle((int) $request->user()?->getAuthIdentifier(), $request->teamId(), $request->toInput());

        return redirect()->route('trainings.show', $id)->with('success', 'Draft pelatihan dibuat.');
    }

    public function show(
        Request $request,
        TrainingRecord $training,
        TrainingRepository $trainings,
        TrainingPreparation $preparation,
        TrainingPhases $phases,
        TeamSopStatus $sopStatus,
        TrainingWorkload $workload,
        TeamRoleBadges $teamRoles,
        TrainingAlertsQuery $alertsQuery,
        DocumentAccess $documentAccess,
    ): View {
        $training->load(['partner', 'team', 'learningPath', 'assignments' => fn ($query) => $query->with('user')->orderBy('role')->orderBy('id')]);
        $domain = $trainings->find($training->id);
        $sequence = null;

        if ($training->learningPath !== null) {
            $byLevel = [];

            foreach ($training->learningPath->trainings()->whereNotNull('level')->get() as $member) {
                if ($member->level !== null) {
                    $byLevel[$member->level->value] = $member;
                }
            }

            $sequence = new LearningPathSequence($byLevel);
        }

        $backTarget = $this->resolveBackTarget($request, $training->id);

        return view('trainings.show', [
            'training' => $training,
            'backTarget' => $backTarget,
            'phase' => $phases->for($training),
            'warnings' => $domain === null ? [] : $preparation->warningsFor($domain),
            'missing' => $domain === null || $domain->isFinal() ? [] : $domain->details->missingForFinal(),
            'sopStatus' => $sopStatus->for($training->team->code),
            'sequence' => $sequence,
            'assignments' => $training->assignments,
            'alerts' => $domain === null ? [] : $alertsQuery->for($domain),
            'deadlines' => self::deadlines($domain),
            'registrationDeadline' => $domain?->details->schedule->registrationEnd === null
                ? null
                : RegistrationDeadline::label($domain->details->schedule->registrationEnd, $domain->details->registrationClosesAt, $domain->details->region),
            'documents' => AdministrativeDocumentRecord::query()->where('training_id', $training->id)->with('assignee')->get()
                ->sortBy(fn (AdministrativeDocumentRecord $document): int => (int) array_search($document->type, DocumentType::cases(), true))->values(),
            'canDelegate' => $documentAccess->canDelegate((int) $request->user()?->getAuthIdentifier(), $training->id),
            'updatable' => $documentAccess->updatableIn((int) $request->user()?->getAuthIdentifier(), $training->id),
            'secretaries' => TeamMembership::query()->where('work_team_id', $training->work_team_id)->where('role', TeamRole::Sekretaris)->with('user')->get(),
            'teamRoles' => $teamRoles->forYear($training->team->year),
            'conflicts' => $domain === null ? [] : $workload->conflictsFor($domain, array_values(array_unique(array_map(intval(...), $training->assignments->pluck('user_id')->all())))),
        ]);
    }

    public function edit(Request $request, TrainingRecord $training, TrainingAccess $access, TeamSopStatus $sopStatus): View
    {
        $training->load('team');
        $teamIds = $training->status === TrainingStatus::Final
            ? [$training->work_team_id]
            : $this->withCurrent($access->creatableTeamIds((int) $request->user()?->getAuthIdentifier()), $training->work_team_id);

        return view('trainings.form', $this->formData($training, $this->teamsFor($teamIds), $sopStatus) + [
            'selectedTeamId' => $training->work_team_id,
        ]);
    }

    public function update(TrainingRequest $request, TrainingRecord $training, UpdateTraining $updateTraining): RedirectResponse
    {
        $changed = $updateTraining->handle((int) $request->user()?->getAuthIdentifier(), $training->id, $request->teamId(), $request->toInput());

        return redirect()->route('trainings.show', $training)->with('success', $changed ? 'Pelatihan diperbarui.' : 'Tidak ada perubahan.');
    }

    public function finalize(Request $request, TrainingRecord $training, FinalizeTraining $finalize): RedirectResponse
    {
        $warnings = $finalize->handle((int) $request->user()?->getAuthIdentifier(), $training->id);

        $response = redirect()->route('trainings.show', $training)->with('success', 'Pelatihan difinalisasi. Salinan ketentuan SOP tim kerja disimpan.');

        return $warnings === [] ? $response : $response->with('warning', 'Peringatan: '.implode(' ', $warnings));
    }

    /**
     * Tentukan tujuan tombol kembali secara aman (same-origin + allowlist + session).
     *
     * @return array{url: string, label: string}
     */
    private function resolveBackTarget(Request $request, int $trainingId): array
    {
        $sessionKey = "training_back.{$trainingId}";
        $previous = url()->previous();
        $appHost = strtolower((string) parse_url(url('/'), PHP_URL_HOST));

        if (is_string($previous) && $previous !== '' && ! str_starts_with($previous, '//')) {
            $scheme = strtolower((string) parse_url($previous, PHP_URL_SCHEME));
            $host = strtolower((string) parse_url($previous, PHP_URL_HOST));
            $path = rtrim((string) parse_url($previous, PHP_URL_PATH), '/') ?: '/';

            if (in_array($scheme, ['http', 'https'], true) && $host === $appHost) {
                $label = match (true) {
                    $path === '/dashboard' => '← Dashboard',
                    $path === '/calendar' => '← Kalender',
                    $path === '/trainings' => '← Daftar',
                    $path === '/workload' || preg_match('#^/workload/\d+$#', $path) === 1 => '← Beban Kerja',
                    default => null,
                };

                if ($label !== null) {
                    $target = ['url' => $previous, 'label' => $label];
                    $request->session()->put($sessionKey, $target);

                    return $target;
                }
            }
        }

        $stored = $request->session()->get($sessionKey);
        if (is_array($stored) && isset($stored['url'], $stored['label']) && is_string($stored['url']) && is_string($stored['label'])) {
            return ['url' => $stored['url'], 'label' => $stored['label']];
        }

        return ['url' => route('trainings.index'), 'label' => '← Daftar'];
    }

    /**
     * Tenggat tiap dokumen dan administrasi siap dari salinan ketentuan pada pelatihan.
     *
     * @return array<string, \DateTimeImmutable>
     */
    private static function deadlines(?Training $training): array
    {
        $registrationEnd = $training?->details->schedule->registrationEnd;
        $deadlines = $training?->sopSnapshot?->deadlines;

        if ($registrationEnd === null || $deadlines === null) {
            return [];
        }

        $result = ['ready' => DocumentDeadline::ready($registrationEnd, $deadlines)];

        foreach (DocumentType::cases() as $type) {
            $result[$type->value] = DocumentDeadline::for($type, $registrationEnd, $deadlines);
        }

        return $result;
    }

    /**
     * @param  list<int>|null  $teamIds  null berarti semua tim
     * @return Collection<int, WorkTeam>
     */
    private function teamsFor(?array $teamIds): Collection
    {
        return WorkTeam::query()
            ->when($teamIds !== null, fn ($query) => $query->whereIn('id', $teamIds ?? []))
            ->orderByDesc('year')
            ->orderBy('code')
            ->get();
    }

    /**
     * @param  list<int>|null  $teamIds
     * @return list<int>|null
     */
    private function withCurrent(?array $teamIds, int $currentTeamId): ?array
    {
        return $teamIds === null ? null : array_values(array_unique([...$teamIds, $currentTeamId]));
    }

    /**
     * @param  Collection<int, WorkTeam>  $teams
     * @return array<string, mixed>
     */
    private function formData(TrainingRecord $training, Collection $teams, TeamSopStatus $sopStatus): array
    {
        $teamPatterns = ! $training->exists ? $this->buildTeamPatterns($teams) : [];

        return [
            'training' => $training,
            'teams' => $teams,
            'teamPatterns' => $teamPatterns,
            'paths' => LearningPathRecord::query()
                ->whereIn('work_team_id', $teams->pluck('id'))
                ->with('team')
                ->orderBy('name')
                ->get()
                ->groupBy(fn (LearningPathRecord $path): string => $path->team->label().' '.$path->team->year),
            'sopStatus' => $sopStatus->forAll(),
            'methods' => TrainingMethod::cases(),
            'levels' => TrainingLevel::cases(),
            'certifications' => Certification::cases(),
            'executions' => ExecutionMode::cases(),
            'participantCategories' => ParticipantCategory::cases(),
            'zonations' => Zonation::cases(),
            'required' => TrainingDetails::REQUIRED_FOR_FINAL,
            'regions' => WorkRegion::cases(),
            'partners' => PartnerRecord::query()->orderBy('name')->get(['id', 'name', 'region']),
            'locationSuggestions' => TrainingRecord::query()
                ->whereNotNull('partner_location')
                ->where('partner_location', '!=', '')
                ->distinct()
                ->orderBy('partner_location')
                ->pluck('partner_location')
                ->all(),
            'nameSuggestions' => TrainingRecord::query()
                ->whereNotNull('name')
                ->where('name', '!=', '')
                ->distinct()
                ->orderBy('name')
                ->pluck('name')
                ->all(),
        ];
    }

    /**
     * Hitung modus (nilai paling sering dipakai) dari 10 pelatihan terakhir tiap tim kerja.
     *
     * @param  Collection<int, mixed>  $teams
     * @return array<int, array<string, string>>
     */
    private function buildTeamPatterns(Collection $teams): array
    {
        $fieldMap = [
            'partner_location' => 'partner_location',
            'method' => 'method',
            'lesson_hours' => 'lesson_hours',
            'participant_target' => 'participant_target',
            'registration_quota' => 'registration_quota',
            'level' => 'level',
            'certification' => 'certification',
            'execution' => 'execution',
            'participant_category' => 'participant_category',
            'zonation' => 'zonation',
            'region' => 'work_region',
        ];

        $patterns = [];

        foreach ($teams as $team) {
            $recent = TrainingRecord::query()
                ->where('work_team_id', $team->id)
                ->orderByDesc('id')
                ->limit(10)
                ->get(array_keys($fieldMap));

            if ($recent->isEmpty()) {
                continue;
            }

            $teamPattern = [];
            foreach ($fieldMap as $column => $formField) {
                $counts = [];
                foreach ($recent as $record) {
                    $raw = $record->{$column};
                    if ($raw instanceof \BackedEnum) {
                        $val = (string) $raw->value;
                    } elseif ($raw !== null) {
                        $val = trim((string) $raw);
                    } else {
                        $val = '';
                    }

                    if ($val === '') {
                        continue;
                    }

                    $counts[$val] = ($counts[$val] ?? 0) + 1;
                }

                if ($counts !== []) {
                    arsort($counts);
                    $teamPattern[$formField] = (string) array_key_first($counts);
                }
            }

            if ($teamPattern !== []) {
                $patterns[(int) $team->id] = $teamPattern;
            }
        }

        return $patterns;
    }
}
