<?php

use App\Enums\CertificateRequestStatus;
use App\Enums\FamilyRole;
use App\Enums\Permission;
use App\Enums\SacramentType;
use App\Models\CertificateRequest;
use App\Models\Family;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Models\User;
use App\Notifications\CertificateReady;
use App\Notifications\CertificateRequestDeclined;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->family = Family::factory()->create();
    $this->parent = Member::factory()->inFamily($this->family, FamilyRole::Mother)->withAccount()->create(['first_name' => 'Ngozi']);
    $this->account = $this->parent->user;
});

function certificateClerk(): User
{
    return User::factory()->withPermissions(Permission::SacramentsCertificateRequestsManage, Permission::SacramentsView)->create();
}

// The portal

test('a member asks for the certificate of their own register entry', function () {
    $this->travelTo('2026-11-29');
    $baptism = SacramentRecord::factory()->ofType(SacramentType::Baptism)->forMember($this->parent)->create();

    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), [
            'member_id' => $this->parent->id,
            'sacrament_record_id' => $baptism->id,
            'purpose' => 'Marriage',
        ])
        ->assertRedirect(route('portal.certificates.index'));

    $request = CertificateRequest::query()->sole();

    expect($request->request_no)->toBe('CRT/2026/001')
        ->and($request->sacrament_type)->toBe(SacramentType::Baptism)
        ->and($request->sacrament_record_id)->toBe($baptism->id)
        ->and($request->requested_by)->toBe($this->account->id)
        ->and($request->status)->toBe(CertificateRequestStatus::Pending)
        ->and($request->purpose)->toBe('Marriage');
});

test('a parent describes their child\'s baptism that is not in the register yet', function () {
    $child = Member::factory()->inFamily($this->family, FamilyRole::Child)->create();

    $this->actingAs($this->account)->post(route('portal.certificates.store'), [
        'member_id' => $child->id,
        'sacrament_type' => SacramentType::Baptism->value,
        'particulars' => ['received_around' => 'June 2015', 'father_name' => 'Chidi Okeke', 'mother_name' => ''],
    ])->assertSessionHasNoErrors();

    $request = CertificateRequest::query()->sole();

    expect($request->member_id)->toBe($child->id)
        ->and($request->sacrament_record_id)->toBeNull()
        ->and($request->particulars)->toBe(['received_around' => 'June 2015', 'father_name' => 'Chidi Okeke']);
});

test('a member cannot ask for someone who is not their child', function (Closure $other) {
    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), [
            'member_id' => $other($this)->id,
            'sacrament_type' => SacramentType::Baptism->value,
            'particulars' => ['received_around' => '2010'],
        ])
        ->assertSessionHasErrors(['member_id' => 'The selected person is invalid.']);

    expect(CertificateRequest::query()->count())->toBe(0);
})->with([
    'a member of another family' => [fn () => Member::factory()->inFamily(Family::factory()->create(), FamilyRole::Child)->create()],
    'their own family\'s grandparent' => [fn ($test) => Member::factory()->inFamily($test->family, FamilyRole::Grandparent)->create()],
]);

test('a child in the family cannot ask for a sibling', function () {
    $child = Member::factory()->inFamily($this->family, FamilyRole::Child)->withAccount()->create();
    $sibling = Member::factory()->inFamily($this->family, FamilyRole::Child)->create();

    $this->actingAs($child->user)
        ->post(route('portal.certificates.store'), ['member_id' => $sibling->id, 'sacrament_type' => 'baptism', 'particulars' => ['received_around' => '2012']])
        ->assertSessionHasErrors('member_id');
});

test('the named entry must be in the register for that person', function () {
    $someoneElses = SacramentRecord::factory()->ofType(SacramentType::Baptism)->forMember(Member::factory()->create())->create();

    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), ['member_id' => $this->parent->id, 'sacrament_record_id' => $someoneElses->id])
        ->assertSessionHasErrors(['sacrament_record_id' => "That entry is not in the register for {$this->parent->full_name}."]);
});

test('describing a sacrament needs the sacrament and roughly when', function () {
    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), ['member_id' => $this->parent->id])
        ->assertSessionHasErrors([
            'sacrament_type' => 'The sacrament field is required.',
            'particulars.received_around' => 'The when it was received field is required.',
        ]);
});

test('only sacraments the parish issues certificates for can be requested', function () {
    $anointing = SacramentRecord::factory()->ofType(SacramentType::AnointingOfTheSick)->forMember($this->parent)->create();

    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), ['member_id' => $this->parent->id, 'sacrament_record_id' => $anointing->id])
        ->assertSessionHasErrors(['sacrament_type' => 'The parish does not issue a certificate for that sacrament.']);

    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), ['member_id' => $this->parent->id, 'sacrament_type' => 'holy_orders', 'particulars' => ['received_around' => '2001']])
        ->assertSessionHasErrors('sacrament_type');
});

test('a second request for the same certificate waits for the first', function () {
    CertificateRequest::factory()->ready()->create(['member_id' => $this->parent->id, 'sacrament_type' => SacramentType::Baptism]);

    $this->actingAs($this->account)
        ->post(route('portal.certificates.store'), ['member_id' => $this->parent->id, 'sacrament_type' => 'baptism', 'particulars' => ['received_around' => '1990']])
        ->assertSessionHasErrors(['sacrament_type' => 'A request for this certificate is already with the parish office.']);
});

test('the portal lists the member\'s requests and the entries they can ask for', function () {
    $child = Member::factory()->inFamily($this->family, FamilyRole::Child)->create();
    $baptism = SacramentRecord::factory()->ofType(SacramentType::Baptism)->forMember($child)->create();
    SacramentRecord::factory()->ofType(SacramentType::AnointingOfTheSick)->forMember($child)->create();
    CertificateRequest::factory()->create(['member_id' => $this->parent->id, 'requested_by' => $this->account->id]);
    CertificateRequest::factory()->create();

    $this->actingAs($this->account)
        ->get(route('portal.certificates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/Certificates')
            ->has('requests', 1)
            ->has('people', 2)
            ->where('people.0.isMe', true)
            ->where('people.1.id', $child->id)
            ->has('people.1.entries', 1)
            ->where('people.1.entries.0.id', $baptism->id)
            ->has('sacraments', 4));
});

test('a member cancels their request until the office acts on it', function () {
    $pending = CertificateRequest::factory()->create(['member_id' => $this->parent->id, 'requested_by' => $this->account->id]);
    $ready = CertificateRequest::factory()->ready()->create(['member_id' => $this->parent->id, 'requested_by' => $this->account->id, 'sacrament_type' => SacramentType::Confirmation]);

    $this->actingAs($this->account)->delete(route('portal.certificates.destroy', $pending))->assertRedirect();
    $this->actingAs($this->account)->delete(route('portal.certificates.destroy', $ready))->assertForbidden();

    expect($pending->fresh()->status)->toBe(CertificateRequestStatus::Cancelled)
        ->and($pending->fresh()->cancelled_at)->not->toBeNull()
        ->and($ready->fresh()->status)->toBe(CertificateRequestStatus::Ready);
});

test('a member cannot cancel someone else\'s request', function () {
    $request = CertificateRequest::factory()->create();

    $this->actingAs($this->account)->delete(route('portal.certificates.destroy', $request))->assertForbidden();
});

test('certificate pages need an account linked to a member', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('portal.certificates.index'))
        ->assertRedirect(route('portal.dashboard'));
});

// The office

test('the office queue lists waiting requests, the oldest first', function () {
    $newer = CertificateRequest::factory()->create(['created_at' => now()->subDay()]);
    $older = CertificateRequest::factory()->create(['created_at' => now()->subWeek()]);
    CertificateRequest::factory()->ready()->create();

    $this->actingAs(certificateClerk())
        ->get(route('admin.certificate-requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sacraments/certificate-requests/Index')
            ->where('status', 'pending')
            ->has('requests.data', 2)
            ->where('requests.data.0.id', $older->id)
            ->where('requests.data.1.id', $newer->id)
            ->where('requests.data.0.canHandle', true)
            ->where('counts', ['pending' => 2, 'ready' => 1]));
});

test('a clerk links the register entry, which joins the member when it had none', function () {
    $request = CertificateRequest::factory()->create();
    $entry = SacramentRecord::factory()->ofType(SacramentType::Baptism)->create(['member_id' => null]);

    $this->actingAs(certificateClerk())
        ->put(route('admin.certificate-requests.link', $request), ['sacrament_record_id' => $entry->id])
        ->assertSessionHasNoErrors();

    expect($request->fresh()->sacrament_record_id)->toBe($entry->id)
        ->and($entry->fresh()->member_id)->toBe($request->member_id);
});

test('the linked entry must be the right sacrament and not another member\'s', function (Closure $entry, string $message) {
    $request = CertificateRequest::factory()->create();

    $this->actingAs(certificateClerk())
        ->put(route('admin.certificate-requests.link', $request), ['sacrament_record_id' => $entry()->id])
        ->assertSessionHasErrors(['sacrament_record_id' => $message]);

    expect($request->fresh()->sacrament_record_id)->toBeNull();
})->with([
    'another sacrament' => [fn () => SacramentRecord::factory()->ofType(SacramentType::Confirmation)->create(['member_id' => null]), 'Choose a baptism entry.'],
    'another member\'s entry' => [fn () => SacramentRecord::factory()->ofType(SacramentType::Baptism)->forMember(Member::factory()->create())->create(), 'That entry is for another member.'],
]);

test('marking a certificate ready emails the member who asked', function () {
    Notification::fake();
    $request = CertificateRequest::factory()->forRecord(SacramentRecord::factory()->ofType(SacramentType::Baptism)->forMember(Member::factory()->create())->create())->create();
    $clerk = certificateClerk();

    $this->actingAs($clerk)->post(route('admin.certificate-requests.ready', $request))->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe(CertificateRequestStatus::Ready)
        ->and($request->ready_at)->not->toBeNull()
        ->and($request->handled_by)->toBe($clerk->id);
    Notification::assertSentTo($request->requester, CertificateReady::class, fn (CertificateReady $notification) => $notification->request->is($request));
});

test('a certificate cannot be ready before its register entry is found', function () {
    Notification::fake();
    $request = CertificateRequest::factory()->create();

    $this->actingAs(certificateClerk())
        ->post(route('admin.certificate-requests.ready', $request))
        ->assertSessionHasErrors(['request' => 'Find the register entry before issuing the certificate.']);

    expect($request->fresh()->status)->toBe(CertificateRequestStatus::Pending);
    Notification::assertNothingSent();
});

test('a ready certificate is marked collected, and only a ready one', function () {
    $ready = CertificateRequest::factory()->ready()->create();
    $pending = CertificateRequest::factory()->create();
    $clerk = certificateClerk();

    $this->actingAs($clerk)->post(route('admin.certificate-requests.collected', $ready))->assertSessionHasNoErrors();
    $this->actingAs($clerk)->post(route('admin.certificate-requests.collected', $pending))
        ->assertSessionHasErrors(['request' => 'Only a certificate that is ready can be collected.']);

    expect($ready->fresh()->status)->toBe(CertificateRequestStatus::Collected)
        ->and($ready->fresh()->collected_at)->not->toBeNull()
        ->and($pending->fresh()->status)->toBe(CertificateRequestStatus::Pending);
});

test('declining a request tells the member why', function () {
    Notification::fake();
    $request = CertificateRequest::factory()->create();

    $this->actingAs(certificateClerk())
        ->post(route('admin.certificate-requests.decline', $request), ['reason' => 'We could not find this baptism. Please ask St. Mary, Enugu.'])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe(CertificateRequestStatus::Declined)
        ->and($request->decline_reason)->toBe('We could not find this baptism. Please ask St. Mary, Enugu.');
    Notification::assertSentTo($request->requester, CertificateRequestDeclined::class);
});

test('declining needs a reason', function () {
    $request = CertificateRequest::factory()->create();

    $this->actingAs(certificateClerk())
        ->post(route('admin.certificate-requests.decline', $request), ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'The reason field is required.']);
});

test('staff do not handle their own requests or closed ones', function (Closure $request) {
    $clerk = certificateClerk();

    $this->actingAs($clerk)
        ->post(route('admin.certificate-requests.ready', $request($clerk)))
        ->assertForbidden();
})->with([
    'one they sent' => [fn (User $clerk) => CertificateRequest::factory()->create(['requested_by' => $clerk->id])],
    'one for their own member record' => [fn (User $clerk) => CertificateRequest::factory()->create(['member_id' => Member::factory()->withAccount($clerk)->create()->id])],
    'a closed one' => [fn () => CertificateRequest::factory()->create(['status' => CertificateRequestStatus::Collected])],
]);

test('the entry search finds register entries of one sacrament', function () {
    $baptism = SacramentRecord::factory()->ofType(SacramentType::Baptism)->create(['person_name' => 'Chiamaka Okeke']);
    SacramentRecord::factory()->ofType(SacramentType::Confirmation)->create(['person_name' => 'Chiamaka Okeke']);
    SacramentRecord::factory()->ofType(SacramentType::Baptism)->create(['person_name' => 'Emeka Obi']);

    $this->actingAs(certificateClerk())
        ->getJson(route('admin.lookup.sacraments', ['type' => 'baptism', 'q' => 'chiamaka']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $baptism->id);
});

test('the dashboard counts waiting certificate requests for those who handle them', function () {
    CertificateRequest::factory()->count(2)->create();
    CertificateRequest::factory()->ready()->create();

    $this->actingAs(certificateClerk())->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('stats.pendingCertificateRequests', 2));

    $this->actingAs(User::factory()->withPermissions(Permission::SacramentsView)->create())->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('stats.pendingCertificateRequests', null));
});
