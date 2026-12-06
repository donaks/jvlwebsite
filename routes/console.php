<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send a sample inquiry email to SITE_NOTIFY_EMAIL to check the mail settings.
Artisan::command('inquiry:test-mail', function () {
    $to = array_filter(array_map('trim', explode(',', (string) config('site.notify_email'))));
    if (! $to) {
        $this->error('SITE_NOTIFY_EMAIL is empty in .env.');

        return 1;
    }

    $sample = new \App\Models\Inquiry([
        'name' => 'Test Customer',
        'phone' => '0917-000-0000',
        'email' => null,
        'address' => 'Poblacion, Tacurong City',
        'message' => 'This is a test email from the website.',
    ]);

    \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\NewInquiry($sample));
    $this->info('Test email sent to: '.implode(', ', $to).' (mailer: '.config('mail.default').')');
})->purpose('Send a test inquiry email to SITE_NOTIFY_EMAIL');
