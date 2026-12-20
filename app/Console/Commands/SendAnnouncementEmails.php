<?php

namespace App\Console\Commands;

use App\Actions\Announcements\EmailAnnouncements;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('announcements:send-emails')]
#[Description('Queue the emails of published announcements that have not been emailed yet')]
class SendAnnouncementEmails extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(EmailAnnouncements $email): int
    {
        $this->components->info(sprintf('Announcements emailed: %d.', $email->handle()));

        return self::SUCCESS;
    }
}
