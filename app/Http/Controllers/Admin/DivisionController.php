<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(): View
    {
        $divisions = Division::query()
            ->withCount(['activeMembers', 'pjUsers'])
            ->orderBy('name')
            ->get();

        return view('admin.divisions.index', compact('divisions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:divisions,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'full_attendance_bonus' => ['required', 'numeric', 'min:0'],
            'late_penalty_amount' => ['required', 'numeric', 'min:0'],
            'late_penalty_type' => ['required', Rule::in(['flat', 'per_minute'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $division = Division::query()->create([
            ...$data,
            'code' => strtoupper($data['code']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogger->log(
            eventType: 'division_created',
            description: "Admin membuat divisi {$division->name} ({$division->code}).",
            user: $request->user(),
            divisionId: $division->id,
            request: $request,
        );

        return back()->with('success', "Divisi {$division->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', Rule::unique('divisions', 'code')->ignore($division->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'full_attendance_bonus' => ['required', 'numeric', 'min:0'],
            'late_penalty_amount' => ['required', 'numeric', 'min:0'],
            'late_penalty_type' => ['required', Rule::in(['flat', 'per_minute'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $division->update([
            ...$data,
            'code' => strtoupper($data['code']),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->auditLogger->log(
            eventType: 'division_updated',
            description: "Admin memperbarui divisi {$division->name} ({$division->code}).",
            user: $request->user(),
            divisionId: $division->id,
            request: $request,
        );

        return back()->with('success', "Divisi {$division->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Division $division): RedirectResponse
    {
        if ($division->activeMembers()->exists()) {
            return back()->with('error', 'Divisi masih memiliki anggota aktif. Pindahkan anggota terlebih dahulu.');
        }

        $division->delete();

        $this->auditLogger->log(
            eventType: 'division_deleted',
            description: "Admin mengarsipkan divisi {$division->name}.",
            user: $request->user(),
            divisionId: $division->id,
            severity: 'warning',
            request: $request,
        );

        return back()->with('success', "Divisi {$division->name} berhasil diarsipkan.");
    }
}
