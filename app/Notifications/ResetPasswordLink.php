<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The "set a new password" email, with the barangay's name and logo. Sent when
 * an admin clicks Reset password in Users, or from Forgot password. With $invite it is
 * the welcome email for a new account (Users → Add User → Send an invite link).
 */
class ResetPasswordLink extends Notification
{
    /** @param string|null $sentBy  name of the admin who asked for it (null = the user asked) */
    public function __construct(public string $token, public ?string $sentBy = null, public bool $invite = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public static function urlFor(object $notifiable, string $token, bool $invite = false): string
    {
        return route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()] + ($invite ? ['invite' => 1] : []));
    }

    /** How long the link works, in words: "60 minutes", "7 days". */
    public static function lifetime(bool $invite = false): string
    {
        $min = (int) config('auth.passwords.' . ($invite ? 'invites' : config('auth.defaults.passwords')) . '.expire', 60);
        return $min >= 1440 && $min % 1440 === 0
            ? ($min / 1440) . ' ' . \Illuminate\Support\Str::plural('day', $min / 1440)
            : $min . ' ' . \Illuminate\Support\Str::plural('minute', $min);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $brgy  = Setting::instance();
        $bName = $brgy->barangay_name ? 'Barangay ' . preg_replace('/^barangay\s+/i', '', $brgy->barangay_name) : config('app.name');

        return (new MailMessage)
            ->subject(($this->invite ? 'Your new account' : 'Set a new password') . " · {$bName}")
            ->view('emails.reset-password', [
                'user'    => $notifiable,
                'url'     => self::urlFor($notifiable, $this->token, $this->invite),
                'lasts'   => self::lifetime($this->invite),
                'invite'  => $this->invite,
                'sentBy'  => $this->sentBy,
                'bName'   => $bName,
                'place'   => collect([$brgy->municipality, $brgy->province])->filter()->implode(', '),
                'logo'    => $brgy->logo ? asset('storage/' . preg_replace('#^public/#', '', $brgy->logo)) : null,
                'contact' => $brgy->contact,
                'email'   => $brgy->email,
            ]);
    }
}
