<?php

namespace Tests\Feature;

use App\Enums\ShareStatus;
use App\Models\FacebookGroup;
use App\Models\Reel;
use App\Models\ReelShare;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReelSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_records_require_the_single_admin_login(): void
    {
        foreach (['/', '/groups', '/history', '/reels/1'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post('/groups')->assertRedirect(route('login'));
        $this->post('/reels')->assertRedirect(route('login'));
        $this->patch('/reels/1/shares/1')->assertRedirect(route('login'));
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/login')->assertOk();

        $this->artisan('admin:set', ['email' => 'owner@example.com'])
            ->expectsQuestion('Password (at least 12 characters)', 'example-password')
            ->expectsQuestion('Confirm password', 'example-password')
            ->assertSuccessful();
        $other = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $other->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->from('/login')->post('/login', ['email' => 'owner@example.com', 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->get('/history')->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'OWNER@example.com', 'password' => 'example-password'])
            ->assertRedirect(route('reels.index'));
        $this->get('/')->assertOk();
        $this->assertAuthenticatedAs(User::findOrFail(User::ADMIN_ID));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/history')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_group_edits_control_default_selection(): void
    {
        $this->actingAs(User::factory()->create());
        $active = $this->addGroup('Market');
        $inactive = $this->addGroup('Evening', false);

        $dashboard = $this->get('/')
            ->assertOk()
            ->assertSee('Active groups are selected by default.');
        $this->assertMatchesRegularExpression('/value="'.$active->id.'" class="form-check-input"\s+checked>/', $dashboard->getContent());
        $this->assertMatchesRegularExpression('/value="'.$inactive->id.'" class="form-check-input"\s*>/', $dashboard->getContent());

        $this->from('/groups')->post('/groups', [
            'name' => 'Duplicate market',
            'url' => 'https://m.facebook.com/groups/market/?ref=share',
            'is_active' => '1',
        ])->assertSessionHasErrors('url');
        $this->assertDatabaseCount('facebook_groups', 2);

        $this->get(route('groups.edit', $inactive))->assertOk()->assertSee('Edit group');
        $this->put(route('groups.update', $inactive), [
            'name' => 'Evening Market',
            'url' => $inactive->url,
            'is_active' => '1',
            'notes' => 'Approval required.',
        ])->assertRedirect(route('groups.index'));
        $this->assertDatabaseHas('facebook_groups', [
            'id' => $inactive->id, 'name' => 'Evening Market', 'is_active' => true, 'notes' => 'Approval required.',
        ]);
    }

    public function test_re_submitting_a_reel_adds_only_new_groups_and_keeps_saved_status(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->addGroup('Morning');
        $second = $this->addGroup('Evening');
        $data = $this->reelData([$first->id]);

        $this->from('/')->post('/reels', array_replace($data, ['group_ids' => [$first->id, $first->id]]))
            ->assertSessionHasErrors('group_ids.1');
        $this->assertDatabaseCount('reels', 0);

        $this->post('/reels', $data)->assertRedirect();
        $reel = Reel::sole();
        $share = $reel->shares()->sole();
        $this->patch(route('shares.update', [$reel, $share]), ['status' => 'shared'])->assertStatus(303);

        $this->post('/reels', array_replace($data, [
            'group_ids' => [$second->id, $first->id],
            'url' => 'https://m.facebook.com/reel/123456/?mibextid=abc',
            'caption' => 'Replacement',
        ]))->assertRedirect(route('reels.show', $reel));
        $this->assertDatabaseCount('reels', 1);
        $this->assertDatabaseCount('reel_shares', 2);
        $this->assertSame($data['caption'], $reel->fresh()->caption);
        $this->assertSame(ShareStatus::Shared, $share->fresh()->status);
        $this->assertDatabaseHas('reel_shares', ['facebook_group_id' => $second->id, 'status' => 'to_share']);
    }

    public function test_the_database_rejects_a_duplicate_checklist_entry(): void
    {
        $this->actingAs(User::factory()->create());
        $group = $this->addGroup('Morning');
        $this->post('/reels', $this->reelData([$group->id]))->assertRedirect();
        $this->expectException(QueryException::class);
        ReelShare::sole()->replicate()->save();
    }

    public function test_share_next_advances_only_after_a_manual_status_save(): void
    {
        $this->actingAs(User::factory()->create());
        $firstGroup = $this->addGroup('Morning');
        $secondGroup = $this->addGroup('Evening');
        $this->post('/reels', $this->reelData([$firstGroup->id, $secondGroup->id]))->assertRedirect();
        $reel = Reel::sole();
        [$first, $second] = $reel->shares()->orderBy('id')->get()->all();
        $checklist = route('reels.show', $reel);

        $this->get($checklist)->assertOk()
            ->assertViewHas('nextShare', fn (ReelShare $share) => $share->is($first))
            ->assertSeeHtmlInOrder([
                'Next group: Morning',
                'href="'.$firstGroup->url.'" target="_blank" rel="noopener noreferrer"',
                'data-copy-caption data-share-next="status-'.$first->id.'"',
                'Share Next',
            ]);
        $this->get($checklist)->assertViewHas('nextShare', fn (ReelShare $share) => $share->is($first));
        $this->assertSame(ShareStatus::ToShare, $first->fresh()->status);
        $this->assertTrue($first->fresh()->status_updated_at->equalTo($first->status_updated_at));

        $this->patch(route('shares.update', [$reel, $first]), ['status' => 'pending_approval'])->assertStatus(303);
        $this->get($checklist)->assertViewHas('nextShare', fn (ReelShare $share) => $share->is($second))
            ->assertSee('Next group: Evening');

        $this->patch(route('shares.update', [$reel, $second]), ['status' => 'skipped'])->assertStatus(303);
        $this->get($checklist)->assertOk()
            ->assertSee('No groups marked To Share.')
            ->assertDontSee('Share Next');
    }

    public function test_manual_status_changes_post_links_and_phnom_penh_history(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14)->setTime(1, 0));
        $this->actingAs(User::factory()->create());
        $group = $this->addGroup('Morning');
        $this->post('/reels', $this->reelData([$group->id]))->assertRedirect();
        $reel = Reel::sole();
        $share = ReelShare::sole();
        $checklist = route('reels.show', $reel);
        $update = route('shares.update', [$reel, $share]);
        $this->assertSame(ShareStatus::ToShare, $share->status);
        $this->assertTrue($share->status_updated_at->equalTo(now()));

        $this->get($checklist)->assertOk()
            ->assertSee('Open Original Reel')->assertSee('Open Group')->assertSee('Copy Caption + Reel Link')
            ->assertSee($group->url)->assertSee($reel->caption)->assertSee('14 Dec 2026, 08:00 ICT');
        $this->assertTrue($share->fresh()->status_updated_at->equalTo($share->status_updated_at));
        $this->assertSame(ShareStatus::ToShare, $share->fresh()->status);
        $this->from($checklist)->patch($update, ['status' => 'posted'])->assertSessionHasErrors('status', null, 'share_'.$share->id);

        foreach ([ShareStatus::PendingApproval, ShareStatus::Shared, ShareStatus::Skipped, ShareStatus::ToShare] as $status) {
            $this->travel(1)->minutes();
            $this->patch($update, ['status' => $status->value])
                ->assertRedirect($checklist.'#share-'.$share->id)->assertStatus(303);
            $share->refresh();
            $this->assertSame($status, $share->status);
            $this->assertTrue($share->status_updated_at->equalTo(now()->startOfSecond()));
            $this->get('/history')->assertOk()->assertSee($reel->title)->assertSee($status->label());
        }

        $this->travel(1)->minutes();
        $postUrl = $group->url.'/posts/55/';
        $this->patch($update, ['status' => 'to_share', 'post_url' => $postUrl])->assertStatus(303);
        $this->assertSame($postUrl, $share->fresh()->post_url);
        $this->assertTrue($share->fresh()->status_updated_at->equalTo($share->status_updated_at));
        $this->patch($update, ['status' => 'to_share', 'post_url' => ''])->assertStatus(303);
        $this->assertNull($share->fresh()->post_url);

        $otherReel = array_replace($this->reelData([$group->id]), ['url' => 'https://www.facebook.com/reel/42/']);
        $this->post('/reels', $otherReel)->assertRedirect();
        $this->patch(route('shares.update', [Reel::latest('id')->firstOrFail(), $share]), ['status' => 'shared'])
            ->assertNotFound();
    }

    private function addGroup(string $name, bool $active = true): FacebookGroup
    {
        $this->post('/groups', [
            'name' => $name,
            'url' => 'https://www.facebook.com/groups/'.strtolower($name),
            'is_active' => $active ? '1' : '0',
        ])->assertRedirect(route('groups.index'));

        return FacebookGroup::where('name', $name)->sole();
    }

    private function reelData(array $groupIds): array
    {
        return [
            'title' => 'Daily gold prices',
            'url' => 'https://www.facebook.com/reel/123456/',
            'caption' => "តម្លៃមាសថ្ងៃនេះ\nសូមអរគុណ!",
            'group_ids' => $groupIds,
        ];
    }
}
