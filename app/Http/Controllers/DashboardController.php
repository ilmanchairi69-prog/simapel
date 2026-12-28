<?php

namespace App\Http\Controllers;

use App\Application\Administration\DashboardOverview;
use App\Models\TrainingRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardOverview $overview): View
    {
        /** @var User $user */
        $user = $request->user();

        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $year = (int) $today->format('Y');
        $month = (int) $today->format('n');

        $yearTrainings = TrainingRecord::query()
            ->where(function ($q) use ($year): void {
                $q->whereYear('training_start', $year)
                    ->orWhere(function ($sub) use ($year): void {
                        $sub->whereNull('training_start')
                            ->whereYear('registration_start', $year);
                    });
            })
            ->get(['training_start', 'registration_start']);

        $endOfMonth = $today->endOfMonth();

        $calKpi = [
            'year' => $year,
            'monthName' => $today->translatedFormat('F'),
            'total' => $yearTrainings->count(),
            'upcoming' => $yearTrainings->filter(function (TrainingRecord $r) use ($today, $endOfMonth): bool {
                $d = $r->training_start ?? $r->registration_start;

                return $d !== null && $d->greaterThanOrEqualTo($today) && $d->lessThanOrEqualTo($endOfMonth);
            })->count(),
            'thisMonth' => $yearTrainings->filter(function (TrainingRecord $r) use ($year, $month): bool {
                $d = $r->training_start ?? $r->registration_start;

                return $d !== null && (int) $d->format('Y') === $year && (int) $d->format('n') === $month;
            })->count(),
        ];

        $delegationRequests = [];
        $isSuperAdmin = $user->role->isSuperAdmin();
        $ketuaTeamIds = \Illuminate\Support\Facades\DB::table('team_memberships')
            ->where('user_id', $user->id)
            ->where('role', 'ketua')
            ->pluck('work_team_id')
            ->all();

        if ($isSuperAdmin || $ketuaTeamIds !== []) {
            $unassignedDocs = \Illuminate\Support\Facades\DB::table('administrative_documents as d')
                ->join('trainings as t', 't.id', '=', 'd.training_id')
                ->whereNull('d.assignee_id')
                ->select(['d.id', 'd.training_id', 'd.type', 't.name as training_name', 't.work_team_id'])
                ->get();
            foreach ($unassignedDocs as $uDoc) {
                if (! \Illuminate\Support\Facades\Cache::has('simapel_doc_req_'.$uDoc->id)) {
                    continue;
                }
                if ($isSuperAdmin || in_array((int) $uDoc->work_team_id, array_map('intval', $ketuaTeamIds), true)) {
                    $delegationRequests[] = [
                        'training_id' => $uDoc->training_id,
                        'training_name' => $uDoc->training_name,
                        'doc_label' => strtoupper((string) $uDoc->type),
                    ];
                }
            }
        }

        $secretaryReminders = [];
        $sekretarisTeamIds = \Illuminate\Support\Facades\DB::table('team_memberships')
            ->where('user_id', $user->id)
            ->where('role', 'sekretaris')
            ->pluck('work_team_id')
            ->all();

        if ($sekretarisTeamIds !== []) {
            $pendingDocs = \Illuminate\Support\Facades\DB::table('administrative_documents as d')
                ->join('trainings as t', 't.id', '=', 'd.training_id')
                ->whereIn('t.work_team_id', array_map('intval', $sekretarisTeamIds))
                ->whereIn('d.status', ['belum', 'dalam_proses'])
                ->select(['d.id as doc_id', 'd.training_id', 'd.type', 'd.status', 't.name as training_name'])
                ->limit(15)
                ->get();
            foreach ($pendingDocs as $pDoc) {
                $secretaryReminders[] = [
                    'training_id' => $pDoc->training_id,
                    'doc_id' => $pDoc->doc_id,
                    'training_name' => $pDoc->training_name,
                    'doc_label' => strtoupper((string) $pDoc->type),
                    'status_label' => $pDoc->status === 'dalam_proses' ? 'Dalam proses' : 'Belum',
                ];
            }
        }

        $ketuaReminders = [];
        if ($ketuaTeamIds !== []) {
            $h3Limit = $today->addDays(3)->toDateString();
            $ketuaDocs = \Illuminate\Support\Facades\DB::table('administrative_documents as d')
                ->join('trainings as t', 't.id', '=', 'd.training_id')
                ->whereIn('t.work_team_id', array_map('intval', $ketuaTeamIds))
                ->whereIn('d.status', ['belum', 'dalam_proses'])
                ->whereNotNull('t.registration_end')
                ->whereDate('t.registration_end', '<=', $h3Limit)
                ->orderBy('t.registration_end')
                ->select(['d.id as doc_id', 'd.training_id', 'd.type', 'd.status', 't.name as training_name', 't.registration_end'])
                ->limit(15)
                ->get();

            foreach ($ketuaDocs as $kDoc) {
                $ketuaReminders[] = [
                    'training_id' => $kDoc->training_id,
                    'training_name' => $kDoc->training_name,
                    'doc_label' => strtoupper((string) $kDoc->type),
                    'status_label' => $kDoc->status === 'dalam_proses' ? 'Dalam proses' : 'Belum',
                    'deadline_label' => \Carbon\CarbonImmutable::parse($kDoc->registration_end)->locale('id')->translatedFormat('d M Y'),
                ];
            }
        }

        return view('dashboard.index', [
            'user' => $user,
            'overview' => $overview->for($user->id),
            'calKpi' => $calKpi,
            'delegationRequests' => $delegationRequests,
            'secretaryReminders' => $secretaryReminders,
            'ketuaReminders' => $ketuaReminders,
        ]);
    }
}
