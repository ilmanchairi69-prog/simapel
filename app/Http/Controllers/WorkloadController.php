<?php

namespace App\Http\Controllers;

use App\Application\Workload\WorkloadMap;
use App\Domain\Organization\TeamRole;
use App\Domain\Organization\WorkTeamCode;
use App\Domain\Workload\Granularity;
use App\Models\TeamMembership;
use App\Models\TrainingRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pemetaan beban kerja (langkah 7): terbuka untuk semua pegawai (K9).
 */
final class WorkloadController extends Controller
{
    public function index(Request $request, WorkloadMap $workload): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->canViewAllWorkloads($user)) {
            return redirect()->route('workload.show', $user->id);
        }

        $filters = $this->filters($request);
        $granularity = Granularity::tryFrom($filters['granularity'] ?? '') ?? Granularity::Minggu;
        $today = \Carbon\CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $defaultFrom = $granularity === Granularity::Bulan
            ? $today->startOfMonth()->format('Y-m-d')
            : $today->startOfWeek(\Carbon\CarbonInterface::MONDAY)->format('Y-m-d');
        $defaultTo = $granularity === Granularity::Bulan
            ? $today->startOfMonth()->addMonths(2)->endOfMonth()->format('Y-m-d')
            : $today->startOfWeek(\Carbon\CarbonInterface::MONDAY)->addWeeks(9)->endOfWeek(\Carbon\CarbonInterface::SUNDAY)->format('Y-m-d');
        $range = $workload->range($filters['from'] ?? $defaultFrom, $filters['to'] ?? $defaultTo);
        $team = WorkTeamCode::tryFrom($filters['team'] ?? '');
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';

        $matrix = $workload->matrix($range, $granularity, $team);
        $matrix['rows'] = array_values(array_filter(
            $matrix['rows'],
            function (array $row) use ($search, $status): bool {
                if ($search !== '' && mb_stripos($row['employee']->name, $search) === false) {
                    return false;
                }

                return match ($status) {
                    'conflict' => (bool) $row['conflict'],
                    'load_1' => $this->hasCellCount($row['cells'], fn (int $count): bool => $count === 1),
                    'load_2' => $this->hasCellCount($row['cells'], fn (int $count): bool => $count === 2),
                    'load_3plus' => $this->hasCellCount($row['cells'], fn (int $count): bool => $count >= 3),
                    'has_task' => $row['total'] > 0,
                    'empty' => $row['total'] === 0,
                    default => true,
                };
            }
        ));

        $allTrainingIds = [];
        foreach ($matrix['rows'] as $row) {
            foreach ($row['cells'] as $cell) {
                foreach ($cell->trainingIds as $tid) {
                    $allTrainingIds[$tid] = $tid;
                }
            }
        }
        $trainingMap = $allTrainingIds !== []
            ? TrainingRecord::query()
                ->whereIn('trainings.id', array_values($allTrainingIds))
                ->leftJoin('work_teams', 'work_teams.id', '=', 'trainings.work_team_id')
                ->get(['trainings.id', 'trainings.name', 'work_teams.code as team_code', 'trainings.partner_location', 'trainings.training_start', 'trainings.training_end'])
                ->keyBy('id')
            : collect();

        return view('workload.index', $matrix + [
            'trainingMap' => $trainingMap,
            'range' => $range,
            'granularity' => $granularity,
            'team' => $team,
            'search' => $search,
            'status' => $status,
            'granularities' => Granularity::cases(),
            'teamCodes' => WorkTeamCode::cases(),
            'query' => ['from' => $range->start->format('Y-m-d'), 'to' => $range->end->format('Y-m-d')],
        ]);
    }

    public function show(Request $request, User $employee, WorkloadMap $workload): View
    {
        /** @var User $user */
        $user = $request->user();
        $canViewAll = $this->canViewAllWorkloads($user);
        if (! $canViewAll && (int) $user->id !== (int) $employee->id) {
            abort(403, 'Anda hanya dapat melihat beban kerja Anda sendiri.');
        }

        $filters = $this->filters($request);
        $defaultFrom = now('Asia/Jakarta')->format('Y-m-d');
        $range = $workload->range($filters['from'] ?? $defaultFrom, $filters['to'] ?? null);
        $data = $workload->employee($employee->id, $range);
        $items = $data['items'];

        $validatedDate = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $today = \Carbon\CarbonImmutable::now('Asia/Jakarta')->startOfDay();

        /** @var array<string, list<\App\Domain\Workload\WorkloadItem>> $byDate */
        $byDate = [];
        foreach ($items as $item) {
            $exec = $item->conflictRange();
            $cur = \Carbon\CarbonImmutable::parse($exec->start->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
            $last = \Carbon\CarbonImmutable::parse($exec->end->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
            $guard = 0;
            while ($cur->lessThanOrEqualTo($last) && $guard < 90) {
                $byDate[$cur->format('Y-m-d')][] = $item;
                $cur = $cur->addDay();
                $guard++;
            }
        }

        /** @var array<string, bool> $conflictDates */
        $conflictDates = [];
        foreach ($byDate as $dateKey => $dayItems) {
            $candidates = array_values(array_filter(
                $dayItems,
                fn (\App\Domain\Workload\WorkloadItem $i): bool => $i->role->countsForConflict()
            ));
            $n = count($candidates);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    if ($candidates[$i]->trainingId !== $candidates[$j]->trainingId
                        && $candidates[$i]->role->conflictsWith($candidates[$j]->role)) {
                        $conflictDates[$dateKey] = true;
                        break 2;
                    }
                }
            }
        }

        $rangeStart = \Carbon\CarbonImmutable::parse($range->start->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
        $rangeEnd = \Carbon\CarbonImmutable::parse($range->end->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();

        if (! empty($validatedDate['date'])) {
            $selectedDate = \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $validatedDate['date'], 'Asia/Jakarta')->startOfDay();
        } elseif ($today->betweenIncluded($rangeStart, $rangeEnd)) {
            $selectedDate = $today;
        } elseif ($conflictDates !== []) {
            $firstConflict = array_key_first($conflictDates);
            $selectedDate = \Carbon\CarbonImmutable::createFromFormat('Y-m-d', (string) $firstConflict, 'Asia/Jakarta')->startOfDay();
        } else {
            $selectedDate = $rangeStart;
        }

        $monthCursor = $rangeStart->startOfMonth();
        $lastMonth = $rangeEnd->startOfMonth();
        $monthsData = [];
        $slideIndex = 1;

        while ($monthCursor->lessThanOrEqualTo($lastMonth) && $slideIndex <= 12) {
            $mYear = (int) $monthCursor->format('Y');
            $mNum = (int) $monthCursor->format('n');
            $firstOfMonth = \Carbon\CarbonImmutable::create($mYear, $mNum, 1, 0, 0, 0, 'Asia/Jakarta');
            $gridCur = $firstOfMonth->subDays($firstOfMonth->dayOfWeek); // Minggu
            $weeks = [];
            /** @var array<int, int> $prevLanes */
            $prevLanes = [];

            for ($w = 0; $w < 6; $w++) {
                $weekStart = $gridCur;
                $weekEnd = $gridCur->addDays(6);
                $week = [];
                for ($d = 0; $d < 7; $d++) {
                    $key = $gridCur->format('Y-m-d');
                    $week[] = [
                        'date' => $gridCur,
                        'key' => $key,
                        'day' => $gridCur->day,
                        'inMonth' => (int) $gridCur->format('n') === $mNum,
                        'isToday' => $key === $today->format('Y-m-d'),
                        'isSelected' => $key === $selectedDate->format('Y-m-d'),
                        'isConflict' => isset($conflictDates[$key]),
                        'items' => $byDate[$key] ?? [],
                    ];
                    $gridCur = $gridCur->addDay();
                }

                $weekBars = [];
                foreach ($items as $item) {
                    $exec = $item->conflictRange();
                    $execStart = \Carbon\CarbonImmutable::parse($exec->start->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
                    $execEnd = \Carbon\CarbonImmutable::parse($exec->end->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
                    if ($execEnd->lessThan($weekStart) || $execStart->greaterThan($weekEnd)) {
                        continue;
                    }
                    $segStart = $execStart->greaterThan($weekStart) ? $execStart : $weekStart;
                    $segEnd = $execEnd->lessThan($weekEnd) ? $execEnd : $weekEnd;
                    $startCol = (int) $weekStart->diffInDays($segStart) + 1;
                    $span = (int) $segStart->diffInDays($segEnd) + 1;
                    $weekBars[] = [
                        'trainingId' => $item->trainingId,
                        'trainingName' => $item->trainingName,
                        'teamCode' => $item->teamCode,
                        'label' => $exec->label(),
                        'origStart' => $execStart->format('Y-m-d'),
                        'origEnd' => $execEnd->format('Y-m-d'),
                        'startCol' => max(1, min(7, $startCol)),
                        'span' => max(1, min(8 - $startCol, $span)),
                        'endCol' => max(1, min(7, $startCol + $span - 1)),
                        'isConflict' => $item->role->countsForConflict() && in_array($item->trainingId, $data['conflicts'], true),
                        'continuesLeft' => $execStart->lessThan($weekStart),
                        'continuesRight' => $execEnd->greaterThan($weekEnd),
                    ];
                }

                // Urutkan: lanjutan minggu lalu dulu (jaga lane minggu sebelumnya),
                // lalu tanggal mulai asli paling awal, durasi asli terpanjang, dan trainingId.
                usort($weekBars, static function (array $a, array $b) use ($prevLanes): int {
                    if ($a['continuesLeft'] !== $b['continuesLeft']) {
                        return $a['continuesLeft'] ? -1 : 1;
                    }
                    if ($a['continuesLeft']) {
                        $la = $prevLanes[$a['trainingId']] ?? PHP_INT_MAX;
                        $lb = $prevLanes[$b['trainingId']] ?? PHP_INT_MAX;
                        if ($la !== $lb) {
                            return $la <=> $lb;
                        }
                    }

                    return [$a['origStart'], $b['origEnd'], $a['trainingId']] <=> [$b['origStart'], $a['origEnd'], $b['trainingId']];
                });

                // Greedy top-packing: selalu cari lane mulai dari 0.
                /** @var array<int, int> $laneEnds */
                $laneEnds = [];
                /** @var array<int, int> $currLanes */
                $currLanes = [];
                foreach ($weekBars as &$bar) {
                    $lane = 0;
                    while (isset($laneEnds[$lane]) && $bar['startCol'] <= $laneEnds[$lane]) {
                        $lane++;
                    }
                    $laneEnds[$lane] = $bar['endCol'];
                    $currLanes[$bar['trainingId']] = $lane;
                    $bar['lane'] = $lane;
                }
                unset($bar);
                $prevLanes = $currLanes;

                $weeks[] = ['days' => $week, 'bars' => $weekBars];
                if ((int) $gridCur->format('n') !== $mNum && $gridCur->greaterThan($firstOfMonth->endOfMonth())) {
                    break;
                }
            }

            $monthsData[] = [
                'index' => $slideIndex,
                'year' => $mYear,
                'month' => $mNum,
                'name' => $firstOfMonth->translatedFormat('F'),
                'weeks' => $weeks,
            ];

            $monthCursor = $monthCursor->addMonth();
            $slideIndex++;
        }

        $selectedKey = $selectedDate->format('Y-m-d');
        $isOwnProfile = (int) $request->user()?->getAuthIdentifier() === (int) $employee->id;

        $locationMap = [];
        if ($isOwnProfile && $items !== []) {
            $tIds = array_values(array_unique(array_map(fn (\App\Domain\Workload\WorkloadItem $i): int => $i->trainingId, $items)));
            $records = TrainingRecord::query()
                ->with('partner:id,name')
                ->whereIn('id', $tIds)
                ->get(['id', 'partner_location', 'partner_id', 'region']);
            foreach ($records as $rec) {
                $locationMap[$rec->id] = trim((string) ($rec->partner_location ?: ($rec->partner?->name ?: ($rec->region?->label() ?? ''))));
            }
        }

        return view('workload.show', $data + [
            'range' => $range,
            'query' => ['from' => $range->start->format('Y-m-d'), 'to' => $range->end->format('Y-m-d')],
            'monthsData' => $monthsData,
            'selectedDate' => $selectedDate,
            'selectedItems' => $byDate[$selectedKey] ?? [],
            'selectedIsConflict' => isset($conflictDates[$selectedKey]),
            'today' => $today,
            'isOwnProfile' => $isOwnProfile,
            'canViewAllWorkloads' => $canViewAll,
            'locationMap' => $locationMap,
        ]);
    }

    private function canViewAllWorkloads(User $user): bool
    {
        if ($user->role->isSuperAdmin()) {
            return true;
        }

        return TeamMembership::query()
            ->where('user_id', $user->id)
            ->where('role', TeamRole::Ketua)
            ->exists();
    }

    /**
     * @param  array<int, \App\Domain\Workload\WorkloadCell>  $cells
     * @param  callable(int): bool  $predicate
     */
    private function hasCellCount(array $cells, callable $predicate): bool
    {
        foreach ($cells as $cell) {
            if ($predicate($cell->count())) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{from?: string, to?: string, granularity?: string, team?: string, q?: string, status?: string}
     */
    private function filters(Request $request): array
    {
        /** @var array{from?: string|null, to?: string|null, granularity?: string|null, team?: string|null, q?: string|null, status?: string|null} $filters */
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'granularity' => ['nullable', Rule::enum(Granularity::class)],
            'team' => ['nullable', Rule::enum(WorkTeamCode::class)],
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['conflict', 'load_1', 'load_2', 'load_3plus', 'has_task', 'empty'])],
        ], [], [
            'from' => 'tanggal awal',
            'to' => 'tanggal akhir',
            'granularity' => 'tampilan',
            'team' => 'tim kerja',
            'q' => 'nama pegawai',
            'status' => 'status beban tugas',
        ]);

        // Isian kosong (null) diabaikan sehingga nilai bawaan dipakai.
        return array_filter($filters, fn (?string $value): bool => $value !== null && $value !== '');
    }
}
