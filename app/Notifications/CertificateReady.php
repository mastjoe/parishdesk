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
 * Tells the member who asked for a certificate that it is ready to collect.
 */
class CertificateReady extends Notification implements ShouldQueue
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
        $parish = ParishSetting::current();
        $certificate = (string) $this->request->sacrament_type->certificateTitle();

        return (new MailMessage)
            ->subject(__('Your :certificate is ready', ['certificate' => strtolower($certificate)]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The :certificate for :member is ready to collect from the :parish parish office.', [
                'certificate' => strtolower($certificate),
                'member' => $this->request->member->full_name,
                'parish' => $parish->name,
            ]))
            ->line(__('Please quote request number :number when you come.', ['number' => $this->request->request_no]))
            ->when($parish->address !== null, fn (MailMessage $mail) => $mail->line(__('Address: :address', ['address' => $parish->address])))
            ->when($parish->phone !== null, fn (MailMessage $mail) => $mail->line(__('Phone: :phone', ['phone' => $parish->phone])))
            ->action(__('See my requests'), route('portal.certificates.index'));
    }
}
