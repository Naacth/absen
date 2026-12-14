<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Member;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $divisionId = $request->query('division_id');
        $status = $request->query('status');
        $search = $request->query('q');

        $query = Member::query()->with('division')->orderBy('full_name');

        if ($divisionId) {
            $query->where('division_id', $divisionId);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        $members = $query->paginate(20)->withQueryString();
        $divisions = Division::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.members.index', compact('members', 'divisions', 'divisionId', 'status', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'division_id' => ['required', 'exists:divisions,id'],
            'nik' => ['required', 'string', 'max:32', 'unique:members,nik'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'custom_rate' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in([Member::STATUS_ACTIVE, Member::STATUS_INACTIVE])],
            'joined_at' => ['nullable', 'date'],
        ]);

        $member = Member::query()->create($data);

        $this->auditLogger->log(
            eventType: 'member_created',
            description: "Admin menambahkan relawan {$member->full_name} (NIK: {$member->nik}).",
            user: $request->user(),
            divisionId: $member->division_id,
            request: $request,
        );

        return back()->with('success', "Relawan {$member->full_name} berhasil ditambahkan.");
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $oldDivisionId = $member->division_id;

        $data = $request->validate([
            'division_id' => ['required', 'exists:divisions,id'],
            'nik' => ['required', 'string', 'max:32', Rule::unique('members', 'nik')->ignore($member->id)],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'custom_rate' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in([Member::STATUS_ACTIVE, Member::STATUS_INACTIVE])],
            'joined_at' => ['nullable', 'date'],
        ]);

        $member->update($data);

        $eventDesc = (int) $oldDivisionId !== (int) $member->division_id
            ? "Admin memindahkan relawan {$member->full_name} dari divisi #{$oldDivisionId} ke divisi #{$member->division_id} (histori absensi lama tetap terjaga)."
            : "Admin memperbarui data relawan {$member->full_name}.";

        $this->auditLogger->log(
            eventType: (int) $oldDivisionId !== (int) $member->division_id ? 'member_division_transferred' : 'member_updated',
            description: $eventDesc,
            user: $request->user(),
            divisionId: $member->division_id,
            request: $request,
        );

        return back()->with('success', "Data relawan {$member->full_name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $member->delete();

        $this->auditLogger->log(
            eventType: 'member_deleted',
            description: "Admin mengarsipkan relawan {$member->full_name}.",
            user: $request->user(),
            divisionId: $member->division_id,
            severity: 'warning',
            request: $request,
        );

        return back()->with('success', "Relawan {$member->full_name} berhasil diarsipkan.");
    }
}
