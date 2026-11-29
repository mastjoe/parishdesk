<?php

use App\Enums\EventVisibility;
use App\Enums\Permission;
use App\Models\Event;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function eventManager(): User
{
    return User::factory()->withPermissions(Permission::EventsManage)->create();
}

/**
 * The event form as staff fill it in, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function eventForm(array $changes = []): array
{
    return [
        'title' => 'Parish Harvest',
        'description' => 'Bring your harvest offerings.',
        'location' => 'Parish Hall',
        'all_day' => false,
        'starts_on' => '2026-12-06',
        'start_time' => '10:00',
        'ends_on' => '',
        'end_time' => '13:30',
        'visibility' => 'public',
        ...$changes,
    ];
}

test('an event is entered in parish time and stored in UTC', function () {
    $this->actingAs(eventManager())
        ->post(route('admin.events.store'), eventForm())
        ->assertRedirect(route('admin.events.index', ['month' => '2026-12']));

    $event = Event::query()->sole();

    expect($event->starts_at->utc()->toDateTimeString())->toBe('2026-12-06 09:00:00')
        ->and($event->ends_at->utc()->toDateTimeString())->toBe('2026-12-06 12:30:00')
        ->and($event->visibility)->toBe(EventVisibility::Public)
        ->and($event->series_id)->toBeNull();
});

test('an all-day event runs from midnight to midnight after its last day', function () {
    $this->actingAs(eventManager())->post(route('admin.events.store'), eventForm([
        'all_day' => true, 'starts_on' => '2026-12-24', 'ends_on' => '2026-12-26', 'start_time' => '', 'end_time' => '',
    ]))->assertSessionHasNoErrors();

    $event = Event::query()->sole();

    expect($event->all_day)->toBeTrue()
        ->and($event->starts_at->utc()->toDateTimeString())->toBe('2026-12-23 23:00:00')
        ->and($event->ends_at->utc()->toDateTimeString())->toBe('2026-12-26 23:00:00');
});

test('a repeating event becomes one event per date, sharing a series', function (string $repeat, string $until, array $dates) {
    $this->actingAs(eventManager())->post(route('admin.events.store'), eventForm([
        'starts_on' => '2027-01-31', 'repeat' => $repeat, 'repeat_until' => $until,
    ]))->assertSessionHasNoErrors();

    $events = Event::query()->orderBy('starts_at')->get();

    expect($events->map(fn (Event $event) => $event->starts_at->setTimezone('Africa/Lagos')->format('Y-m-d H:i'))->all())
        ->toBe(array_map(fn (string $date) => "{$date} 10:00", $dates))
        ->and($events->pluck('series_id')->unique())->toHaveCount(1)
        ->and($events->first()->series_id)->not->toBeNull();
})->with([
    'weekly' => ['weekly', '2027-02-14', ['2027-01-31', '2027-02-07', '2027-02-14']],
    'fortnightly' => ['fortnightly', '2027-02-28', ['2027-01-31', '2027-02-14', '2027-02-28']],
    'monthly, on the last day of shorter months' => ['monthly', '2027-04-30', ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30']],
]);

test('a series is capped so a typo cannot fill the calendar', function () {
    $this->actingAs(eventManager())
        ->post(route('admin.events.store'), eventForm(['repeat' => 'weekly', 'repeat_until' => '2030-12-31']))
        ->assertSessionHasErrors(['repeat_until' => 'A series can have at most 60 events. Choose an earlier end date.']);

    expect(Event::query()->count())->toBe(0);
});

test('every event of a series gets its own copy of the cover', function () {
    Storage::fake('public');

    $this->actingAs(eventManager())->post(route('admin.events.store'), eventForm([
        'repeat' => 'weekly', 'repeat_until' => '2026-12-13', 'cover' => UploadedFile::fake()->image('harvest.jpg', 1200, 800),
    ]))->assertSessionHasNoErrors();

    expect(Event::query()->get()->map(fn (Event $event) => $event->getFirstMedia('cover')?->file_name)->all())
        ->toBe(['harvest.jpg', 'harvest.jpg']);
});

test('the event form is validated', function (array $changes, string $field, string $message) {
    $this->actingAs(eventManager())
        ->post(route('admin.events.store'), eventForm($changes))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'no title' => [['title' => ''], 'title', 'The title field is required.'],
    'no start time' => [['start_time' => ''], 'start_time', 'The start time field is required.'],
    'ends before it starts' => [['end_time' => '09:00'], 'end_time', 'The event must end after it starts.'],
    'ends on an earlier day' => [['ends_on' => '2026-12-05'], 'ends_on', 'The end date field must be a date after or equal to start date.'],
    'repeats without an end' => [['repeat' => 'weekly'], 'repeat_until', 'The repeat until field is required when repeat is present.'],
]);

test('editing one date of a series leaves the others alone', function () {
    $series = Event::factory()->count(3)->sequence(
        ['starts_at' => '2026-12-06 09:00:00'], ['starts_at' => '2026-12-13 09:00:00'], ['starts_at' => '2026-12-20 09:00:00'],
    )->create(['series_id' => 'f4b2c1de-0000-4000-8000-000000000001', 'title' => 'Choir Rehearsal', 'ends_at' => null]);

    $this->actingAs(eventManager())
        ->put(route('admin.events.update', $series[1]), eventForm(['title' => 'Carol Rehearsal', 'starts_on' => '2026-12-13', 'end_time' => '']))
        ->assertRedirect(route('admin.events.index', ['month' => '2026-12']));

    expect($series->map->fresh()->pluck('title')->all())->toBe(['Choir Rehearsal', 'Carol Rehearsal', 'Choir Rehearsal']);
});

test('removing a date with the later ones keeps the earlier dates', function () {
    $series = Event::factory()->count(3)->sequence(
        ['starts_at' => '2026-12-06 09:00:00'], ['starts_at' => '2026-12-13 09:00:00'], ['starts_at' => '2026-12-20 09:00:00'],
    )->create(['series_id' => 'f4b2c1de-0000-4000-8000-000000000002']);

    $this->actingAs(eventManager())->delete(route('admin.events.destroy', [$series[1], 'following' => 1]))->assertRedirect();

    expect(Event::query()->pluck('id')->all())->toBe([$series[0]->id]);
});

test('removing one date removes only that date', function () {
    $series = Event::factory()->count(2)->create(['series_id' => 'f4b2c1de-0000-4000-8000-000000000003']);

    $this->actingAs(eventManager())->delete(route('admin.events.destroy', $series[0]))->assertRedirect();

    expect(Event::query()->pluck('id')->all())->toBe([$series[1]->id]);
});

test('the month calendar shows the events in its whole weeks, in parish time', function () {
    $this->travelTo('2026-12-10 12:00:00');
    $before = Event::factory()->startingAt('2026-11-29 09:00:00')->create();
    $inMonth = Event::factory()->startingAt('2026-12-06 09:00:00')->create();
    Event::factory()->startingAt('2027-01-03 09:00:00')->create();

    $this->actingAs(User::factory()->withPermissions(Permission::EventsView)->create())
        ->get(route('admin.events.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/events/Index')
            ->where('month.gridStart', '2026-11-29')
            ->where('month.gridEnd', '2027-01-02')
            ->where('month.today', '2026-12-10')
            ->where('events.0.id', $before->id)
            ->where('events.1.id', $inMonth->id)
            ->where('events.1.time', '10:00')
            ->has('events', 2)
            ->where('can.manage', false));
});

test('event pages need the matching permission', function () {
    $viewer = User::factory()->withPermissions(Permission::EventsView)->create();

    $this->actingAs($viewer)->get(route('admin.events.create'))->assertForbidden();
    $this->actingAs($viewer)->post(route('admin.events.store'), eventForm())->assertForbidden();
});

test('members see public and members-only events in the portal', function () {
    $this->travelTo('2026-12-01 08:00:00');
    $member = Member::factory()->withAccount()->create();
    $public = Event::factory()->public()->startingAt('2026-12-06 09:00:00')->create();
    $membersOnly = Event::factory()->startingAt('2026-12-13 09:00:00')->create();
    Event::factory()->startingAt('2026-11-20 09:00:00')->create();

    $this->actingAs($member->user)
        ->get(route('portal.events.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Events')
            ->has('upcoming', 2)
            ->where('upcoming.0.id', $public->id)
            ->where('upcoming.1.id', $membersOnly->id)
            ->has('events', 2));
});

test('the new event form starts on the day picked in the calendar, when it is a real day', function (string $date, ?string $expected) {
    $this->actingAs(eventManager())
        ->get(route('admin.events.create', ['date' => $date]))
        ->assertInertia(fn (Assert $page) => $page->component('admin/events/Create')->where('date', $expected));
})->with([
    'a real day' => ['2026-12-06', '2026-12-06'],
    'an impossible day' => ['2026-02-31', null],
    'not a date' => ['next sunday', null],
]);
