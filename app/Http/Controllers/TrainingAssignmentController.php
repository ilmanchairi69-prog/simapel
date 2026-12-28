<?php

namespace App\Http\Controllers;

use App\Application\Assignment\TrainingWorkload;
use App\Application\Assignment\UpdateTrainingAssignments;
use App\Application\Training\Contracts\TrainingRepository;
use App\Domain\Assignment\AssignmentRole;
use App\Http\Requests\Training\TrainingAssignmentsRequest;
use App\Models\TrainingRecord;
use App\Models\User;
use App\View\TeamRoleBadges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

final class TrainingAssignmentController extends Controller
{
    public function edit(TrainingRecord $training, TrainingRepository $trainings, TrainingWorkload $workload, TeamRoleBadges $teamRoles): View
    {
        $training->load(['team', 'assignments']);
        $assigned = $training->assignments;
        $domain = $trainings->find($training->id);

        // Pegawai aktif, ditambah pegawai nonaktif yang masih tercatat agar dapat dicabut.
        $employees = User::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $assigned->pluck('user_id')))
            ->orderBy('name')
            ->get(['id', 'name', 'jabatan', 'is_active', 'can_be_admin']);

        $conflicts = $domain === null ? [] : $workload->conflictsFor($domain);

        return view('trainings.assignments', [
            'training' => $training,
            'employees' => $employees,
            'adminIds' => $assigned->where('role', AssignmentRole::Admin)->pluck('user_id')->all(),
            'panitiaIds' => $assigned->where('role', AssignmentRole::Panitia)->pluck('user_id')->all(),
            'teamRoles' => $teamRoles->forYear($training->team->year),
            'conflicts' => $conflicts,
            'range' => $domain?->details->schedule->assignmentRange(),
        ]);
    }

    public function update(TrainingAssignmentsRequest $request, TrainingRecord $training, UpdateTrainingAssignments $update): RedirectResponse
    {
        $plan = $update->handle(
            (int) $request->user()?->getAuthIdentifier(),
            $training->id,
            $request->ids('admins'),
            $request->ids('panitia'),
            $request->forceReason(),
        );

        $message = $plan->isEmpty()
            ? 'Tidak ada perubahan penugasan.'
            : sprintf('Penugasan disimpan: %d ditambahkan, %d dicabut%s.', count($plan->added), count($plan->removed), $plan->conflicts === [] ? '' : ', '.count($plan->conflicts).' dengan alasan bentrok');

        return redirect()->route('trainings.show', $training)->with('success', $message);
    }

    public function recommend(Request $request, TrainingRecord $training, TrainingRepository $trainings, TrainingWorkload $workload): JsonResponse
    {
        $training->load(['team', 'assignments']);
        $assignedIds = $training->assignments->pluck('user_id')->map(fn ($id): int => (int) $id)->all();

        $domain = $trainings->find($training->id);
        $conflicts = $domain === null ? [] : $workload->conflictsFor($domain);

        // Ambil maks. 10 pelatihan terakhir lintas tim kerja (tanpa filter work_team_id).
        $recentTrainings = TrainingRecord::query()
            ->with(['team', 'assignments'])
            ->where('id', '!=', $training->id)
            ->orderByDesc('training_start')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $sampleSize = $recentTrainings->count();

        $historyStats = [];
        foreach ($recentTrainings as $rt) {
            foreach ($rt->assignments as $a) {
                $uid = (int) $a->user_id;
                if (! isset($historyStats[$uid])) {
                    $historyStats[$uid] = ['count' => 0, 'admin' => 0, 'panitia' => 0];
                }
                $historyStats[$uid]['count']++;
                $roleVal = $a->role instanceof \BackedEnum ? $a->role->value : (string) $a->role;
                if ($roleVal === 'admin') {
                    $historyStats[$uid]['admin']++;
                } else {
                    $historyStats[$uid]['panitia']++;
                }
            }
        }

        $employees = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'jabatan', 'can_be_admin'])
            ->keyBy('id');

        $candidates = [];
        foreach ($employees as $uid => $emp) {
            if (in_array((int) $uid, $assignedIds, true)) {
                continue;
            }
            $stat = $historyStats[(int) $uid] ?? ['count' => 0, 'admin' => 0, 'panitia' => 0];
            $hasConflict = isset($conflicts[(int) $uid]);
            $preferredRole = ($emp->can_be_admin && $stat['admin'] > $stat['panitia']) ? 'admin' : 'panitia';

            $candidates[] = [
                'user_id' => (int) $uid,
                'name' => (string) $emp->name,
                'jabatan' => (string) ($emp->jabatan ?? ''),
                'can_be_admin' => (bool) $emp->can_be_admin,
                'history_count_last_10' => $stat['count'],
                'preferred_role' => $preferredRole,
                'has_conflict' => $hasConflict,
            ];
        }

        usort($candidates, function (array $a, array $b): int {
            if ($a['has_conflict'] !== $b['has_conflict']) {
                return $a['has_conflict'] ? 1 : -1;
            }
            return $b['history_count_last_10'] <=> $a['history_count_last_10'];
        });

        $topCandidates = array_slice($candidates, 0, 20);
        $source = 'fallback';
        $aiItems = [];

        $apiKey = trim((string) (config('services.gemini.key') ?: env('GEMINI_API_KEY', '')));
        if ($apiKey !== '' && $topCandidates !== []) {
            $candidateLines = array_map(
                fn (array $c): string => "- ID:{$c['user_id']} | {$c['name']} | BisaAdmin:".($c['can_be_admin'] ? 'Ya' : 'Tidak')." | Frek10:{$c['history_count_last_10']} | PeranBiasa:{$c['preferred_role']} | Bentrok:".($c['has_conflict'] ? 'Ya' : 'Tidak'),
                $topCandidates
            );

            $prompt = "Anda adalah asisten penugasan SIMAPEL. Berdasarkan pola {$sampleSize} pelatihan terakhir lintas tim kerja, rekomendasikan maksimal 5 pegawai terbaik untuk pelatihan \"{$training->name}\".\n"
                ."Utamakan pegawai dengan frekuensi tinggi di {$sampleSize} pelatihan terakhir, tidak bentrok, dan peran sesuai (admin hanya jika BisaAdmin:Ya).\n"
                ."KANDIDAT VALID:\n".implode("\n", $candidateLines)."\n\n"
                ."Balas HANYA dengan JSON array valid tanpa markdown, format: [{\"user_id\":12,\"suggested_role\":\"panitia\",\"reason\":\"Alasan singkat 1 kalimat\"}]";

            try {
                $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key={$apiKey}";
                $payload = [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['maxOutputTokens' => 1536],
                ];

                $response = null;
                for ($attempt = 0; $attempt < 2; $attempt++) {
                    $response = Http::timeout(15)->post($endpoint, $payload);
                    if (! in_array($response->status(), [429, 503], true)) {
                        break;
                    }
                    usleep(400000);
                }

                if ($response && $response->successful()) {
                    $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                    $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($rawText));
                    $decoded = json_decode((string) $cleanJson, true);
                    if (is_array($decoded)) {
                        $aiItems = $decoded;
                        $source = 'ai';
                    }
                }
            } catch (\Throwable $e) {
                $source = 'fallback';
            }
        }

        $recommendations = [];
        $seen = [];

        if ($source === 'ai' && $aiItems !== []) {
            foreach ($aiItems as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $uid = (int) ($item['user_id'] ?? 0);
                if ($uid <= 0 || isset($seen[$uid]) || in_array($uid, $assignedIds, true) || ! $employees->has($uid)) {
                    continue;
                }
                $emp = $employees->get($uid);
                $role = (string) ($item['suggested_role'] ?? 'panitia');
                if (! in_array($role, ['admin', 'panitia'], true)) {
                    $role = 'panitia';
                }
                if ($role === 'admin' && ! $emp->can_be_admin) {
                    $role = 'panitia';
                }
                $stat = $historyStats[$uid] ?? ['count' => 0];
                $seen[$uid] = true;
                $recommendations[] = [
                    'user_id' => $uid,
                    'name' => (string) $emp->name,
                    'jabatan' => (string) ($emp->jabatan ?? ''),
                    'suggested_role' => $role,
                    'role_label' => $role === 'admin' ? 'Admin' : 'Panitia',
                    'history_count_last_10' => $stat['count'],
                    'has_conflict' => isset($conflicts[$uid]),
                    'reason' => trim((string) ($item['reason'] ?? "Aktif {$stat['count']}x pada {$sampleSize} pelatihan terakhir lintas tim.")),
                ];
            }
        }

        if ($recommendations === []) {
            $source = 'fallback';
            foreach (array_slice($candidates, 0, 5) as $c) {
                $recommendations[] = [
                    'user_id' => $c['user_id'],
                    'name' => $c['name'],
                    'jabatan' => $c['jabatan'],
                    'suggested_role' => $c['preferred_role'],
                    'role_label' => $c['preferred_role'] === 'admin' ? 'Admin' : 'Panitia',
                    'history_count_last_10' => $c['history_count_last_10'],
                    'has_conflict' => $c['has_conflict'],
                    'reason' => $c['history_count_last_10'] > 0
                        ? "Bertugas {$c['history_count_last_10']}x pada {$sampleSize} pelatihan terakhir lintas tim."
                        : 'Pegawai aktif tersedia tanpa bentrok jadwal.',
                ];
            }
        }

        return response()->json([
            'source' => $source,
            'sample_size' => $sampleSize,
            'recommendations' => $recommendations,
        ]);
    }
}
