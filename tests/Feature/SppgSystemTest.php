<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\GeofenceSetting;
use App\Models\Member;
use App\Models\PayrollPeriod;
use App\Models\PjVerificationSession;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\SppgSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SppgSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(SppgSeeder::class);
    }

    private function createFakeJpegBase64(int $width = 1600, int $height = 1200): string
    {
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 45, 90, 120);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        ob_start();
        imagejpeg($img, null, 85);
        $binary = ob_get_clean();
        imagedestroy($img);

        return 'data:image/jpeg;base64,'.base64_encode($binary);
    }

    public function test_seeder_creates_divisions_shifts_geofence_admin_pjs_and_members(): void
    {
        $this->assertDatabaseCount('divisions', 5);
        $this->assertDatabaseCount('shifts', 3);
        $this->assertDatabaseCount('members', 20);
        $this->assertDatabaseHas('users', ['email' => 'admin@sppg-curug.id', 'role' => 'admin']);
        $this->assertDatabaseHas('geofence_settings', ['location_name' => 'SPPG Curug Cukanggalih 2']);
    }

    public function test_geofence_violation_blocks_pj_session_and_logs_audit_and_whatsapp(): void
    {
        $pj = User::query()->where('email', 'pj.cook@sppg-curug.id')->firstOrFail();
        $shift = Shift::query()->firstOrFail();

        // ~5km away from SPPG Curug Cukanggalih 2
        $response = $this->actingAs($pj)->postJson(route('pj.verify-session'), [
            'shift_id' => $shift->id,
            'latitude' => -6.2200000,
            'longitude' => 106.5615000,
            'gps_accuracy_meters' => 15,
            'liveness_score' => 0.94,
            'selfie_image' => $this->createFakeJpegBase64(640, 480),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('stage', 'geofence');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pj->id,
            'event_type' => 'geofence_violation',
        ]);
        $this->assertDatabaseHas('whatsapp_logs', [
            'event_type' => 'geofence_violation',
        ]);
    }

    public function test_three_consecutive_liveness_failures_lock_pj_and_send_whatsapp_alert(): void
    {
        $pj = User::query()->where('email', 'pj.cook@sppg-curug.id')->firstOrFail();
        $shift = Shift::query()->firstOrFail();
        $geo = GeofenceSetting::current();

        for ($i = 1; $i <= 2; $i++) {
            $res = $this->actingAs($pj)->postJson(route('pj.verify-session'), [
                'shift_id' => $shift->id,
                'latitude' => $geo->latitude,
                'longitude' => $geo->longitude,
                'gps_accuracy_meters' => 10,
                'liveness_score' => 0.60,
                'selfie_image' => $this->createFakeJpegBase64(640, 480),
            ]);
            $res->assertStatus(422)->assertJsonPath('locked', false);
        }

        // 3rd failure triggers lock (HTTP 423)
        $res3 = $this->actingAs($pj)->postJson(route('pj.verify-session'), [
            'shift_id' => $shift->id,
            'latitude' => $geo->latitude,
            'longitude' => $geo->longitude,
            'gps_accuracy_meters' => 10,
            'liveness_score' => 0.55,
            'selfie_image' => $this->createFakeJpegBase64(640, 480),
        ]);

        $res3->assertStatus(423)->assertJsonPath('locked', true);
        $this->assertTrue($pj->fresh()->isLivenessLocked());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $pj->id, 'event_type' => 'liveness_locked']);
        $this->assertDatabaseHas('whatsapp_logs', ['event_type' => 'liveness_locked']);
    }

    public function test_pj_can_verify_record_watermarked_attendance_and_checkout(): void
    {
        $pj = User::query()->where('email', 'pj.cook@sppg-curug.id')->firstOrFail();
        $shift = Shift::query()->firstOrFail();
        $geo = GeofenceSetting::current();
        $member = Member::query()->where('division_id', $pj->division_id)->firstOrFail();

        $verifyRes = $this->actingAs($pj)->postJson(route('pj.verify-session'), [
            'shift_id' => $shift->id,
            'latitude' => $geo->latitude,
            'longitude' => $geo->longitude,
            'gps_accuracy_meters' => 12,
            'liveness_score' => 0.92,
            'selfie_image' => $this->createFakeJpegBase64(640, 480),
        ]);
        $verifyRes->assertOk()->assertJsonPath('ok', true);

        // Recording Hadir without photo must fail
        $noPhotoRes = $this->actingAs($pj)->postJson(route('pj.attendances.store'), [
            'member_id' => $member->id,
            'shift_id' => $shift->id,
            'status' => 'hadir',
        ]);
        $noPhotoRes->assertStatus(422);

        // Recording Hadir with oversized 1600x1200 photo -> resized <=1280px & watermarked
        $okRes = $this->actingAs($pj)->postJson(route('pj.attendances.store'), [
            'member_id' => $member->id,
            'shift_id' => $shift->id,
            'status' => 'hadir',
            'latitude' => $geo->latitude,
            'longitude' => $geo->longitude,
            'gps_accuracy_meters' => 12,
            'photo_base64' => $this->createFakeJpegBase64(1600, 1200),
        ]);

        $okRes->assertOk()->assertJsonPath('ok', true);

        /** @var Attendance $attendance */
        $attendance = Attendance::query()->where('member_id', $member->id)->firstOrFail();
        $this->assertNotNull($attendance->photo_watermark_path);
        Storage::disk('local')->assertExists($attendance->photo_watermark_path);

        // Verify resized width <= 1280px
        $storedBytes = Storage::disk('local')->get($attendance->photo_watermark_path);
        $gd = imagecreatefromstring($storedBytes);
        $this->assertNotFalse($gd);
        $this->assertLessThanOrEqual(1280, imagesx($gd));
        imagedestroy($gd);

        // Authorized photo endpoint works for own PJ
        $this->actingAs($pj)
            ->get(route('attendance.photo', ['attendance' => $attendance->id, 'type' => 'checkin']))
            ->assertOk();

        // Check-Out with watermark photo
        $checkoutRes = $this->actingAs($pj)->postJson(route('pj.attendances.checkout', $attendance), [
            'latitude' => $geo->latitude,
            'longitude' => $geo->longitude,
            'gps_accuracy_meters' => 12,
            'photo_base64' => $this->createFakeJpegBase64(1024, 768),
        ]);
        $checkoutRes->assertOk()->assertJsonPath('ok', true);
        $this->assertNotNull($attendance->fresh()->checkout_photo_watermark_path);
        $this->assertNotNull($attendance->fresh()->check_out_at);
    }

    public function test_pj_cannot_access_or_record_members_from_another_division(): void
    {
        $pjCook = User::query()->where('email', 'pj.cook@sppg-curug.id')->firstOrFail();
        $pjPrep = User::query()->where('email', 'pj.prep@sppg-curug.id')->firstOrFail();
        $prepMember = Member::query()->where('division_id', $pjPrep->division_id)->firstOrFail();
        $shift = Shift::query()->firstOrFail();
        $geo = GeofenceSetting::current();

        // Open valid session for Cook PJ
        PjVerificationSession::query()->create([
            'pj_user_id' => $pjCook->id,
            'division_id' => $pjCook->division_id,
            'shift_id' => $shift->id,
            'session_date' => now()->toDateString(),
            'liveness_score' => 0.91,
            'latitude' => $geo->latitude,
            'longitude' => $geo->longitude,
            'distance_meters' => 5,
            'status' => 'valid',
            'verified_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        // Attempt to record attendance for Prep member using Cook PJ account
        $this->actingAs($pjCook)->postJson(route('pj.attendances.store'), [
            'member_id' => $prepMember->id,
            'shift_id' => $shift->id,
            'status' => 'izin',
            'notes' => 'Tampering attempt',
        ])->assertStatus(403);
    }

    public function test_backup_pj_is_blocked_until_activated_by_admin(): void
    {
        $backupPj = User::query()->where('email', 'pj.prep.cadangan@sppg-curug.id')->firstOrFail();
        $admin = User::query()->where('email', 'admin@sppg-curug.id')->firstOrFail();

        $this->post(route('login.attempt'), [
            'email' => $backupPj->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->post(route('admin.pj-accounts.toggle-backup', $backupPj))
            ->assertRedirect();

        $this->assertTrue($backupPj->fresh()->is_backup_active);

        $this->post(route('logout'));

        $this->post(route('login.attempt'), [
            'email' => $backupPj->email,
            'password' => 'password',
        ])->assertRedirect(route('pj.dashboard'));
    }

    public function test_all_admin_and_pj_pages_render_and_rbac_enforced(): void
    {
        $admin = User::query()->where('email', 'admin@sppg-curug.id')->firstOrFail();
        $pj = User::query()->where('email', 'pj.cook@sppg-curug.id')->firstOrFail();

        $this->actingAs($pj)->get(route('pj.dashboard'))->assertOk();
        $this->actingAs($pj)->get(route('pj.history'))->assertOk();
        $this->actingAs($pj)->get(route('admin.dashboard'))->assertForbidden();

        $adminRoutes = [
            'admin.dashboard',
            'admin.divisions.index',
            'admin.members.index',
            'admin.pj-accounts.index',
            'admin.shifts.index',
            'admin.geofence.edit',
            'admin.attendances.index',
            'admin.payroll.index',
            'admin.audit-logs.index',
        ];

        foreach ($adminRoutes as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }
    }

    public function test_payroll_preserves_historical_division_rate_and_exports_excel_and_pdf(): void
    {
        $admin = User::query()->where('email', 'admin@sppg-curug.id')->firstOrFail();
        $prep = Division::query()->where('code', 'PREP')->firstOrFail(); // 110,000 + bonus 50,000
        $cook = Division::query()->where('code', 'COOK')->firstOrFail(); // 125,000 + bonus 60,000
        $shift = Shift::query()->firstOrFail();

        $member = Member::query()->where('division_id', $prep->id)->firstOrFail();

        // Day 1: Member works in PREP
        Attendance::query()->create([
            'member_id' => $member->id,
            'division_id' => $prep->id,
            'shift_id' => $shift->id,
            'recorded_by_pj_id' => $admin->id,
            'attendance_date' => now()->subDays(2)->toDateString(),
            'status' => 'hadir',
            'is_validated' => true,
        ]);

        // Transfer member to COOK mid-period
        $member->update(['division_id' => $cook->id]);

        // Day 2: Member works in COOK
        Attendance::query()->create([
            'member_id' => $member->id,
            'division_id' => $cook->id,
            'shift_id' => $shift->id,
            'recorded_by_pj_id' => $admin->id,
            'attendance_date' => now()->subDay()->toDateString(),
            'status' => 'hadir',
            'is_validated' => true,
        ]);

        $startDate = now()->subDays(3)->toDateString();
        $endDate = now()->toDateString();

        $this->actingAs($admin)->post(route('admin.payroll.periods.store'), [
            'title' => 'Payroll Uji Coba',
            'start_date' => $startDate,
            'end_date' => $endDate,
        ])->assertRedirect();

        /** @var PayrollPeriod $period */
        $period = PayrollPeriod::query()->latest('id')->firstOrFail();
        $this->assertEquals(2, $period->total_members);
        // PREP: 110,000 + 50,000 = 160,000; COOK: 125,000 + 60,000 = 185,000 => Total 345,000
        $this->assertEquals(345000.0, (float) $period->total_amount);

        // Approve payroll
        $this->actingAs($admin)
            ->post(route('admin.payroll.periods.approve', $period))
            ->assertRedirect();
        $this->assertEquals('approved', $period->fresh()->status);

        // Export Excel & PDF
        $this->actingAs($admin)
            ->get(route('admin.payroll.export-excel', ['start_date' => $startDate, 'end_date' => $endDate]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.payroll.export-pdf', ['start_date' => $startDate, 'end_date' => $endDate]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_override_and_auto_alpha_command(): void
    {
        $admin = User::query()->where('email', 'admin@sppg-curug.id')->firstOrFail();
        $shift = Shift::query()->firstOrFail();
        $member = Member::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.attendances.override'), [
            'member_id' => $member->id,
            'shift_id' => $shift->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'izin',
            'notes' => 'PJ berhalangan, disetujui koordinator',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'member_id' => $member->id,
            'is_admin_override' => true,
            'status' => 'izin',
        ]);

        // Run auto-alpha for yesterday (all shifts ended)
        $yesterday = now()->subDay()->toDateString();
        $this->artisan('sppg:mark-auto-alpha', ['--date' => $yesterday])->assertSuccessful();

        $this->assertGreaterThan(0, Attendance::query()->whereDate('attendance_date', $yesterday)->where('status', 'alpha')->count());
    }
}
