<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_create_and_manage_checklist_templates(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $otherOwner = User::factory()->create(['shop_id' => Shop::factory(), 'role' => 'owner']);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Utama']);
        $outlet = User::factory()->create(['shop_id' => $shop->id, 'role' => 'outlet', 'outlet_branch_id' => $branch->id]);

        $payload = [
            'title' => 'SOP Opening Outlet',
            'frequency' => 'DAILY',
            'target_branch_id' => $branch->id,
            'target_roles' => ['all'],
            'items' => [
                ['title' => 'Foto Area Kasir Rapi', 'instructions' => 'Pastikan meja bersih', 'require_photo' => '1'],
            ],
        ];

        $this->actingAs($outlet)->post(route('admin.checklists.templates.store'), $payload)->assertForbidden();
        $this->actingAs($owner)->post(route('admin.checklists.templates.store'), $payload)->assertRedirect();

        $template = ChecklistTemplate::where('shop_id', $shop->id)->sole();
        $this->assertSame('SOP Opening Outlet', $template->title);
        $this->assertDatabaseHas('checklist_template_items', ['checklist_template_id' => $template->id, 'title' => 'Foto Area Kasir Rapi', 'require_photo' => true]);

        $this->actingAs($otherOwner)->patch(route('admin.checklists.templates.toggle', $template))->assertNotFound();
    }

    public function test_outlet_crew_can_submit_photo_evidence_and_owner_can_view_daily_report_and_item_history(): void
    {
        config(['filesystems.media_disk' => 'public']);
        Storage::fake('public');

        $shop = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Demo']);
        $outlet = User::factory()->create(['shop_id' => $shop->id, 'role' => 'outlet', 'outlet_branch_id' => $branch->id]);
        $crew = User::factory()->create(['shop_id' => $shop->id, 'role' => 'barista', 'crew_pin_hash' => Hash::make('123456')]);

        $this->actingAs($owner)->post(route('admin.checklists.templates.store'), [
            'title' => 'Kebersihan Bar',
            'frequency' => 'DAILY',
            'target_roles' => ['barista'],
            'items' => [
                ['title' => 'Foto Mesin Espresso Bersih', 'require_photo' => '1'],
            ],
        ])->assertRedirect();

        $item = ChecklistTemplateItem::firstOrFail();

        // Outlet without active Crew session cannot submit
        $this->actingAs($outlet)
            ->postJson("/cabang/{$branch->slug}/admin/checklists/items/{$item->id}/submit", [
                'photo' => UploadedFile::fake()->image('evidence.jpg', 640, 480),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('crew');

        // Crew logs into Outlet device
        $this->post("/cabang/{$branch->slug}/admin/outlet/crew", ['crew_id' => $crew->id, 'password' => '123456'])->assertRedirect();

        // Photo is required when require_photo = true
        $this->postJson("/cabang/{$branch->slug}/admin/checklists/items/{$item->id}/submit", [
            'notes' => 'Sudah dilap',
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');

        // Valid evidence submission
        $this->postJson("/cabang/{$branch->slug}/admin/checklists/items/{$item->id}/submit", [
            'photo' => UploadedFile::fake()->image('evidence.jpg', 640, 480),
            'notes' => 'Mesin sudah bersih dan siap',
        ])->assertOk()->assertJsonPath('submission.submitter_name', $crew->name);

        $this->assertDatabaseHas('checklist_submissions', [
            'checklist_template_item_id' => $item->id,
            'branch_id' => $branch->id,
            'submitted_by_user_id' => $crew->id,
            'outlet_user_id' => $outlet->id,
            'notes' => 'Mesin sudah bersih dan siap',
        ]);

        // Owner sees completion & crew name on daily report + per-item history
        $this->actingAs($owner)->get(route('admin.checklists.index'))
            ->assertOk()
            ->assertSee('Kebersihan Bar')
            ->assertSee($crew->name)
            ->assertSee('1 / 1 Selesai');

        $this->actingAs($owner)->getJson(route('admin.checklists.items.history', $item))
            ->assertOk()
            ->assertJsonPath('item.title', 'Foto Mesin Espresso Bersih')
            ->assertJsonPath('history.0.crew_name', $crew->name)
            ->assertJsonPath('history.0.branch_name', 'Outlet Demo');
    }

    public function test_owner_can_configure_optional_photo_and_register_action_link_and_edit_template(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true, 'onboarding_status' => 'completed']);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner']);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Closing']);
        $outlet = User::factory()->create(['shop_id' => $shop->id, 'role' => 'outlet', 'outlet_branch_id' => $branch->id]);
        $crew = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier', 'crew_pin_hash' => Hash::make('123456')]);

        $this->actingAs($owner)->post(route('admin.checklists.templates.store'), [
            'title' => 'SOP Closing Outlet',
            'frequency' => 'DAILY',
            'target_roles' => ['cashier'],
            'items' => [
                ['title' => 'Sesuaikan uang masuk dan Petty Cash', 'require_photo' => '0', 'action_route' => 'register'],
            ],
        ])->assertRedirect();

        $template = ChecklistTemplate::where('shop_id', $shop->id)->sole();
        $item = $template->items()->sole();
        $this->assertFalse($item->require_photo);
        $this->assertSame('register', $item->action_route);

        // Update template dynamically
        $this->actingAs($owner)->put(route('admin.checklists.templates.update', $template), [
            'title' => 'SOP Closing Kasir',
            'frequency' => 'DAILY',
            'target_roles' => ['cashier'],
            'items' => [
                ['id' => $item->id, 'title' => 'Sesuaikan uang masuk dan Petty Cash', 'require_photo' => '0', 'action_route' => 'register_petty'],
            ],
        ])->assertRedirect();
        $this->assertSame('SOP Closing Kasir', $template->fresh()->title);
        $this->assertSame('register_petty', $item->fresh()->action_route);

        // Outlet sees action link to Hitung Uang Kas / Petty Cash and Crew can check off without photo
        $this->actingAs($outlet)->post("/cabang/{$branch->slug}/admin/outlet/crew", ['crew_id' => $crew->id, 'password' => '123456'])->assertRedirect();
        $this->get("/cabang/{$branch->slug}/admin/checklists")
            ->assertOk()
            ->assertSee('Buka Tab Petty Cash')
            ->assertSee('tab=petty');

        $this->postJson("/cabang/{$branch->slug}/admin/checklists/items/{$item->id}/submit", [
            'notes' => 'Petty cash sudah sesuai',
        ])->assertOk()->assertJsonPath('submission.submitter_name', $crew->name);
    }
}
