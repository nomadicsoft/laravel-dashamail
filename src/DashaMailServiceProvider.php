<?php

namespace NomadicSoft\LaravelDashaMail;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class DashaMailServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Mail::extend('dashamail', function (array $config) {
            $apiKey = $config['api_key'] ?? config('services.dashamail.api_key');

            if (empty($apiKey)) {
                throw new \InvalidArgumentException(
                    'DashaMail API key is not configured. Set DASHAMAIL_API_KEY in your .env, '
                    . 'or add api_key to the dashamail mailer in config/mail.php.'
                );
            }

            return new DashaMailTransport($apiKey);
        });
    }
}
