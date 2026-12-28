<?php

namespace App\Http\Controllers;

use App\Domain\Organization\TeamRole;
use App\Models\TeamMembership;
use App\Models\User;
use App\Models\WorkTeam;
use App\View\TeamSopStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar tim kerja dan anggotanya: terbuka (read-only) untuk semua pegawai.
 */
final class WorkTeamController extends Controller
{
    public function index(Request $request, TeamSopStatus $sopStatus): View
    {
        $currentYear = (int) now('Asia/Jakarta')->year;
        $dbYears = WorkTeam::query()->distinct()->orderByDesc('year')->pluck('year')->map(fn ($y): int => (int) $y)->all();
        $years = array_values(array_unique(array_merge([$currentYear], $dbYears)));
        rsort($years);

        $requestedYear = $request->integer('year') ?: $currentYear;
        $hasRequestedYear = in_array($requestedYear, $dbYears, true);
        $effectiveYear = $hasRequestedYear ? $requestedYear : ($dbYears[0] ?? $requestedYear);
        $isFallbackYear = ! $hasRequestedYear && $dbYears !== [];

        $teams = WorkTeam::query()
            ->where('year', $effectiveYear)
            ->with(['memberships' => fn ($query) => $query->with('user')])
            ->orderBy('code')
            ->get();

        return view('work-teams.index', [
            'teams' => $teams,
            'years' => $years,
            'year' => $effectiveYear,
            'effectiveYear' => $effectiveYear,
            'requestedYear' => $requestedYear,
            'isFallbackYear' => $isFallbackYear,
            'sopStatus' => $sopStatus->forAll(),
        ]);
    }

    public function show(Request $request, WorkTeam $team, TeamSopStatus $sopStatus): View
    {
        $memberships = $team->memberships()->with('user')->get()
            ->sortBy(fn (TeamMembership $membership): string => array_search($membership->role, TeamRole::cases(), true).($membership->user->name ?? ''))
            ->values();

        $candidates = $request->user()?->can('manage-organization')
            ? User::query()->where('is_active', true)->whereNotIn('id', $memberships->pluck('user_id'))->orderBy('name')->get(['id', 'name', 'jabatan'])
            : collect();

        return view('work-teams.show', [
            'team' => $team,
            'memberships' => $memberships,
            'candidates' => $candidates,
            'roles' => TeamRole::options(),
            'sop' => $sopStatus->for($team->code),
        ]);
    }
}
