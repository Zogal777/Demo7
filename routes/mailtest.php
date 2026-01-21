<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

Route::get('/mailtest', function () {
    Mail::raw('SMTP WORKS', function ($message) {
        $message->to('test@example.com')
            ->subject('Mailtrap test');
    });

    return 'MAIL SENT (check Mailtrap Sandbox)';
});
