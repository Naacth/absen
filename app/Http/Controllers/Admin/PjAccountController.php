<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PjAccountController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(): View
    {
        $pjUsers = User::query()
            ->with('division')
            ->where('role', User::ROLE_PJ)
            ->orderBy('division_id')
            ->orderBy('is_backup_pj')
            ->orderBy('name')
            ->get();

        $divisions = Division::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.pj-accounts.index', compact('pjUsers', 'divisions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'string', 'max:32', 'unique:users,nik'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'division_id' => ['required', 'exists:divisions,id'],
            'password' => ['required', 'string', 'min:6'],
            'is_backup_pj' => ['nullable', 'boolean'],
            'is_backup_active' => ['nullable', 'boolean'],
        ]);

        $pj = User::query()->create([
            'name' => $data['name'],
            'nik' => $data['nik'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'division_id' => $data['division_id'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_PJ,
            'is_backup_pj' => $request->boolean('is_backup_pj'),
            'is_backup_active' => $request->boolean('is_backup_pj') ? $request->boolean('is_backup_active') : false,
            'is_active' => true,
        ]);

        $this->auditLogger->log(
            eventType: 'pj_account_created',
            description: "Admin membuat akun PJ {$pj->name} untuk divisi #{$pj->division_id}.",
            user: $request->user(),
            divisionId: $pj->division_id,
            request: $request,
        );

        return back()->with('success', "Akun PJ {$pj->name} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isPj(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'string', 'max:32', Rule::unique('users', 'nik')->ignore($user->id)],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'division_id' => ['required', 'exists:divisions,id'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_backup_pj' => ['nullable', 'boolean'],
            'is_backup_active' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $data['name'],
            'nik' => $data['nik'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'division_id' => $data['division_id'],
            'is_backup_pj' => $request->boolean('is_backup_pj'),
            'is_backup_active' => $request->boolean('is_backup_pj') ? $request->boolean('is_backup_active') : false,
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        $this->auditLogger->log(
            eventType: 'pj_account_updated',
            description: "Admin memperbarui akun PJ {$user->name}.",
            user: $request->user(),
            divisionId: $user->division_id,
            request: $request,
        );

        return back()->with('success', "Akun PJ {$user->name} berhasil diperbarui.");
    }

    public function toggleBackup(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isPj() && $user->is_backup_pj, 404);

        $user->forceFill([
            'is_backup_active' => ! $user->is_backup_active,
        ])->save();

        $stateLabel = $user->is_backup_active ? 'DIAKTIFKAN' : 'DINONAKTIFKAN';

        $this->auditLogger->log(
            eventType: 'pj_backup_toggled',
            description: "Admin {$stateLabel} akses PJ Cadangan {$user->name}.",
            user: $request->user(),
            divisionId: $user->division_id,
            severity: 'warning',
            request: $request,
        );

        return back()->with('success', "Status PJ Cadangan {$user->name} kini {$stateLabel}.");
    }

    public function unlockLiveness(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isPj(), 404);

        $user->forceFill([
            'failed_liveness_attempts' => 0,
            'liveness_locked_until' => null,
        ])->save();

        $this->auditLogger->log(
            eventType: 'pj_liveness_unlocked',
            description: "Admin membuka kunci verifikasi wajah PJ {$user->name}.",
            user: $request->user(),
            divisionId: $user->division_id,
            severity: 'warning',
            request: $request,
        );

        return back()->with('success', "Kunci verifikasi wajah untuk {$user->name} berhasil dibuka.");
    }
}
