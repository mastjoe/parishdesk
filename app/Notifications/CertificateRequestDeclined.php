<?php

namespace App\Notifications;

use App\Models\CertificateRequest;
use App\Models\ParishSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the member who asked for a certificate why the office cannot issue it.
 */
class CertificateRequestDeclined extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public CertificateRequest $request,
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
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $certificate = strtolower((string) $this->request->sacrament_type->certificateTitle());

        return (new MailMessage)
            ->subject(__('About your request for a :certificate', ['certificate' => $certificate]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The :parish parish office could not issue the :certificate for :member (request :number).', [
                'parish' => ParishSetting::current()->name,
                'certificate' => $certificate,
                'member' => $this->request->member->full_name,
                'number' => $this->request->request_no,
            ]))
            ->line(__('The office said: :reason', ['reason' => (string) $this->request->decline_reason]))
            ->action(__('See my requests'), route('portal.certificates.index'));
    }
}
