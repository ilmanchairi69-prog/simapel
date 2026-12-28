<?php

namespace App\Http\Controllers\Admin;

use App\Application\Identity\CreateUserAccount;
use App\Application\Identity\CreateUserAccountInput;
use App\Application\Identity\ResetEmployeePassword;
use App\Application\Identity\SetEmployeeActive;
use App\Application\Identity\UpdateEmployee;
use App\Application\Identity\UpdateEmployeeInput;
use App\Domain\Identity\PasswordPolicy;
use App\Domain\Identity\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();

        $employees = User::query()
            ->select('users.*')
            ->selectRaw('(SELECT COUNT(DISTINCT t_id) FROM (SELECT training_id AS t_id, user_id FROM training_assignments UNION SELECT trainings.id AS t_id, team_memberships.user_id FROM team_memberships INNER JOIN trainings ON trainings.work_team_id = team_memberships.work_team_id WHERE team_memberships.role IN (\'ketua\', \'sekretaris\')) AS ut WHERE ut.user_id = users.id) AS total_trainings_count')
            ->with('teamMemberships.team')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', $search);
                });
            })
            ->when($status === 'aktif', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn (Builder $query) => $query->where('is_active', false))
            ->when($status === 'unassigned', function (Builder $query): void {
                $query->doesntHave('teamMemberships')
                    ->whereNotExists(function ($sub): void {
                        $sub->select(DB::raw(1))
                            ->from('training_assignments')
                            ->whereColumn('training_assignments.user_id', 'users.id');
                    });
            })
            ->orderByDesc('total_trainings_count')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('employees.index', compact('employees', 'search', 'status'));
    }

    public function create(PasswordPolicy $policy): View
    {
        return view('employees.form', [
            'employee' => new User,
            'roles' => Role::options(),
            'policy' => $policy->summary(),
        ]);
    }

    public function store(EmployeeRequest $request, CreateUserAccount $createUserAccount): RedirectResponse
    {
        $createUserAccount->handle(new CreateUserAccountInput(
            nip: $request->string('nip')->toString(),
            name: $request->string('name')->toString(),
            email: $request->input('email'),
            role: Role::from($request->string('role')->toString()),
            password: $request->string('password')->toString(),
            passwordChangeRequired: true,
            pangkatGolongan: $request->input('pangkat_golongan'),
            jabatan: $request->input('jabatan'),
            canBeAdmin: $request->boolean('can_be_admin'),
        ), (int) $request->user()?->getAuthIdentifier());

        return redirect()->route('employees.index')
            ->with('success', 'Pegawai ditambahkan. Kata sandi awal wajib diganti saat login pertama.');
    }

    public function edit(User $employee, PasswordPolicy $policy): View
    {
        return view('employees.form', [
            'employee' => $employee->load('teamMemberships.team'),
            'roles' => Role::options(),
            'policy' => $policy->summary(),
        ]);
    }

    public function update(EmployeeRequest $request, User $employee, UpdateEmployee $updateEmployee): RedirectResponse
    {
        $updateEmployee->handle(new UpdateEmployeeInput(
            userId: $employee->id,
            nip: $request->string('nip')->toString(),
            name: $request->string('name')->toString(),
            email: $request->input('email'),
            pangkatGolongan: $request->input('pangkat_golongan'),
            jabatan: $request->input('jabatan'),
            role: Role::from($request->string('role')->toString()),
            canBeAdmin: $request->boolean('can_be_admin'),
        ), (int) $request->user()?->getAuthIdentifier());

        return redirect()->route('employees.edit', $employee)->with('success', 'Data pegawai diperbarui.');
    }

    public function activate(Request $request, User $employee, SetEmployeeActive $setEmployeeActive): RedirectResponse
    {
        $setEmployeeActive->handle($employee->id, true, (int) $request->user()?->getAuthIdentifier());

        return back()->with('success', 'Akun diaktifkan.');
    }

    public function deactivate(Request $request, User $employee, SetEmployeeActive $setEmployeeActive): RedirectResponse
    {
        $setEmployeeActive->handle($employee->id, false, (int) $request->user()?->getAuthIdentifier());

        return back()->with('success', 'Akun dinonaktifkan dan seluruh sesinya diakhiri.');
    }

    public function resetPassword(ResetPasswordRequest $request, User $employee, ResetEmployeePassword $resetEmployeePassword): RedirectResponse
    {
        $resetEmployeePassword->handle(
            $employee->id,
            $request->string('password')->toString(),
            (int) $request->user()?->getAuthIdentifier(),
        );

        return back()->with('success', 'Kata sandi sementara ditetapkan. Pegawai wajib menggantinya saat login.');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($employee->id === $request->user()?->getAuthIdentifier()) {
            return back()->with('delete_error', [
                'name' => $employee->name,
                'relations' => ['Akun yang sedang digunakan untuk login tidak dapat dihapus.'],
            ]);
        }

        if ($employee->is_active) {
            return back()->with('delete_error', [
                'name' => $employee->name,
                'relations' => ['Status pegawai masih Aktif. Nonaktifkan akun terlebih dahulu sebelum menghapus.'],
            ]);
        }

        $relations = [];
        $id = $employee->id;

        if (DB::table('team_memberships')->where('user_id', $id)->exists()) {
            $teams = DB::table('team_memberships')
                ->join('work_teams', 'work_teams.id', '=', 'team_memberships.work_team_id')
                ->where('team_memberships.user_id', $id)
                ->orderByDesc('work_teams.year')
                ->get(['work_teams.name', 'work_teams.year', 'team_memberships.role']);
            $teamLabels = [];
            foreach ($teams as $t) {
                $teamLabels[] = "{$t->name} ({$t->year}, {$t->role})";
            }
            $relations[] = 'Terdaftar pada ' . count($teamLabels) . ' Tim Kerja: ' . implode(', ', $teamLabels);
        }

        $trainingCount = DB::table('training_assignments')->where('user_id', $id)->orWhere('created_by', $id)->count();
        if ($trainingCount > 0) {
            $sampleTrainings = DB::table('training_assignments')
                ->join('trainings', 'trainings.id', '=', 'training_assignments.training_id')
                ->where(function ($q) use ($id): void {
                    $q->where('training_assignments.user_id', $id)
                        ->orWhere('training_assignments.created_by', $id);
                })
                ->orderByDesc('trainings.training_start')
                ->limit(5)
                ->get(['trainings.name', 'trainings.training_start', 'trainings.training_end']);
            $trainingLabels = [];
            foreach ($sampleTrainings as $tr) {
                $start = $tr->training_start ? date('d/m/Y', strtotime((string) $tr->training_start)) : null;
                $end = $tr->training_end ? date('d/m/Y', strtotime((string) $tr->training_end)) : null;
                $period = $start && $end ? "{$start} s.d. {$end}" : ($start ?: 'Tanggal belum ditetapkan');
                $trainingLabels[] = "{$tr->name} ({$period})";
            }
            $extra = $trainingCount > 5 ? ' ...dan ' . ($trainingCount - 5) . ' pelatihan lainnya' : '';
            $relations[] = "Penugasan pada {$trainingCount} Pelatihan: " . implode('; ', $trainingLabels) . $extra;
        }

        if (($docCount = DB::table('administrative_documents')->where('assignee_id', $id)->orWhere('updated_by', $id)->count()) > 0) {
            $relations[] = "Penanggung jawab / pembaru pada {$docCount} Dokumen Administrasi";
        }
        if (($createdTrainingCount = DB::table('trainings')->where('finalized_by', $id)->orWhere('created_by', $id)->orWhere('updated_by', $id)->count()) > 0) {
            $relations[] = "Pembuat / pembaru pada {$createdTrainingCount} data Pelatihan";
        }
        if (($lpCount = DB::table('learning_paths')->where('created_by', $id)->count()) > 0) {
            $relations[] = "Pembuat pada {$lpCount} Jalur Pembelajaran";
        }
        if (($sopCount = DB::table('sop_provisions')->where('created_by', $id)->orWhere('updated_by', $id)->count()) > 0) {
            $relations[] = "Pembuat / pembaru pada {$sopCount} Ketentuan SOP";
        }
        if (DB::table('settings')->where('updated_by', $id)->exists()) {
            $relations[] = 'Pembaru Pengaturan Sistem';
        }
        if (($partnerCount = DB::table('partners')->where('created_by', $id)->orWhere('updated_by', $id)->count()) > 0) {
            $relations[] = "Pembuat / pembaru pada {$partnerCount} Data Mitra";
        }
        if (($tplCount = DB::table('message_templates')->where('user_id', $id)->count()) > 0) {
            $relations[] = "Pemilik {$tplCount} Template Pesan";
        }

        if ($relations !== []) {
            return back()->with('delete_error', [
                'name' => $employee->name,
                'relations' => $relations,
            ]);
        }

        // Lepaskan relasi audit_logs (SET NULL) agar riwayat tetap tersimpan tanpa memblokir penghapusan akun.
        DB::table('audit_logs')->where('actor_user_id', $id)->update(['actor_user_id' => null]);

        $name = $employee->name;
        session()->put('undo_delete_payload', [
            'table' => 'users',
            'record' => $employee->getAttributes(),
        ]);
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('success', "Pegawai {$name} berhasil dihapus permanen.")
            ->with('can_undo_delete', true);
    }
}
