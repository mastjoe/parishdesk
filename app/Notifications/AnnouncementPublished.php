<?php

namespace App\Notifications;

use App\Enums\AnnouncementPriority;
use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\ParishSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Brings a parish announcement to a member by email.
 */
class AnnouncementPublished extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Announcement $announcement,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Skip emails still in the queue once the office takes the
     * announcement back.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return ! $this->announcement->trashed() && $this->announcement->status() === AnnouncementStatus::Published;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $urgent = $this->announcement->priority === AnnouncementPriority::Urgent;
        $attachments = $this->announcement->getMedia('attachments')->count();

        return (new MailMessage)
            ->subject($urgent ? __('Urgent: :title', ['title' => $this->announcement->title]) : $this->announcement->title)
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            // A mail line drops line breaks, so each line of the text is its own.
            ->lines(array_filter(array_map('trim', preg_split('/\R/', $this->announcement->body) ?: [])))
            ->when($attachments > 0, fn (MailMessage $mail) => $mail->line(trans_choice('There is :count file attached to it in the portal.|There are :count files attached to it in the portal.', $attachments)))
            ->action(__('Open in the portal'), route('portal.announcements.show', $this->announcement))
            ->salutation(ParishSetting::current()->name);
    }
}
