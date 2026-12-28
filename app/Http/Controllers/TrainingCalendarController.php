<?php

namespace App\Http\Controllers;

use App\Domain\Organization\WorkTeamCode;
use App\Models\TrainingRecord;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class TrainingCalendarController extends Controller
{
    /** @var array<int, string> */
    private const MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /** @var array<int, string> */
    private const MONTHS_FULL = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2035'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'tab' => ['nullable', 'string', 'in:calendar,matrix,list'],
            'team' => ['nullable', 'string', 'in:'.implode(',', array_column(WorkTeamCode::cases(), 'value'))],
        ]);

        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();

        $availableYears = TrainingRecord::query()
            ->whereNotNull('training_start')
            ->pluck('training_start')
            ->map(fn ($date): int => (int) $date->format('Y'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $currentYear = (int) $today->format('Y');
        foreach ([$currentYear, $currentYear + 1] as $requiredYear) {
            if ($requiredYear <= 2035 && ! in_array($requiredYear, $availableYears, true)) {
                $availableYears[] = $requiredYear;
            }
        }
        rsort($availableYears);

        $year = isset($validated['year']) ? (int) $validated['year'] : $currentYear;
        $month = isset($validated['month']) ? (int) $validated['month'] : (int) $today->format('n');
        $tab = $validated['tab'] ?? 'calendar';
        $teamFilter = $validated['team'] ?? null;

        $selectedDate = isset($validated['date'])
            ? CarbonImmutable::createFromFormat('Y-m-d', $validated['date'], 'Asia/Jakarta')->startOfDay()
            : ($year === $currentYear && $month === (int) $today->format('n')
                ? $today
                : CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta'));

        $query = TrainingRecord::query()
            ->with(['team', 'partner'])
            ->where(function ($q) use ($year): void {
                $q->whereYear('training_start', $year)
                    ->orWhere(function ($sub) use ($year): void {
                        $sub->whereNull('training_start')
                            ->whereYear('registration_start', $year);
                    });
            });

        if ($teamFilter !== null && $teamFilter !== '') {
            $query->whereHas('team', fn ($t) => $t->where('code', $teamFilter));
        }

        $trainings = $query
            ->orderByRaw('COALESCE(training_start, registration_start, created_at) ASC')
            ->orderBy('id')
            ->get();

        // KPI ringkasan (seperti Agenda Desa Pilangsari)
        $kpiTotal = $trainings->count();
        $kpiUpcoming = $trainings->filter(function (TrainingRecord $r) use ($today): bool {
            $d = $r->training_start ?? $r->registration_start;

            return $d !== null && $d->greaterThanOrEqualTo($today);
        })->count();
        $kpiThisMonth = $trainings->filter(function (TrainingRecord $r) use ($year, $month): bool {
            $d = $r->training_start ?? $r->registration_start;

            return $d !== null && (int) $d->format('Y') === $year && (int) $d->format('n') === $month;
        })->count();

        // Peta tanggal -> daftar pelatihan untuk kalender bulanan (Min-Sab)
        /** @var array<string, list<TrainingRecord>> $byDate */
        $byDate = [];
        /** @var array<string, array<int, list<TrainingRecord>>> $matrix */
        $matrix = [];
        $locationSet = [];

        foreach ($trainings as $training) {
            $location = trim((string) ($training->partner_location ?: ($training->partner?->name ?: 'Belum ditentukan')));
            $start = $training->training_start ?? $training->registration_start;
            $locationSet[$location] = true;

            if ($start !== null) {
                $m = (int) $start->format('n');
                if ($m >= 1 && $m <= 12) {
                    $matrix[$location][$m][] = $training;
                }

                // Tampilkan penanda hanya di tanggal mulai agar kalender tidak penuh titik berulang.
                $startKey = CarbonImmutable::parse($start)->format('Y-m-d');
                $byDate[$startKey][] = $training;
            }
        }

        $locations = array_keys($locationSet);
        sort($locations, SORT_NATURAL | SORT_FLAG_CASE);

        // Bangun 12 bulan untuk CSS Scroll Snap carousel (geser kanan/kiri tanpa reload)
        $buildWeeks = static function (int $y, int $m) use ($byDate, $today, $selectedDate): array {
            $first = CarbonImmutable::create($y, $m, 1, 0, 0, 0, 'Asia/Jakarta');
            $cur = $first->subDays($first->dayOfWeek); // Minggu
            $result = [];
            for ($w = 0; $w < 6; $w++) {
                $week = [];
                for ($d = 0; $d < 7; $d++) {
                    $key = $cur->format('Y-m-d');
                    $week[] = [
                        'date' => $cur,
                        'key' => $key,
                        'day' => $cur->day,
                        'inMonth' => (int) $cur->format('n') === $m,
                        'isToday' => $key === $today->format('Y-m-d'),
                        'isSelected' => $key === $selectedDate->format('Y-m-d'),
                        'items' => $byDate[$key] ?? [],
                    ];
                    $cur = $cur->addDay();
                }
                $result[] = $week;
                if ($cur->month !== $m && $cur->greaterThan($first->endOfMonth())) {
                    break;
                }
            }

            return $result;
        };

        $monthsData = [];
        for ($mNum = 1; $mNum <= 12; $mNum++) {
            $monthsData[] = [
                'month' => $mNum,
                'name' => self::MONTHS_FULL[$mNum],
                'weeks' => $buildWeeks($year, $mNum),
            ];
        }

        $weeks = $monthsData[$month - 1]['weeks'] ?? $buildWeeks($year, $month);
        $firstOfMonth = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');

        $prevMonthDate = $firstOfMonth->subMonth();
        $nextMonthDate = $firstOfMonth->addMonth();

        return view('calendar.index', [
            'year' => $year,
            'month' => $month,
            'monthName' => self::MONTHS_FULL[$month] ?? '',
            'years' => $availableYears,
            'tab' => $tab,
            'teamFilter' => $teamFilter,
            'teamCodes' => WorkTeamCode::cases(),
            'months' => self::MONTHS,
            'monthsData' => $monthsData,
            'locations' => $locations,
            'matrix' => $matrix,
            'trainings' => $trainings,
            'kpiTotal' => $kpiTotal,
            'kpiUpcoming' => $kpiUpcoming,
            'kpiThisMonth' => $kpiThisMonth,
            'weeks' => $weeks,
            'today' => $today,
            'selectedDate' => $selectedDate,
            'selectedItems' => $byDate[$selectedDate->format('Y-m-d')] ?? [],
            'prevMonth' => ['year' => (int) $prevMonthDate->format('Y'), 'month' => (int) $prevMonthDate->format('n')],
            'nextMonth' => ['year' => (int) $nextMonthDate->format('Y'), 'month' => (int) $nextMonthDate->format('n')],
            'canCreate' => Gate::allows('create-training'),
        ]);
    }
}
