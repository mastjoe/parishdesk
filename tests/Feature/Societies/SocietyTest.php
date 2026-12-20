<?php

use App\Enums\Permission;
use App\Enums\SocietyCategory;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyLeadershipTerm;
use App\Models\SocietyMembership;
use App\Models\SocietyPosition;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');
});

function societyManager(): User
{
    return User::factory()->withPermissions(Permission::SocietiesView, Permission::SocietiesCreate, Permission::SocietiesUpdate, Permission::SocietiesDelete)->create();
}

/**
 * Make the member the holder of an office in the society, from the given day.
 */
function appointLeader(Society $society, Member $member, string $title = 'President', string $since = '2025-01-01'): SocietyLeadershipTerm
{
    SocietyMembership::factory()->create(['society_id' => $society->id, 'member_id' => $member->id]);

    return SocietyLeadershipTerm::factory()->create([
        'society_position_id' => SocietyPosition::factory()->create(['society_id' => $society->id, 'title' => $title])->id,
        'member_id' => $member->id,
        'started_on' => $since,
    ]);
}

// Societies

test('a new society starts with the usual offices', function () {
    $this->actingAs(societyManager())
        ->post(route('admin.societies.store'), ['name' => 'Catholic  Women Organisation', 'category' => 'womens_organisation', 'patron' => 'St. Anne', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $society = Society::query()->sole();

    expect($society->name)->toBe('Catholic Women Organisation')
        ->and($society->category)->toBe(SocietyCategory::WomensOrganisation)
        ->and($society->positions()->pluck('title')->all())->toBe(Society::DEFAULT_POSITIONS);
});

test('society names are unique among societies that were not deleted', function () {
    Society::factory()->create(['name' => 'Legion of Mary']);
    Society::factory()->create(['name' => 'Sacred Heart Society'])->delete();

    $this->actingAs(societyManager())
        ->post(route('admin.societies.store'), ['name' => 'Legion of Mary', 'category' => 'pious_society'])
        ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

    $this->actingAs(societyManager())
        ->post(route('admin.societies.store'), ['name' => 'Sacred Heart Society', 'category' => 'pious_society'])
        ->assertSessionHasNoErrors();
});

test('the list shows each society with its current members and officers', function () {
    $society = Society::factory()->create();
    $president = Member::factory()->create();
    appointLeader($society, $president);
    SocietyMembership::factory()->create(['society_id' => $society->id]);
    SocietyMembership::factory()->left()->create(['society_id' => $society->id]);
    SocietyLeadershipTerm::factory()->ended()->create(['society_position_id' => SocietyPosition::factory()->create(['society_id' => $society->id])->id]);

    $this->actingAs(User::factory()->withPermissions(Permission::SocietiesView)->create())
        ->get(route('admin.societies.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/societies/Index')
            ->where('societies.0.membersCount', 2)
            ->has('societies.0.leaders', 1)
            ->where('societies.0.leaders.0.member.id', $president->id)
            ->where('can.create', false));
});

test('viewing societies does not allow changing them', function () {
    $society = Society::factory()->create();
    $viewer = User::factory()->withPermissions(Permission::SocietiesView)->create();

    $this->actingAs($viewer)->get(route('admin.societies.show', $society))
        ->assertInertia(fn (Assert $page) => $page->where('can.update', false)->where('can.delete', false));
    $this->actingAs($viewer)->put(route('admin.societies.update', $society), ['name' => 'Renamed', 'category' => 'choir'])->assertForbidden();
    $this->actingAs($viewer)->post(route('admin.societies.members.store', $society), ['member_id' => Member::factory()->create()->id])->assertForbidden();
});

// Members

test('a member is added once and keeps their history after leaving and rejoining', function () {
    $society = Society::factory()->create(['name' => 'Legion of Mary']);
    $member = Member::factory()->create(['first_name' => 'Ada', 'middle_name' => null, 'last_name' => 'Obi', 'title' => null]);
    $manager = societyManager();

    $this->actingAs($manager)->post(route('admin.societies.members.store', $society), ['member_id' => $member->id, 'joined_on' => '2020-03-01'])
        ->assertSessionHasNoErrors();
    $this->actingAs($manager)->post(route('admin.societies.members.store', $society), ['member_id' => $member->id])
        ->assertSessionHasErrors(['member_id' => 'Ada Obi already belongs to Legion of Mary.']);

    $membership = SocietyMembership::query()->sole();
    $this->actingAs($manager)->patch(route('admin.societies.members.update', [$society, $membership]), ['joined_on' => '2020-03-01', 'left_on' => '2024-06-30'])
        ->assertSessionHasNoErrors();
    $this->actingAs($manager)->post(route('admin.societies.members.store', $society), ['member_id' => $member->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($manager)->get(route('admin.societies.show', $society))
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->has('formerMembers', 1)
            ->where('formerMembers.0.leftOn', '2024-06-30'));
});

test('a member cannot leave before they joined', function () {
    $membership = SocietyMembership::factory()->create(['joined_on' => '2022-01-01']);

    $this->actingAs(societyManager())
        ->patch(route('admin.societies.members.update', [$membership->society, $membership]), ['joined_on' => '2022-01-01', 'left_on' => '2021-12-31'])
        ->assertSessionHasErrors(['left_on' => 'The day they left cannot be before the day they joined.']);
});

test('leaving a society ends the offices held in it', function () {
    $society = Society::factory()->create();
    $term = appointLeader($society, Member::factory()->create());
    $membership = SocietyMembership::query()->sole();

    $this->actingAs(societyManager())
        ->patch(route('admin.societies.members.update', [$society, $membership]), ['joined_on' => null, 'left_on' => '2026-11-30'])
        ->assertSessionHasNoErrors();

    expect($term->fresh()->ended_on->toDateString())->toBe('2026-11-30')
        ->and($society->isLedBy($membership->member))->toBeFalse();
});

test('memberships of another society are not found under this one', function () {
    $membership = SocietyMembership::factory()->create();

    $this->actingAs(societyManager())
        ->delete(route('admin.societies.members.destroy', [Society::factory()->create(), $membership]))
        ->assertNotFound();
});

// Leadership

test('appointing a new holder hands the office over the day before', function () {
    $society = Society::factory()->create();
    $outgoing = appointLeader($society, Member::factory()->create(), since: '2023-01-01');
    $incoming = Member::factory()->create();

    $this->actingAs(societyManager())
        ->post(route('admin.societies.terms.store', $society), ['society_position_id' => $outgoing->society_position_id, 'member_id' => $incoming->id, 'started_on' => '2026-01-01', 'elected_on' => '2025-12-14'])
        ->assertSessionHasNoErrors();

    expect($outgoing->fresh()->ended_on->toDateString())->toBe('2025-12-31')
        ->and($society->isLedBy($incoming))->toBeTrue()
        ->and($society->memberships()->current()->where('member_id', $incoming->id)->exists())->toBeTrue();
});

test('terms of the same office cannot overlap', function () {
    $society = Society::factory()->create();
    $holder = Member::factory()->create(['first_name' => 'Ada', 'middle_name' => null, 'last_name' => 'Obi', 'title' => null]);
    $term = appointLeader($society, $holder, since: '2023-01-01');

    $this->actingAs(societyManager())
        ->post(route('admin.societies.terms.store', $society), ['society_position_id' => $term->society_position_id, 'member_id' => Member::factory()->create()->id, 'started_on' => '2020-01-01', 'ended_on' => '2023-06-30'])
        ->assertSessionHasErrors(['started_on' => 'Ada Obi was President from 1 Jan 2023. Change the dates so the terms do not overlap.']);

    $this->actingAs(societyManager())
        ->post(route('admin.societies.terms.store', $society), ['society_position_id' => $term->society_position_id, 'member_id' => Member::factory()->create()->id, 'started_on' => '2020-01-01', 'ended_on' => '2022-12-31'])
        ->assertSessionHasNoErrors();

    expect($term->fresh()->ended_on)->toBeNull();
});

test('a term can only be recorded in one of the society\'s own offices', function () {
    $society = Society::factory()->create();
    $otherOffice = SocietyPosition::factory()->create();

    $this->actingAs(societyManager())
        ->post(route('admin.societies.terms.store', $society), ['society_position_id' => $otherOffice->id, 'member_id' => Member::factory()->create()->id, 'started_on' => '2026-01-01'])
        ->assertSessionHasErrors('society_position_id');
});

test('an office with a leadership history is kept', function () {
    $society = Society::factory()->create();
    $term = appointLeader($society, Member::factory()->create());
    $unused = SocietyPosition::factory()->create(['society_id' => $society->id]);

    $this->actingAs(societyManager())->delete(route('admin.societies.offices.destroy', [$society, $term->position]))
        ->assertSessionHasErrors(['position' => 'President has a leadership history, so it cannot be removed. Rename it instead.']);
    $this->actingAs(societyManager())->delete(route('admin.societies.offices.destroy', [$society, $unused]))
        ->assertSessionHasNoErrors();

    expect($society->positions()->pluck('id')->all())->toBe([$term->society_position_id]);
});

test('the member profile lists their societies and offices', function () {
    $society = Society::factory()->create();
    $member = Member::factory()->create();
    appointLeader($society, $member, 'Secretary');

    $this->actingAs(User::factory()->withPermissions(Permission::MembersView, Permission::SocietiesView)->create())
        ->get(route('admin.members.show', $member))
        ->assertInertia(fn (Assert $page) => $page
            ->where('societies.0.id', $society->id)
            ->where('societies.0.offices.0.title', 'Secretary')
            ->where('societies.0.offices.0.isCurrent', true));
});

// The portal

test('members see the societies they belong to and the offices they hold', function () {
    $member = Member::factory()->withAccount()->create();
    $choir = Society::factory()->create(['name' => 'St. Cecilia Choir']);
    appointLeader($choir, $member, 'Secretary');
    SocietyMembership::factory()->left()->create(['member_id' => $member->id]);
    SocietyMembership::factory()->create();

    $this->actingAs($member->user)
        ->get(route('portal.societies.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Societies')
            ->has('societies', 1)
            ->where('societies.0.name', 'St. Cecilia Choir')
            ->where('societies.0.offices', ['Secretary'])
            ->where('societies.0.canLead', true)
            ->has('formerSocieties', 1));
});

test('only a society\'s current officers manage it from the portal', function () {
    $society = Society::factory()->create();
    $member = Member::factory()->withAccount()->create();
    SocietyMembership::factory()->create(['society_id' => $society->id, 'member_id' => $member->id]);
    $former = Member::factory()->withAccount()->create();
    SocietyLeadershipTerm::factory()->ended()->create(['society_position_id' => SocietyPosition::factory()->create(['society_id' => $society->id])->id, 'member_id' => $former->id]);

    $this->actingAs($member->user)->get(route('portal.societies.show', $society))->assertForbidden();
    $this->actingAs($former->user)->get(route('portal.societies.show', $society))->assertForbidden();
    $this->actingAs($member->user)->post(route('portal.societies.members.store', $society), ['member_id' => Member::factory()->create()->id])->assertForbidden();
});

test('officers of an inactive society cannot manage it', function () {
    $society = Society::factory()->inactive()->create();
    $leader = Member::factory()->withAccount()->create();
    appointLeader($society, $leader);

    $this->actingAs($leader->user)->get(route('portal.societies.show', $society))->assertForbidden();
});

test('a leader adds members and records who left', function () {
    $society = Society::factory()->create();
    $leader = Member::factory()->withAccount()->create();
    appointLeader($society, $leader);
    $newcomer = Member::factory()->create();

    $this->actingAs($leader->user)
        ->post(route('portal.societies.members.store', $society), ['member_id' => $newcomer->id])
        ->assertSessionHasNoErrors();

    $membership = $society->memberships()->where('member_id', $newcomer->id)->sole();
    expect($membership->joined_on->toDateString())->toBe('2026-12-01');

    $this->actingAs($leader->user)
        ->patch(route('portal.societies.members.update', [$society, $membership]), ['joined_on' => '2026-12-01', 'left_on' => '2026-12-01'])
        ->assertSessionHasNoErrors();

    expect($membership->fresh()->left_on->toDateString())->toBe('2026-12-01');
});

test('a leader cannot take an officer off the list', function () {
    $society = Society::factory()->create();
    $leader = Member::factory()->withAccount()->create();
    appointLeader($society, $leader);
    $treasurer = Member::factory()->create();
    appointLeader($society, $treasurer, 'Treasurer');
    $membership = $society->memberships()->where('member_id', $treasurer->id)->sole();

    $this->actingAs($leader->user)
        ->patch(route('portal.societies.members.update', [$society, $membership]), ['left_on' => '2026-12-01'])
        ->assertSessionHasErrors('left_on');

    expect($membership->fresh()->left_on)->toBeNull();
});

test('the leader\'s search finds parishioners not yet in the society, without contact details', function () {
    $society = Society::factory()->create();
    $leader = Member::factory()->withAccount()->create(['last_name' => 'Leader']);
    appointLeader($society, $leader);
    $candidate = Member::factory()->create(['first_name' => 'Ngozi', 'phone' => '08030000000']);
    SocietyMembership::factory()->create(['society_id' => $society->id, 'member_id' => Member::factory()->create(['first_name' => 'Ngozika'])->id]);

    $response = $this->actingAs($leader->user)
        ->getJson(route('portal.societies.candidates', [$society, 'q' => 'Ngozi']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $candidate->id);

    expect($response->json('data.0'))->toHaveKeys(['id', 'name', 'memberNo', 'photoUrl'])->not->toHaveKey('phone');
});
