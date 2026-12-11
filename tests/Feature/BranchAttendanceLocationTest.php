<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchAttendanceLocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['attendance.timezone' => 'Asia/Jakarta', 'attendance.grace_minutes' => 0]);
    }

    public function test_owner_can_set_and_update_attendance_location_on_branch(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)
            ->post(route('admin.branches.store'), [
                'name' => 'Outlet Kemang',
                'address' => 'Jl. Kemang Raya No. 12',
                'latitude' => -6.2607187,
                'longitude' => 106.8134935,
                'attendance_radius_meters' => 120,
            ])
            ->assertRedirect(route('admin.branches.index'))
            ->assertSessionHasNoErrors();

        $branch = Branch::where('shop_id', $shop->id)->where('name', 'Outlet Kemang')->firstOrFail();
        $this->assertEquals(-6.2607187, $branch->latitude);
        $this->assertEquals(106.8134935, $branch->longitude);
        $this->assertSame(120, $branch->attendance_radius_meters);

        $this->actingAs($owner)
            ->put(route('admin.branches.update', $branch->id), [
                'edit_branch_id' => $branch->id,
                'name' => 'Outlet Kemang Selatan',
                'latitude' => -6.2700000,
                'longitude' => 106.8200000,
                'attendance_radius_meters' => 80,
            ])
            ->assertRedirect(route('admin.branches.index'))
            ->assertSessionHasNoErrors();

        $branch->refresh();
        $this->assertEquals(-6.2700000, $branch->latitude);
        $this->assertEquals(106.8200000, $branch->longitude);
        $this->assertSame(80, $branch->attendance_radius_meters);
    }

    public function test_partial_coordinates_are_rejected_when_saving_branch_or_location_settings(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)
            ->postJson(route('admin.branches.store'), [
                'name' => 'Outlet Incomplete',
                'latitude' => -6.2607187,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('longitude');

        $this->actingAs($owner)
            ->putJson(route('admin.attendance.location'), [
                'longitude' => 106.8200000,
                'attendance_radius_meters' => 100,
                'attendance_require_photo' => false,
                'attendance_require_gps' => true,
                'attendance_strict_location' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('latitude');
    }

    public function test_owner_can_update_specific_branch_location_from_attendance_settings_and_cannot_touch_foreign_branch(): void
    {
        $shopA = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $ownerA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner', 'is_active' => true]);
        $branchA = Branch::factory()->create(['shop_id' => $shopA->id, 'name' => 'Outlet A', 'is_active' => true]);

        $shopB = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $branchB = Branch::factory()->create(['shop_id' => $shopB->id, 'name' => 'Outlet B', 'is_active' => true]);

        $this->actingAs($ownerA)
            ->putJson(route('admin.attendance.location'), [
                'branch_id' => $branchA->id,
                'latitude' => -6.9174639,
                'longitude' => 107.6191228,
                'attendance_radius_meters' => 75,
                'attendance_require_photo' => false,
                'attendance_require_gps' => true,
                'attendance_strict_location' => true,
            ])
            ->assertOk();

        $branchA->refresh();
        $this->assertEquals(-6.9174639, $branchA->latitude);
        $this->assertEquals(107.6191228, $branchA->longitude);
        $this->assertSame(75, $branchA->attendance_radius_meters);
        $this->assertNull($shopA->fresh()->latitude);

        $this->actingAs($ownerA)
            ->putJson(route('admin.attendance.location'), [
                'branch_id' => $branchB->id,
                'latitude' => -6.9174639,
                'longitude' => 107.6191228,
                'attendance_radius_meters' => 75,
                'attendance_require_photo' => false,
                'attendance_require_gps' => true,
                'attendance_strict_location' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('branch_id');
    }

    public function test_staff_check_in_validates_against_active_branch_coordinates_and_falls_back_to_shop(): void
    {
        $shop = Shop::factory()->create([
            'branches_enabled' => true,
            'onboarding_status' => 'completed',
            'latitude' => -6.2000000,
            'longitude' => 106.8166667,
            'attendance_radius_meters' => 100,
            'attendance_strict_location' => true,
        ]);

        $branchWithLocation = Branch::factory()->create([
            'shop_id' => $shop->id,
            'name' => 'Outlet Bandung',
            'slug' => 'outlet-bandung',
            'latitude' => -6.9174639,
            'longitude' => 107.6191228,
            'attendance_radius_meters' => 100,
            'is_active' => true,
        ]);

        $branchFallback = Branch::factory()->create([
            'shop_id' => $shop->id,
            'name' => 'Outlet Pusat',
            'slug' => 'outlet-pusat',
            'latitude' => null,
            'longitude' => null,
            'is_active' => true,
        ]);

        $staff = User::factory()->create(['shop_id' => $shop->id, 'role' => 'crew', 'is_active' => true]);
        $branchWithLocation->memberships()->create(['user_id' => $staff->id, 'role' => 'crew']);
        $branchFallback->memberships()->create(['user_id' => $staff->id, 'role' => 'crew']);

        $this->travelTo(Carbon::parse('2026-10-20 08:00:00', 'Asia/Jakarta'));

        // Checking in at Outlet Bandung while located at Shop Jakarta coordinates must be rejected
        $this->actingAs($staff)
            ->postJson(route('branch.admin.attendance.store', ['operatingBranch' => $branchWithLocation->slug]), [
                'type' => 'check_in',
                'latitude' => -6.2000000,
                'longitude' => 106.8166667,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gps');

        // Checking in at Outlet Bandung within Outlet Bandung radius succeeds
        $this->actingAs($staff)
            ->postJson(route('branch.admin.attendance.store', ['operatingBranch' => $branchWithLocation->slug]), [
                'type' => 'check_in',
                'latitude' => -6.9174800,
                'longitude' => 107.6191300,
            ])
            ->assertOk();

        $attendance = Attendance::firstOrFail();
        $this->assertSame($branchWithLocation->id, (int) $attendance->branch_id);
        $this->assertTrue($attendance->check_in_in_radius);
        $this->assertLessThan(20, $attendance->check_in_distance_meters);

        // Next day: staff checks in at Outlet Pusat (no own coordinates) -> falls back to Shop Jakarta coordinates
        $this->travel(1)->day();
        $this->actingAs($staff)
            ->postJson(route('branch.admin.attendance.store', ['operatingBranch' => $branchFallback->slug]), [
                'type' => 'check_in',
                'latitude' => -6.2000100,
                'longitude' => 106.8166700,
            ])
            ->assertOk();

        $fallbackAttendance = Attendance::orderByDesc('id')->firstOrFail();
        $this->assertSame($branchFallback->id, (int) $fallbackAttendance->branch_id);
        $this->assertTrue($fallbackAttendance->check_in_in_radius);
        $this->assertLessThan(20, $fallbackAttendance->check_in_distance_meters);
    }
}
