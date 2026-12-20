<?php

use App\Enums\ClergyRole;
use App\Enums\Gender;
use App\Enums\Permission;
use App\Enums\SacramentType;
use App\Enums\SponsorRole;
use App\Models\ClergyAssignment;
use App\Models\MarriageApplication;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Models\User;
use Illuminate\Support\Facades\View;

/**
 * Capture the HTML of a certificate view as it is handed to the PDF renderer.
 */
function captureCertificate(string $view = 'pdf.sacraments.certificate'): Closure
{
    $html = null;

    View::composer($view, function ($view) use (&$html): void {
        $html = fn () => $view->render();
    });

    return function () use (&$html, $view): string {
        expect($html)->not->toBeNull("The {$view} view was not rendered.");

        return $html();
    };
}

function captureMarriageCertificate(): Closure
{
    return captureCertificate('pdf.sacraments.marriage-certificate');
}

function registerViewer(): User
{
    return User::factory()->withPermissions(Permission::SacramentsView)->create();
}

test('a marriage certificate is issued from the register entry of a wedding held here', function () {
    $this->travelTo('2026-11-19');
    $record = SacramentRecord::factory()->ofType(SacramentType::Matrimony)->create([
        'person_name' => 'Chidi Okeke',
        'gender' => Gender::Male,
        'spouse_name' => 'Ngozi Eze',
        'received_on' => '2026-10-31',
        'minister' => 'Rev. Fr. Michael Eze',
        'register_book' => '2',
        'register_page' => '41',
        'entry_no' => '815',
    ]);
    $record->sponsors()->createMany([
        ['name' => 'Paul Nnaji', 'role' => SponsorRole::Witness],
        ['name' => 'Grace Obi', 'role' => SponsorRole::Witness],
    ]);
    MarriageApplication::factory()->cleared()->create([
        'matrimony_record_id' => $record->id,
        'groom_father_name' => 'Emeka Okeke',
        'groom_mother_name' => 'Ada Okeke',
        'bride_father_name' => 'Uche Eze',
        'bride_parish' => 'Holy Ghost Cathedral, Enugu',
    ]);
    ClergyAssignment::factory()->create(['name' => 'Rev. Fr. Paul Obi', 'role' => ClergyRole::ParishPriest]);
    $html = captureMarriageCertificate();

    $this->actingAs(registerViewer())
        ->get(route('admin.sacraments.certificate', $record))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', "inline; filename=certificate-of-marriage-{$record->id}.pdf");

    expect($html())
        ->toContain('Certificate of Marriage')
        ->toMatch('/Husband<\/th>\s*<td>\s*Chidi Okeke\s*<br>son of Emeka Okeke and Ada Okeke/')
        ->toMatch('/Wife<\/th>\s*<td>\s*Ngozi Eze\s*<br>daughter of Uche Eze\s*<br>Parish: Holy Ghost Cathedral, Enugu/')
        ->toContain('united in Holy Matrimony on 31 October 2026')
        ->toContain('Rev. Fr. Michael Eze')
        ->toContain('Paul Nnaji and Grace Obi')
        ->toContain('Book 2, page 41, entry 815')
        ->toContain('Issued 19 November 2026')
        ->toContain('Rev. Fr. Paul Obi');
});

test('a wedding written in the register for the bride and held elsewhere is certified as such', function () {
    $record = SacramentRecord::factory()->ofType(SacramentType::Matrimony)->elsewhere('Holy Trinity, Lagos')->create([
        'person_name' => 'Ngozi Eze',
        'gender' => Gender::Female,
        'spouse_name' => 'Chidi Okeke',
    ]);
    $html = captureMarriageCertificate();

    $this->actingAs(registerViewer())->get(route('admin.sacraments.certificate', $record))->assertOk();

    expect($html())
        ->toMatch('/Husband<\/th>\s*<td>\s*Chidi Okeke\s*<\/td>/')
        ->toMatch('/Wife<\/th>\s*<td>\s*Ngozi Eze\s*<\/td>/')
        ->toMatch('/Place<\/th>\s*<td>Holy Trinity, Lagos<\/td>/');
});

test('a baptismal certificate names the parents and godparents', function () {
    $this->travelTo('2026-11-28');
    $record = SacramentRecord::factory()->ofType(SacramentType::Baptism)->create([
        'person_name' => 'Chiamaka Okeke',
        'gender' => Gender::Female,
        'date_of_birth' => '2026-01-04',
        'received_on' => '2026-02-15',
        'father_name' => 'Chidi Okeke',
        'mother_name' => 'Ngozi Okeke',
        'minister' => 'Rev. Fr. Michael Eze',
        'register_book' => '7',
        'register_page' => '12',
        'entry_no' => '2210',
    ]);
    $record->sponsors()->createMany([
        ['name' => 'Paul Nnaji', 'role' => SponsorRole::Godfather],
        ['name' => 'Grace Obi', 'role' => SponsorRole::Godmother],
    ]);
    $html = captureCertificate();

    $this->actingAs(registerViewer())
        ->get(route('admin.sacraments.certificate', $record))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', "inline; filename=certificate-of-baptism-{$record->id}.pdf");

    expect($html())
        ->toContain('Certificate of Baptism')
        ->toContain('according to the baptismal register')
        ->toContain('Chiamaka Okeke was baptised on 15 February 2026')
        ->toMatch('/Date of birth<\/th>\s*<td>4 January 2026<\/td>/')
        ->toContain('Daughter of Chidi Okeke and Ngozi Okeke')
        ->toMatch('/Minister of baptism<\/th>\s*<td>Rev. Fr. Michael Eze<\/td>/')
        ->toMatch('/Godfather<\/th>\s*<td>Paul Nnaji<\/td>/')
        ->toMatch('/Godmother<\/th>\s*<td>Grace Obi<\/td>/')
        ->toContain('Book 7, page 12, entry 2210')
        ->toContain('Issued 28 November 2026')
        ->not->toContain('Notations');
});

test('a baptismal certificate notes the member\'s later sacraments', function () {
    $member = Member::factory()->create();
    $baptism = SacramentRecord::factory()->ofType(SacramentType::Baptism)->forMember($member)->create(['received_on' => '1995-03-12']);
    SacramentRecord::factory()->ofType(SacramentType::Confirmation)->forMember($member)->create(['received_on' => '2008-06-01']);
    SacramentRecord::factory()->ofType(SacramentType::Matrimony)->forMember($member)->elsewhere('Holy Trinity, Lagos')->create([
        'received_on' => '2024-12-20',
        'spouse_name' => 'Ifeanyi Nwosu',
    ]);
    SacramentRecord::factory()->ofType(SacramentType::FirstHolyCommunion)->forMember($member)->create(['received_on' => '2003-05-18']);
    $html = captureCertificate();

    $this->actingAs(registerViewer())->get(route('admin.sacraments.certificate', $baptism))->assertOk();

    expect($html())
        ->toContain('Notations')
        ->toMatch('/Confirmation<\/th>\s*<td>\s*1 June 2008, /')
        ->toMatch('/Matrimony<\/th>\s*<td>\s*20 December 2024, Holy Trinity, Lagos\s*<br>to Ifeanyi Nwosu/')
        ->not->toContain('First Holy Communion</th>');
});

test('a confirmation certificate gives the confirmation name and sponsor', function () {
    $record = SacramentRecord::factory()->ofType(SacramentType::Confirmation)->create([
        'person_name' => 'Emeka Obi',
        'gender' => Gender::Male,
        'received_on' => '2026-08-09',
        'father_name' => 'John Obi',
        'mother_name' => null,
        'minister' => 'Most Rev. Callistus Onaga',
        'details' => ['confirmation_name' => 'Stephen'],
    ]);
    $record->sponsors()->create(['name' => 'Uche Nwankwo', 'role' => SponsorRole::Sponsor]);
    $html = captureCertificate();

    $this->actingAs(registerViewer())->get(route('admin.sacraments.certificate', $record))
        ->assertOk()
        ->assertHeader('Content-Disposition', "inline; filename=certificate-of-confirmation-{$record->id}.pdf");

    expect($html())
        ->toContain('Emeka Obi was confirmed on 9 August 2026')
        ->toMatch('/Confirmation name<\/th>\s*<td>Stephen<\/td>/')
        ->toContain('Son of John Obi')
        ->toMatch('/<th>Minister<\/th>\s*<td>Most Rev. Callistus Onaga<\/td>/')
        ->toMatch('/Sponsor<\/th>\s*<td>Uche Nwankwo<\/td>/');
});

test('a first holy communion certificate is issued from the register', function () {
    $record = SacramentRecord::factory()->ofType(SacramentType::FirstHolyCommunion)->elsewhere('St. Joseph, Nsukka')->create([
        'person_name' => 'Ada Eze',
        'received_on' => '2026-05-24',
    ]);
    $html = captureCertificate();

    $this->actingAs(registerViewer())->get(route('admin.sacraments.certificate', $record))
        ->assertOk()
        ->assertHeader('Content-Disposition', "inline; filename=certificate-of-first-holy-communion-{$record->id}.pdf");

    expect($html())
        ->toContain('Ada Eze received First Holy Communion on 24 May 2026')
        ->toMatch('/Place<\/th>\s*<td>St. Joseph, Nsukka<\/td>/');
});

test('no certificate is issued for holy orders or the anointing of the sick', function (SacramentType $type) {
    $record = SacramentRecord::factory()->ofType($type)->create();

    $this->actingAs(registerViewer())->get(route('admin.sacraments.certificate', $record))->assertNotFound();
})->with([SacramentType::HolyOrders, SacramentType::AnointingOfTheSick]);

test('a certificate needs permission to view the register', function () {
    $record = SacramentRecord::factory()->ofType(SacramentType::Baptism)->create();

    $this->actingAs(User::factory()->create())->get(route('admin.sacraments.certificate', $record))->assertForbidden();
});
