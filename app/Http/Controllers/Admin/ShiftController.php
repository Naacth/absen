<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $shifts = Shift::query()->orderBy('start_time')->get();

        return view('admin.shifts.index', compact('shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:shifts,code'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'attendance_deadline_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Shift::query()->create([
            ...$data,
            'code' => strtoupper($data['code']),
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Shift baru berhasil ditambahkan.');
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', Rule::unique('shifts', 'code')->ignore($shift->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'attendance_deadline_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $shift->update([
            ...$data,
            'code' => strtoupper($data['code']),
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Shift {$shift->name} berhasil diperbarui.");
    }
}
