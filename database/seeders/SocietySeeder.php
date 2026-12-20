<?php

namespace Database\Seeders;

use App\Actions\Societies\ManageSocietyMembers;
use App\Actions\Societies\SaveLeadershipTerm;
use App\Actions\Societies\SaveSociety;
use App\Enums\Gender;
use App\Enums\SocietyCategory;
use App\Models\Member;
use App\Models\Society;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Sample societies with members and a few years of leadership history.
 * Cecilia Obi, who signs in to the portal as member@example.com, is the
 * current CWO President, so the leader's portal pages can be tried out.
 * Run it after PeopleSeeder.
 *
 * Re-running it adds nothing once there are societies.
 */
class SocietySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(SaveSociety $save, ManageSocietyMembers $members, SaveLeadershipTerm $terms): void
    {
        if (Society::query()->exists()) {
            return;
        }

        $adults = Member::query()->whereNotNull('date_of_birth')->where('date_of_birth', '<=', now()->subYears(18))->get();
        $women = $adults->where('gender', Gender::Female)->values();
        $men = $adults->where('gender', Gender::Male)->values();

        $societies = [
            ['Catholic Women Organisation', SocietyCategory::WomensOrganisation, 'St. Anne', 'Second Sunday of the month, after the 10am Mass', $women],
            ['Catholic Men Organisation', SocietyCategory::MensOrganisation, 'St. Joseph', 'First Sunday of the month, after the 8am Mass', $men],
            ['St. Cecilia Choir', SocietyCategory::Choir, 'St. Cecilia', 'Rehearsals on Thursdays and Saturdays, 5pm', $adults],
            ['Legion of Mary', SocietyCategory::PiousSociety, 'Our Lady', 'Wednesdays, 6pm in the parish hall', $adults],
            ['Parish Pastoral Council', SocietyCategory::Council, null, 'Last Saturday of the month, 11am', $adults],
        ];

        foreach ($societies as [$name, $category, $patron, $schedule, $people]) {
            /** @var Collection<int, Member> $people */
            $society = $save->create(['name' => $name, 'category' => $category, 'patron' => $patron, 'meeting_schedule' => $schedule]);

            $people->each(fn (Member $member) => $members->join($society, $member, now()->subYears(random_int(1, 8))->toImmutable()));

            $positions = $society->positions()->get();
            $holders = $people->shuffle()->values();

            if ($name === 'Catholic Women Organisation' && ($cecilia = $people->firstWhere('first_name', 'Cecilia')) !== null) {
                $holders = $holders->reject(fn (Member $member) => $member->is($cecilia))->prepend($cecilia)->values();
            }

            // A past president, handed over to today's.
            if ($holders->count() > 1) {
                $terms->appoint($positions[0], ['member_id' => $holders[1]->id, 'started_on' => now()->subYears(6)->startOfYear()->toImmutable(), 'ended_on' => null, 'elected_on' => null, 'notes' => null]);
            }

            foreach ($positions->take(3) as $index => $position) {
                if (isset($holders[$index])) {
                    $terms->appoint($position, ['member_id' => $holders[$index]->id, 'started_on' => now()->subYears(2)->startOfYear()->toImmutable(), 'ended_on' => null, 'elected_on' => now()->subYears(2)->startOfYear()->subWeeks(2)->toImmutable(), 'notes' => null]);
                }
            }
        }
    }
}
