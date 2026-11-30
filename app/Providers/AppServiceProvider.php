<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Svenska mejltexter för inloggningsflödena
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage)
                ->subject('Bekräfta din e-postadress – BetterAim')
                ->greeting('Hej!')
                ->line('Klicka på knappen nedan för att bekräfta din e-postadress.')
                ->action('Bekräfta e-postadress', $url)
                ->line('Har du inte skapat något konto på BetterAim kan du bortse från det här mejlet.')
                ->salutation('Hälsningar, BetterAim');
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Återställ ditt lösenord – BetterAim')
                ->greeting('Hej!')
                ->line('Du får det här mejlet eftersom någon bett om att återställa lösenordet för ditt konto.')
                ->action('Välj nytt lösenord', $url)
                ->line("Länken gäller i $minutes minuter.")
                ->line('Har du inte bett om detta behöver du inte göra något.')
                ->salutation('Hälsningar, BetterAim');
        });
    }
}
