<?php

use App\Enums\MassIntentionStatus;
use App\Enums\MassIntentionType;
use App\Enums\Permission;
use App\Models\MassIntention;
use App\Models\MassSchedule;
use App\Models\Member;
use App\Models\User;
use Carbon\CarbonInterface;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Tuesday 1 December 2026 in Lagos; the 6th is a Sunday.
    $this->travelTo('2026-12-01 09:00:00');
    $this->sundayMass = MassSchedule::factory()->on(CarbonInterface::SUNDAY, '07:00')->create(['language' => 'English']);
});

function intentionsClerk(): User
{
    return User::factory()->withPermissions(Permission::MassesIntentionsManage)->create();
}

// The Mass times

test('staff manage the weekly Mass times', function () {
    $staff = User::factory()->withPermissions(Permission::MassesScheduleManage)->create();

    $this->actingAs($staff)->post(route('admin.masses.store'), ['day_of_week' => 3, 'time' => '18:30', 'language' => 'Igbo', 'is_active' => true])
        ->assertSessionHasNoErrors();
    $wednesday = MassSchedule::query()->where('day_of_week', 3)->sole();

    $this->actingAs($staff)->put(route('admin.masses.update', $wednesday), ['day_of_week' => 3, 'time' => '19:00', 'language' => '', 'location' => '', 'notes' => '', 'is_active' => false])
        ->assertSessionHasNoErrors();

    expect($wednesday->fresh())->time->toBe('19:00')->is_active->toBeFalse()
        ->and($wednesday->fresh()->label())->toBe('Wednesday 19:00');

    $this->actingAs($staff)->delete(route('admin.masses.destroy', $wednesday))->assertRedirect();
    expect(MassSchedule::query()->find($wednesday->id))->toBeNull();
});

test('a Mass time needs a real day and time', function () {
    $this->actingAs(User::factory()->withPermissions(Permission::MassesScheduleManage)->create())
        ->post(route('admin.masses.store'), ['day_of_week' => 7, 'time' => '7pm'])
        ->assertSessionHasErrors([
            'day_of_week' => 'The day field must be between 0 and 6.',
            'time' => 'The time field must match the format H:i.',
        ]);
});

// Booking from the portal

test('a member books an intention for a Mass, which waits for the office', function () {
    $member = Member::factory()->withAccount()->create(['first_name' => 'Ngozi', 'last_name' => 'Eze']);

    $this->actingAs($member->user)
        ->post(route('portal.intentions.store'), [
            'type' => 'thanksgiving',
            'intention' => 'Thanksgiving for a safe delivery',
            'mass_date' => '2026-12-06',
            'mass_schedule_id' => $this->sundayMass->id,
            'stipend' => '2000',
        ])
        ->assertRedirect(route('portal.intentions.index'));

    $intention = MassIntention::query()->sole();

    expect($intention->intention_no)->toBe('MI/2026/0001')
        ->and($intention->status)->toBe(MassIntentionStatus::Requested)
        ->and($intention->member_id)->toBe($member->id)
        ->and($intention->requested_by)->toBe($member->user->id)
        ->and($intention->requester_name)->toBe($member->full_name)
        ->and($intention->mass_schedule_id)->toBe($this->sundayMass->id)
        ->and($intention->stipend->amount)->toBe(200000);
});

test('a member may leave the Mass to the office', function () {
    $member = Member::factory()->withAccount()->create();

    $this->actingAs($member->user)->post(route('portal.intentions.store'), [
        'type' => 'repose_of_soul', 'intention' => 'For the repose of the soul of John Okafor', 'mass_date' => '2026-12-09',
    ])->assertSessionHasNoErrors();

    expect(MassIntention::query()->sole())->mass_schedule_id->toBeNull()->stipend->toBeNull();
});

test('the chosen Mass must be celebrated on the chosen day', function (Closure $mass) {
    $member = Member::factory()->withAccount()->create();

    $this->actingAs($member->user)
        ->post(route('portal.intentions.store'), [
            'type' => 'thanksgiving', 'intention' => 'Thanksgiving', 'mass_date' => '2026-12-07', 'mass_schedule_id' => $mass($this)->id,
        ])
        ->assertSessionHasErrors(['mass_schedule_id' => 'Choose a Mass celebrated on Monday.']);

    expect(MassIntention::query()->count())->toBe(0);
})->with([
    'a Sunday Mass on a Monday' => [fn ($test) => $test->sundayMass],
    'a paused Monday Mass' => [fn () => MassSchedule::factory()->on(CarbonInterface::MONDAY)->create(['is_active' => false])],
]);

test('an intention cannot be booked for a past date', function () {
    $member = Member::factory()->withAccount()->create();

    $this->actingAs($member->user)
        ->post(route('portal.intentions.store'), ['type' => 'thanksgiving', 'intention' => 'Thanksgiving', 'mass_date' => '2026-11-30'])
        ->assertSessionHasErrors(['mass_date' => 'Choose today or a later date.']);
});

test('the booking form is validated', function () {
    $member = Member::factory()->withAccount()->create();

    $this->actingAs($member->user)
        ->post(route('portal.intentions.store'), ['type' => 'lottery', 'stipend' => '-5'])
        ->assertSessionHasErrors([
            'type' => 'The selected type is invalid.',
            'intention' => 'The intention field is required.',
            'mass_date' => 'The date field is required.',
            'stipend' => 'The stipend field must be at least 0.',
        ]);
});

test('a member sees their intentions and the Mass times to choose from', function () {
    $member = Member::factory()->withAccount()->create();
    MassIntention::factory()->create(['requested_by' => $member->user->id]);
    MassIntention::factory()->create();

    $this->actingAs($member->user)
        ->get(route('portal.intentions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/MassIntentions')
            ->has('intentions', 1)
            ->has('masses', 1)
            ->where('today', '2026-12-01')
            ->has('types', count(MassIntentionType::cases())));
});

test('a member withdraws an intention until the office schedules it', function () {
    $member = Member::factory()->withAccount()->create();
    $requested = MassIntention::factory()->create(['requested_by' => $member->user->id]);
    $scheduled = MassIntention::factory()->scheduledFor($this->sundayMass, '2026-12-06')->create(['requested_by' => $member->user->id]);
    $someoneElses = MassIntention::factory()->create();

    $this->actingAs($member->user)->delete(route('portal.intentions.destroy', $requested))->assertRedirect();
    $this->actingAs($member->user)->delete(route('portal.intentions.destroy', $scheduled))->assertForbidden();
    $this->actingAs($member->user)->delete(route('portal.intentions.destroy', $someoneElses))->assertForbidden();

    expect($requested->fresh()->status)->toBe(MassIntentionStatus::Cancelled)
        ->and($scheduled->fresh()->status)->toBe(MassIntentionStatus::Scheduled);
});

// The office

test('the office books an intention that is scheduled straight away', function () {
    $clerk = intentionsClerk();

    $this->actingAs($clerk)->post(route('admin.intentions.store'), [
        'requester_name' => 'Mrs. Grace Obi',
        'type' => 'anniversary',
        'intention' => 'For our 25th wedding anniversary',
        'mass_date' => '2026-12-06',
        'mass_schedule_id' => $this->sundayMass->id,
    ])->assertSessionHasNoErrors();

    $intention = MassIntention::query()->sole();

    expect($intention->status)->toBe(MassIntentionStatus::Scheduled)
        ->and($intention->requester_name)->toBe('Mrs. Grace Obi')
        ->and($intention->requested_by)->toBeNull()
        ->and($intention->handled_by)->toBe($clerk->id);
});

test('an office booking names a member or the person asking', function () {
    $member = Member::factory()->create();
    $clerk = intentionsClerk();

    $this->actingAs($clerk)
        ->post(route('admin.intentions.store'), ['type' => 'healing', 'intention' => 'For healing', 'mass_date' => '2026-12-06'])
        ->assertSessionHasErrors(['requester_name' => 'Pick a member or type the name of the person asking.']);

    $this->actingAs($clerk)
        ->post(route('admin.intentions.store'), ['member_id' => $member->id, 'type' => 'healing', 'intention' => 'For healing', 'mass_date' => '2026-12-06'])
        ->assertSessionHasNoErrors();

    expect(MassIntention::query()->sole())->member_id->toBe($member->id)->requester_name->toBe($member->full_name);
});

test('the office schedules a requested intention for a Mass', function () {
    $intention = MassIntention::factory()->create(['mass_date' => '2026-12-07']);
    $clerk = intentionsClerk();

    $this->actingAs($clerk)
        ->put(route('admin.intentions.schedule', $intention), ['mass_date' => '2026-12-06', 'mass_schedule_id' => $this->sundayMass->id])
        ->assertSessionHasNoErrors();

    $intention->refresh();
    expect($intention->status)->toBe(MassIntentionStatus::Scheduled)
        ->and($intention->mass_date->toDateString())->toBe('2026-12-06')
        ->and($intention->mass_schedule_id)->toBe($this->sundayMass->id)
        ->and($intention->handled_by)->toBe($clerk->id);
});

test('an intention is marked offered once its Mass has been celebrated', function () {
    $today = MassIntention::factory()->scheduledFor(MassSchedule::factory()->on(CarbonInterface::TUESDAY)->create(), '2026-12-01')->create();
    $sunday = MassIntention::factory()->scheduledFor($this->sundayMass, '2026-12-06')->create();
    $requested = MassIntention::factory()->create(['mass_date' => '2026-12-01']);
    $clerk = intentionsClerk();

    $this->actingAs($clerk)->post(route('admin.intentions.offered', $today))->assertSessionHasNoErrors();
    $this->actingAs($clerk)->post(route('admin.intentions.offered', $sunday))
        ->assertSessionHasErrors(['intention' => 'The Mass for this intention has not happened yet.']);
    $this->actingAs($clerk)->post(route('admin.intentions.offered', $requested))
        ->assertSessionHasErrors(['intention' => 'Schedule the intention for a Mass first.']);

    expect($today->fresh()->status)->toBe(MassIntentionStatus::Offered)
        ->and($sunday->fresh()->status)->toBe(MassIntentionStatus::Scheduled);
});

test('the office cancels an intention with a reason', function () {
    $intention = MassIntention::factory()->scheduledFor($this->sundayMass, '2026-12-06')->create();

    $this->actingAs(intentionsClerk())
        ->post(route('admin.intentions.cancel', $intention), ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'The reason field is required.']);

    $this->actingAs(intentionsClerk())
        ->post(route('admin.intentions.cancel', $intention), ['reason' => 'Booked twice'])
        ->assertSessionHasNoErrors();

    expect($intention->fresh())->status->toBe(MassIntentionStatus::Cancelled)->cancel_reason->toBe('Booked twice');
});

test('a closed intention cannot be handled again', function () {
    $offered = MassIntention::factory()->create(['status' => MassIntentionStatus::Offered]);

    $this->actingAs(intentionsClerk())
        ->post(route('admin.intentions.cancel', $offered), ['reason' => 'Too late'])
        ->assertForbidden();
});

test('the upcoming list shows scheduled intentions from today, by date', function () {
    $later = MassIntention::factory()->scheduledFor($this->sundayMass, '2026-12-13')->create();
    $sooner = MassIntention::factory()->scheduledFor($this->sundayMass, '2026-12-06')->create();
    MassIntention::factory()->scheduledFor($this->sundayMass, '2026-11-29')->create();
    MassIntention::factory()->create();

    $this->actingAs(User::factory()->withPermissions(Permission::MassesIntentionsView)->create())
        ->get(route('admin.intentions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/masses/intentions/Index')
            ->where('status', 'scheduled')
            ->has('intentions.data', 2)
            ->where('intentions.data.0.id', $sooner->id)
            ->where('intentions.data.1.id', $later->id)
            ->where('intentions.data.0.canHandle', false)
            ->where('counts', ['requested' => 1, 'scheduled' => 2])
            ->where('can.create', false));
});

test('viewing intentions does not allow booking or handling them', function () {
    $viewer = User::factory()->withPermissions(Permission::MassesIntentionsView)->create();
    $intention = MassIntention::factory()->create();

    $this->actingAs($viewer)->post(route('admin.intentions.store'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('admin.intentions.cancel', $intention), ['reason' => 'x'])->assertForbidden();
});
