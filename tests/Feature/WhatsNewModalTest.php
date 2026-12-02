<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WhatsNewModalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Cabang Keturen',
            'code' => 'KTR',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '08123456789',
        ]);

        $this->user = User::create([
            'name' => 'Staff Uji',
            'email' => 'staff.whatsnew@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'cashier',
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_unseen_version_renders_modal_with_auto_show_enabled(): void
    {
        $currentVersion = config('changelog.version');

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $latestFirstTitle = config('changelog.releases.0.items.0.title');

        $response->assertOk();
        $response->assertSee('id="whats-new-modal"', false);
        $response->assertSee('data-auto-show="1"', false);
        $response->assertSee('Apa yang Baru');
        $response->assertSee('v' . $currentVersion);
        $response->assertSee('02/12/2026');
        $response->assertSee($latestFirstTitle);
    }

    public function test_acknowledging_version_persists_to_database_and_disables_auto_show(): void
    {
        $currentVersion = config('changelog.version');

        $ackRes = $this->actingAs($this->user)
            ->postJson(route('whats-new.acknowledge'));

        $ackRes->assertOk()->assertJson([
            'success' => true,
            'version' => $currentVersion,
        ]);

        $this->assertSame($currentVersion, $this->user->fresh()->last_seen_version);

        // Next visit still has modal in DOM (for footer button), but auto-show is disabled
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('id="whats-new-modal"', false);
        $response->assertSee('data-auto-show="0"', false);
    }

    public function test_bumping_changelog_version_re_enables_auto_show_for_existing_users(): void
    {
        $this->user->update(['last_seen_version' => '1.1.0']);

        config([
            'changelog.version' => '1.2.0',
            'changelog.releases' => [
                [
                    'version' => '1.2.0',
                    'date' => '2026-12-10',
                    'items' => [
                        [
                            'title' => 'Fitur Baru v1.2.0',
                            'description' => 'Pembaruan otomatis muncul lagi saat versi naik.',
                        ],
                    ],
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-auto-show="1"', false);
        $response->assertSee('v1.2.0');
        $response->assertSee('Fitur Baru v1.2.0');
    }

    public function test_guest_cannot_acknowledge_whats_new(): void
    {
        $this->postJson(route('whats-new.acknowledge'))
            ->assertUnauthorized();
    }
}
