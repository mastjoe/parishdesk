<?php

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Enums\MemberStatus;
use App\Enums\Permission;
use App\Models\Announcement;
use App\Models\Community;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyMembership;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function announcementManager(): User
{
    return User::factory()->withPermissions(Permission::AnnouncementsManage)->create();
}

/**
 * A member with a portal account.
 *
 * @param  array<string, mixed>  $attributes
 */
function portalReader(array $attributes = []): Member
{
    return Member::factory()->withAccount()->create(['communication_consent' => true, ...$attributes])->refresh();
}

/**
 * The announcement form as staff fill it in, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function announcementForm(array $changes = []): array
{
    return [
        'title' => 'Harvest thanksgiving',
        'body' => "Bring your offerings.\nAll are welcome.",
        'audience' => 'everyone',
        'society_id' => null,
        'community_id' => null,
        'priority' => 'normal',
        'is_pinned' => false,
        'email_members' => false,
        'timing' => 'now',
        'publish_on' => '',
        'publish_time' => '',
        'show_until' => '',
        ...$changes,
    ];
}

describe('in the office', function () {
    test('staff who can only view announcements cannot write or change them', function () {
        $viewer = User::factory()->withPermissions(Permission::AnnouncementsView)->create();
        $announcement = Announcement::factory()->draft()->create();

        $this->actingAs($viewer);

        $this->get(route('admin.announcements.show', $announcement))->assertOk();
        $this->post(route('admin.announcements.store'), announcementForm())->assertForbidden();
        $this->put(route('admin.announcements.update', $announcement), announcementForm())->assertForbidden();
        $this->delete(route('admin.announcements.destroy', $announcement))->assertForbidden();
    });

    test('an announcement goes out now, later or stays a draft', function (array $timing, AnnouncementStatus $status, ?string $publishAt) {
        $this->travelTo('2026-12-01 08:00:00');
        $manager = announcementManager();

        $this->actingAs($manager)
            ->post(route('admin.announcements.store'), announcementForm($timing))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.announcements.show', $announcement = Announcement::query()->sole()));

        expect($announcement->status())->toBe($status)
            ->and($announcement->publish_at?->toDateTimeString())->toBe($publishAt)
            ->and($announcement->created_by)->toBe($manager->id);
    })->with([
        'now' => [['timing' => 'now'], AnnouncementStatus::Published, '2026-12-01 08:00:00'],
        'later, entered in parish time' => [['timing' => 'schedule', 'publish_on' => '2026-12-06', 'publish_time' => '07:30'], AnnouncementStatus::Scheduled, '2026-12-06 06:30:00'],
        'draft' => [['timing' => 'draft'], AnnouncementStatus::Draft, null],
    ]);

    test('the form refuses details that do not fit together', function (array $changes, array $errors) {
        $this->travelTo('2026-12-01 08:00:00');

        $this->actingAs(announcementManager())
            ->post(route('admin.announcements.store'), announcementForm($changes))
            ->assertSessionHasErrors($errors);

        expect(Announcement::query()->count())->toBe(0);
    })->with([
        'a time that has passed' => [['timing' => 'schedule', 'publish_on' => '2026-12-01', 'publish_time' => '08:59'], ['publish_time' => 'Choose a time in the future, or publish it now.']],
        'a last day before it is published' => [['show_until' => '2026-11-30'], ['show_until' => 'The last day cannot be before it is published.']],
        'a society audience without a society' => [['audience' => 'society'], ['society_id' => 'The society field is required.']],
        'a community audience without a community' => [['audience' => 'community'], ['community_id' => 'The community field is required.']],
    ]);

    test('an announcement cannot be sent to a deleted society', function () {
        $society = Society::factory()->create();
        $society->delete();

        $this->actingAs(announcementManager())
            ->post(route('admin.announcements.store'), announcementForm(['audience' => 'society', 'society_id' => $society->id]))
            ->assertSessionHasErrors('society_id');
    });

    test('changing the audience drops the group it was for', function () {
        $announcement = Announcement::factory()->forSociety(Society::factory()->create())->create();

        $this->actingAs(announcementManager())
            ->put(route('admin.announcements.update', $announcement), announcementForm(['society_id' => $announcement->society_id]))
            ->assertSessionHasNoErrors();

        expect($announcement->refresh()->audience)->toBe(AnnouncementAudience::Everyone)
            ->and($announcement->society_id)->toBeNull();
    });

    test('editing a published announcement keeps the time it was published', function () {
        $this->travelTo('2026-12-01 08:00:00');
        $announcement = Announcement::factory()->create(['publish_at' => '2026-11-20 10:00:00']);

        $this->actingAs(announcementManager())
            ->put(route('admin.announcements.update', $announcement), announcementForm(['title' => 'Corrected']))
            ->assertSessionHasNoErrors();

        expect($announcement->refresh()->title)->toBe('Corrected')
            ->and($announcement->publish_at->toDateTimeString())->toBe('2026-11-20 10:00:00');
    });

    test('the edit form gets scheduled times back in parish time', function () {
        $this->travelTo('2026-12-01 08:00:00');
        $announcement = Announcement::factory()->create(['publish_at' => '2026-12-05 23:30:00', 'expires_at' => '2026-12-10 23:00:00']);

        $this->actingAs(announcementManager())
            ->get(route('admin.announcements.edit', $announcement))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/announcements/Edit')
                ->where('announcement.fields.timing', 'schedule')
                ->where('announcement.fields.publish_on', '2026-12-06')
                ->where('announcement.fields.publish_time', '00:30')
                ->where('announcement.fields.show_until', '2026-12-10'));
    });

    test('each tab lists the announcements with its status', function (string $status) {
        $announcements = [
            'published' => Announcement::factory()->create(),
            'scheduled' => Announcement::factory()->scheduled()->create(),
            'draft' => Announcement::factory()->draft()->create(),
            'expired' => Announcement::factory()->expired()->create(),
        ];

        $this->actingAs(announcementManager())
            ->get(route('admin.announcements.index', ['status' => $status]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('announcements.data', 1)
                ->where('announcements.data.0.id', $announcements[$status]->id)
                ->where('announcements.data.0.status', $status)
                ->where('counts', ['published' => 1, 'scheduled' => 1, 'draft' => 1, 'expired' => 1]));
    })->with(['published', 'scheduled', 'draft', 'expired']);
});

describe('in the portal', function () {
    test('members read what is meant for everyone, their societies and their community', function () {
        $community = Community::factory()->create();
        $member = portalReader(['community_id' => $community->id]);
        $society = SocietyMembership::factory()->for($member)->create()->society;
        $leftSociety = SocietyMembership::factory()->for($member)->left()->create()->society;

        $readable = [
            Announcement::factory()->create(),
            Announcement::factory()->forSociety($society)->create(),
            Announcement::factory()->forCommunity($community)->create(),
        ];
        $hidden = [
            Announcement::factory()->forSociety($leftSociety)->create(),
            Announcement::factory()->forSociety(Society::factory()->create())->create(),
            Announcement::factory()->forCommunity(Community::factory()->create())->create(),
            Announcement::factory()->draft()->create(),
            Announcement::factory()->scheduled()->create(),
            Announcement::factory()->expired()->create(),
        ];

        $this->actingAs($member->user);

        $this->get(route('portal.announcements.index'))->assertInertia(fn (Assert $page) => $page
            ->where('announcements.data', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all() === array_column($readable, 'id')));

        foreach ($readable as $announcement) {
            $this->get(route('portal.announcements.show', $announcement))->assertOk();
        }

        foreach ($hidden as $announcement) {
            $this->get(route('portal.announcements.show', $announcement))->assertNotFound();
        }
    });

    test('an announcement for a deleted group is shown to nobody', function (string $group) {
        $community = Community::factory()->create();
        $member = portalReader(['community_id' => $community->id]);
        $society = SocietyMembership::factory()->for($member)->create()->society;
        $outsider = portalReader(['community_id' => null]);
        $announcement = $group === 'society'
            ? Announcement::factory()->forSociety($society)->create()
            : Announcement::factory()->forCommunity($community)->create();

        ($group === 'society' ? $society : $community)->delete();

        foreach ([$member, $outsider] as $reader) {
            $this->actingAs($reader->user)->get(route('portal.announcements.show', $announcement))->assertNotFound();
        }

        expect($announcement->refresh()->audienceMembers()->count())->toBe(0);
    })->with(['society', 'community']);

    test('an announcement appears at its time and stays until the end of its last day', function () {
        $this->travelTo('2026-12-01 08:00:00');
        $this->actingAs(announcementManager())->post(route('admin.announcements.store'), announcementForm([
            'timing' => 'schedule', 'publish_on' => '2026-12-06', 'publish_time' => '07:30', 'show_until' => '2026-12-07',
        ]))->assertSessionHasNoErrors();

        $url = route('portal.announcements.show', Announcement::query()->sole());
        $this->actingAs(portalReader()->user);

        $this->travelTo('2026-12-06 06:29:59');
        $this->get($url)->assertNotFound();

        $this->travelTo('2026-12-06 06:30:00');
        $this->get($url)->assertOk();

        $this->travelTo('2026-12-07 22:59:59');
        $this->get($url)->assertOk();

        $this->travelTo('2026-12-07 23:00:00');
        $this->get($url)->assertNotFound();
    });

    test('the home page leads with pinned, then urgent, then new announcements', function () {
        $member = portalReader();
        $older = Announcement::factory()->create(['publish_at' => now()->subDays(2)]);
        $newer = Announcement::factory()->create(['publish_at' => now()->subDay()]);
        $urgent = Announcement::factory()->create(['publish_at' => now()->subDays(3), 'priority' => AnnouncementPriority::Urgent]);
        $pinned = Announcement::factory()->create(['publish_at' => now()->subDays(4), 'is_pinned' => true]);

        $this->actingAs($member->user)->get(route('portal.announcements.show', $older))->assertOk();

        $this->get(route('portal.dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('unreadAnnouncements', 3)
            ->where('announcements', fn ($rows) => collect($rows)->pluck('isRead', 'id')->all() === [
                $pinned->id => false, $urgent->id => false, $newer->id => false, $older->id => true,
            ]));
    });

    test('an account without a member record gets no announcements', function () {
        Announcement::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('portal.dashboard'))
            ->assertInertia(fn (Assert $page) => $page->has('announcements', 0)->where('unreadAnnouncements', 0));
    });

    test('opening an announcement counts once, out of the accounts it is for', function () {
        $society = Society::factory()->create();
        [$reader, $other, $former] = [portalReader(), portalReader(), portalReader()];
        $inactive = Member::factory()->withAccount(User::factory()->inactive()->create())->create();
        $withoutAccount = Member::factory()->create();

        foreach ([$reader, $other, $former, $inactive, $withoutAccount] as $member) {
            SocietyMembership::factory()->for($society)->for($member)->create();
        }

        $announcement = Announcement::factory()->forSociety($society)->create();

        foreach ([$reader, $reader, $former] as $member) {
            $this->actingAs($member->user)->get(route('portal.announcements.show', $announcement))->assertOk();
        }

        $former->societyMemberships()->update(['left_on' => today()->subDay()]);

        $this->actingAs(announcementManager())
            ->get(route('admin.announcements.show', $announcement))
            ->assertInertia(fn (Assert $page) => $page->where('reads', ['seen' => 1, 'total' => 2]));
    });
});

describe('attachments', function () {
    test('files are kept private and open only for those the announcement is for', function () {
        Storage::fake('attachments');
        $member = portalReader();
        $society = SocietyMembership::factory()->for($member)->create()->society;
        $outsider = portalReader();

        $this->actingAs(announcementManager())->post(route('admin.announcements.store'), announcementForm([
            'audience' => 'society', 'society_id' => $society->id,
            'attachments' => [UploadedFile::fake()->image('programme.png')],
        ]))->assertSessionHasNoErrors();

        $announcement = Announcement::query()->sole();
        $file = $announcement->getFirstMedia('attachments');
        $url = route('portal.announcements.attachments.show', [$announcement, $file->uuid]);

        Storage::disk('attachments')->assertExists($file->getPathRelativeToRoot());

        $this->get(route('admin.announcements.attachments.show', [$announcement, $file->uuid]))->assertOk();
        $this->actingAs($outsider->user)->get($url)->assertNotFound();
        $this->actingAs($member->user)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    });

    test('a file cannot be opened through another announcement', function () {
        Storage::fake('attachments');
        $secret = Announcement::factory()->draft()->create();
        $file = $secret->addMedia(UploadedFile::fake()->image('secret.png'))->toMediaCollection('attachments');

        $this->actingAs(portalReader()->user)
            ->get(route('portal.announcements.attachments.show', [Announcement::factory()->create(), $file->uuid]))
            ->assertNotFound();
    });

    test('only PDFs and images can be attached', function () {
        $this->actingAs(announcementManager())
            ->post(route('admin.announcements.store'), announcementForm(['attachments' => [UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>')]]))
            ->assertSessionHasErrors('attachments.0');
    });

    test('files can be swapped without going over the limit', function () {
        Storage::fake('attachments');
        $announcement = Announcement::factory()->create();

        foreach (range(1, 5) as $number) {
            $announcement->addMedia(UploadedFile::fake()->image("{$number}.png"))->toMediaCollection('attachments');
        }

        $new = fn () => ['attachments' => [UploadedFile::fake()->image('new.png')]];
        $first = $announcement->getFirstMedia('attachments');
        $url = route('admin.announcements.update', $announcement);
        $this->actingAs(announcementManager());

        $this->put($url, announcementForm($new()))
            ->assertSessionHasErrors(['attachments' => 'An announcement can have at most 5 files.']);
        $this->put($url, announcementForm([...$new(), 'removed_attachments' => [$first->uuid]]))
            ->assertSessionHasNoErrors();

        expect($announcement->refresh()->getMedia('attachments')->pluck('file_name')->all())
            ->toBe(['2.png', '3.png', '4.png', '5.png', 'new.png']);
        Storage::disk('attachments')->assertMissing($first->getPathRelativeToRoot());
    });
});

describe('emails', function () {
    test('an announcement is emailed once to the members who agreed to be contacted', function () {
        Notification::fake();
        $society = Society::factory()->create();
        $recipient = portalReader();
        $skipped = [
            'no consent' => portalReader(['communication_consent' => false]),
            'transferred out' => portalReader(['status' => MemberStatus::TransferredOut]),
            'deactivated' => Member::factory()->withAccount(User::factory()->inactive()->create())->create(['communication_consent' => true]),
            'unverified' => Member::factory()->withAccount(User::factory()->unverified()->create())->create(['communication_consent' => true]),
        ];

        foreach ([$recipient, ...array_values($skipped)] as $member) {
            SocietyMembership::factory()->for($society)->for($member)->create();
        }

        portalReader();
        $announcement = Announcement::factory()->forSociety($society)->emailed()->create();

        $this->artisan('announcements:send-emails')->assertSuccessful();
        $announcement->refresh()->update(['title' => 'Corrected']);
        $this->artisan('announcements:send-emails')->assertSuccessful();

        Notification::assertSentTimes(AnnouncementPublished::class, 1);
        Notification::assertSentTo($recipient->user, AnnouncementPublished::class);
        expect($announcement->refresh()->emailed_at)->not->toBeNull();
    });

    test('only published announcements that ask for it are emailed', function () {
        Notification::fake();
        portalReader();
        Announcement::factory()->create();
        Announcement::factory()->emailed()->draft()->create();
        Announcement::factory()->emailed()->expired()->create();
        Announcement::factory()->emailed()->scheduled()->create();

        $this->artisan('announcements:send-emails')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travel(2)->days();
        $this->artisan('announcements:send-emails')->assertSuccessful();
        Notification::assertSentTimes(AnnouncementPublished::class, 1);
    });

    test('emails still waiting are dropped when the announcement is taken back', function (Closure $takeBack) {
        $announcement = Announcement::factory()->emailed()->create();
        $user = portalReader()->user;

        expect((new AnnouncementPublished($announcement))->shouldSend($user, 'mail'))->toBeTrue();

        $takeBack($announcement);

        expect((new AnnouncementPublished($announcement))->shouldSend($user, 'mail'))->toBeFalse();
    })->with([
        'removed' => [fn (Announcement $announcement) => $announcement->delete()],
        'back to draft' => [fn (Announcement $announcement) => $announcement->update(['publish_at' => null])],
    ]);

    test('the email carries the text line by line and links to the portal', function () {
        $announcement = Announcement::factory()->create([
            'title' => 'No evening Mass', 'body' => "The church is closed.\n\nCome tomorrow.", 'priority' => AnnouncementPriority::Urgent,
        ]);

        $mail = (new AnnouncementPublished($announcement))->toMail(portalReader()->user);

        expect($mail->subject)->toBe('Urgent: No evening Mass')
            ->and($mail->introLines)->toBe(['The church is closed.', 'Come tomorrow.'])
            ->and($mail->actionUrl)->toBe(route('portal.announcements.show', $announcement));
    });
});
