<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarPreferenceTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $owner;
    private User $designer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Gemini Art - Cabang Keturen',
            'code' => 'KETUREN',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '08123456789',
        ]);

        $this->owner = User::create([
            'name' => 'Kusmoro',
            'email' => 'owner@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'branch_id' => null,
            'is_active' => true,
        ]);

        $this->designer = User::create([
            'name' => 'Amanda',
            'email' => 'amanda@geminiart.test',
            'password' => bcrypt('password'),
            'role' => 'designer',
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
    }

    public function test_owner_can_save_hidden_sidebar_menus_and_empty_groups_hide_without_affecting_other_users(): void
    {
        $hiddenPayload = ['create_design', 'pos', 'workdesk', 'branches', 'users'];

        $res = $this->actingAs($this->owner)->postJson(route('preferences.sidebar.update'), [
            'hidden' => $hiddenPayload,
        ]);

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'hidden' => $hiddenPayload,
            ]);

        $this->assertSame($hiddenPayload, $this->owner->fresh()->hiddenSidebarMenus());
        $this->assertSame([], $this->designer->fresh()->hiddenSidebarMenus());

        // Owner dashboard renders ops & admin groups as hidden
        $ownerDash = $this->actingAs($this->owner->fresh())->get(route('dashboard'));
        $ownerDash->assertOk();
        $ownerDash->assertSee('data-sidebar-group="ops" class="hidden space-y-1.5"', false);
        $ownerDash->assertSee('data-sidebar-group="admin" class="hidden space-y-1.5 pt-1"', false);
        $ownerDash->assertSee('data-sidebar-group="finance" class=" space-y-1.5"', false);

        // Designer's sidebar is completely unaffected
        $designerDash = $this->actingAs($this->designer->fresh())->get(route('dashboard'));
        $designerDash->assertOk();
        $designerDash->assertSee('data-sidebar-group="ops" class=" space-y-1.5"', false);
    }

    public function test_dashboard_cannot_be_hidden_and_hidden_routes_remain_accessible(): void
    {
        $res = $this->actingAs($this->owner)->postJson(route('preferences.sidebar.update'), [
            'hidden' => ['pos', 'branches'],
        ]);

        $res->assertOk();
        $this->assertTrue($this->owner->fresh()->isSidebarMenuVisible('dashboard'));
        $this->assertFalse($this->owner->fresh()->isSidebarMenuVisible('pos'));

        // Even if dashboard is manually placed in DB, helper guarantees dashboard stays visible
        $this->owner->sidebar_preferences = ['hidden' => ['dashboard', 'pos']];
        $this->owner->save();
        $this->assertTrue($this->owner->fresh()->isSidebarMenuVisible('dashboard'));
        $this->assertNotContains('dashboard', $this->owner->fresh()->hiddenSidebarMenus());

        // Direct access to hidden menu routes still works (visibility-only preference)
        $this->actingAs($this->owner->fresh())->get(route('pos.index'))->assertOk();
        $this->actingAs($this->owner->fresh())->get(route('branches.index'))->assertOk();
    }

    public function test_invalid_menu_key_is_rejected_and_guest_cannot_update(): void
    {
        $this->post(route('preferences.sidebar.update'), ['hidden' => ['pos']])
            ->assertRedirect(route('login'));

        $this->actingAs($this->owner)->postJson(route('preferences.sidebar.update'), [
            'hidden' => ['dashboard'],
        ])->assertStatus(422);
    }
}
