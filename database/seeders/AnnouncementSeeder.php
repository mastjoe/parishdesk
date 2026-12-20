<?php

namespace Database\Seeders;

use App\Enums\AnnouncementPriority;
use App\Models\Announcement;
use App\Models\Society;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Sample announcements: one pinned, one urgent, one for the CWO (which
 * member@example.com belongs to), a scheduled one and a draft. None is
 * emailed. Run it after SocietySeeder.
 *
 * Re-running it adds nothing once there are announcements.
 */
class AnnouncementSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Announcement::query()->exists()) {
            return;
        }

        $author = User::query()->where('email', 'office@example.com')->first();
        $announcements = Announcement::factory()->state(['created_by' => $author?->id]);

        $announcements->create([
            'title' => 'Parish office hours',
            'body' => "The parish office is open from Tuesday to Saturday, 9am to 4pm.\n\nFor sick calls outside these hours, please ring the rectory.",
            'is_pinned' => true,
            'publish_at' => now()->subWeeks(2),
        ]);
        $announcements->create([
            'title' => 'Evening Mass moved to the parish hall',
            'body' => 'Repairs to the church roof continue this week. The weekday evening Mass will be celebrated in the parish hall until the work is done.',
            'priority' => AnnouncementPriority::Urgent,
            'publish_at' => now()->subDay(),
            'expires_at' => now()->addWeek(),
        ]);
        $announcements->scheduled()->create([
            'title' => 'Parish family picnic',
            'body' => 'Bring a dish to share and a mat to sit on. There will be games for the children.',
        ]);
        $announcements->draft()->create([
            'title' => 'Catechism classes',
            'body' => 'Registration for the new catechism year will open soon.',
        ]);

        $society = Society::query()->where('name', 'Catholic Women Organisation')->first();

        if ($society !== null) {
            $announcements->forSociety($society)->create([
                'title' => 'Levy and uniform reminder',
                'body' => 'Please see the Financial Secretary after the next meeting about the annual levy and the new uniform.',
                'priority' => AnnouncementPriority::Important,
                'publish_at' => now()->subDays(3),
            ]);
        }
    }
}
