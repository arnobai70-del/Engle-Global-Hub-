<?php

namespace App\Notifications;

use App\Models\Agent;
use App\Services\SettingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Tells the team about a new B2B partner application, and the partner when it is approved.
 */
class PartnerApplicationUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Agent $agent, public bool $forStaff)
    {
        $this->afterCommit();
    }

    public static function received(Agent $agent): void
    {
        $inbox = trim((string) app(SettingService::class)->get('contact', 'email')) ?: (string) config('mail.from.address');
        if (filter_var($inbox, FILTER_VALIDATE_EMAIL) !== false) {
            NotificationFacade::route('mail', $inbox)->notify(new self($agent, forStaff: true));
        }
    }

    public static function approved(Agent $agent): void
    {
        NotificationFacade::route('mail', $agent->email)->notify(new self($agent, forStaff: false));
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->forStaff) {
            return (new MailMessage)
                ->subject('New partner application: '.($this->agent->company_name ?? $this->agent->name))
                ->line('A company applied to become a business partner. It has no access until you approve it.')
                ->action('Open the application', route('admin.agents.show', $this->agent));
        }

        return (new MailMessage)
            ->subject('Your partner application is approved / আপনার পার্টনার আবেদন অনুমোদিত হয়েছে')
            ->greeting('Hello '.$this->agent->name.',')
            ->line('Your partner application is approved. Sign in with this email address to open the partner portal.')
            ->line('আপনার পার্টনার আবেদন অনুমোদিত হয়েছে। এই ইমেইল দিয়ে লগইন করে পার্টনার পোর্টাল খুলুন।')
            ->action('Open the partner portal', route('agent.index'));
    }
}
