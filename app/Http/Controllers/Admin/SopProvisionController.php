<?php

namespace App\Http\Controllers\Admin;

use App\Application\Sop\ActivateSopProvision;
use App\Application\Sop\CopySopProvisionFromPreviousYear;
use App\Application\Sop\CreateSopProvisionDraft;
use App\Application\Sop\DeleteSopProvisionDraft;
use App\Application\Sop\UpdateSopProvisionDraft;
use App\Domain\Organization\WorkTeamCode;
use App\Domain\Sop\SopProvisionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SopProvisionRequest;
use App\Models\SopProvisionRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class SopProvisionController extends Controller
{
    public function create(Request $request): View
    {
        $data = $request->validate([
            'team' => ['required', Rule::enum(WorkTeamCode::class)],
            'year' => ['required', 'integer', 'between:2020,2100'],
        ]);

        return view('settings.sop-provision-form', [
            'provision' => null,
            'team' => WorkTeamCode::from($data['team']),
            'year' => (int) $data['year'],
        ]);
    }

    public function store(SopProvisionRequest $request, CreateSopProvisionDraft $createDraft): RedirectResponse
    {
        $year = $request->integer('fiscal_year');
        $createDraft->handle(
            WorkTeamCode::from($request->string('team')->toString()),
            $year,
            $request->toInput(),
            (int) $request->user()?->getAuthIdentifier(),
        );

        return redirect()->route('settings.index', ['year' => $year])->with('success', 'Draf ketentuan SOP dibuat.');
    }

    public function edit(SopProvisionRecord $provision): View|RedirectResponse
    {
        if ($provision->status !== SopProvisionStatus::Draf) {
            return redirect()->route('settings.index', ['year' => $provision->fiscal_year])
                ->withErrors(['general' => 'Hanya ketentuan berstatus Draf yang dapat diubah. Buat versi baru untuk revisi.']);
        }

        return view('settings.sop-provision-form', [
            'provision' => $provision,
            'team' => $provision->team_code,
            'year' => $provision->fiscal_year,
        ]);
    }

    public function update(SopProvisionRequest $request, SopProvisionRecord $provision, UpdateSopProvisionDraft $updateDraft): RedirectResponse
    {
        $updateDraft->handle($provision->id, $request->toInput(), (int) $request->user()?->getAuthIdentifier());

        return redirect()->route('settings.index', ['year' => $provision->fiscal_year])->with('success', 'Draf ketentuan SOP diperbarui.');
    }

    public function updateMetadata(Request $request, SopProvisionRecord $provision): RedirectResponse
    {
        $validated = $request->validate([
            'sop_number' => ['nullable', 'string', 'max:120'],
            'sop_effective_date' => ['nullable', 'date'],
            'sop_url' => ['nullable', 'url', 'max:2048'],
            'effective_from' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $provision->update([
            'sop_number' => $validated['sop_number'] ?? null,
            'sop_effective_date' => $validated['sop_effective_date'] ?? null,
            'sop_url' => $validated['sop_url'] ?? null,
            'effective_from' => $validated['effective_from'],
            'note' => $validated['note'] ?? null,
        ]);

        return redirect()->route('settings.index', ['year' => $provision->fiscal_year])
            ->with('success', 'Metadata ketentuan SOP berhasil diperbarui tanpa mengubah relasi pelatihan.');
    }

    public function destroy(Request $request, SopProvisionRecord $provision): RedirectResponse
    {
        $totalTrainings = DB::table('trainings')
            ->where('sop_provision_id', $provision->id)
            ->count();

        if ($totalTrainings > 0) {
            $sampleTrainings = DB::table('trainings')
                ->where('sop_provision_id', $provision->id)
                ->orderBy('training_start')
                ->orderBy('id')
                ->limit(5)
                ->get(['name', 'training_start', 'training_end']);

            $trainingItems = [];
            foreach ($sampleTrainings as $training) {
                $start = $training->training_start ? date('d-m-Y', strtotime($training->training_start)) : null;
                $end = $training->training_end ? date('d-m-Y', strtotime($training->training_end)) : null;
                $period = $start && $end ? "{$start} s.d. {$end}" : ($start ?: 'Tanggal belum ditetapkan');
                $trainingItems[] = "{$training->name} ({$period})";
            }

            $sopLabel = $provision->sop_number
                ? "Ketentuan SOP nomor {$provision->sop_number} (Tim Kerja {$provision->team_code->value} Tahun {$provision->fiscal_year})"
                : "Ketentuan SOP Tim Kerja {$provision->team_code->value} Tahun {$provision->fiscal_year}";

            return redirect()->route('settings.index', ['year' => $provision->fiscal_year])
                ->with('sop_delete_error', [
                    'sop_label' => $sopLabel,
                    'total' => $totalTrainings,
                    'trainings' => $trainingItems,
                    'remaining' => max(0, $totalTrainings - 5),
                ]);
        }

        $fiscalYear = $provision->fiscal_year;
        session()->put('undo_delete_payload', [
            'table' => 'sop_provisions',
            'record' => $provision->getAttributes(),
        ]);
        $provision->delete();

        return redirect()->route('settings.index', ['year' => $fiscalYear])
            ->with('success', 'Ketentuan SOP berhasil dihapus permanen.')
            ->with('can_undo_delete', true);
    }

    public function activate(Request $request, SopProvisionRecord $provision, ActivateSopProvision $activate): RedirectResponse
    {
        $activate->handle($provision->id, (int) $request->user()?->getAuthIdentifier());

        return redirect()->route('settings.index', ['year' => $provision->fiscal_year])
            ->with('success', sprintf('Ketentuan %s %d versi %d diberlakukan.', $provision->team_code->value, $provision->fiscal_year, $provision->version));
    }

    public function copy(Request $request, CopySopProvisionFromPreviousYear $copy): RedirectResponse
    {
        $data = $request->validate([
            'team' => ['required', Rule::enum(WorkTeamCode::class)],
            'year' => ['required', 'integer', 'between:2021,2100'],
        ]);

        $copy->handle(WorkTeamCode::from($data['team']), (int) $data['year'], (int) $request->user()?->getAuthIdentifier());

        return redirect()->route('settings.index', ['year' => $data['year']])
            ->with('success', sprintf('Draf %s %d disalin dari tahun %d. Periksa sebelum diberlakukan.', $data['team'], $data['year'], $data['year'] - 1));
    }
}
