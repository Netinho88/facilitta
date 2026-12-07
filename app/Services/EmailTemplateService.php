<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

class EmailTemplateService
{
    public function sendSecurityEmail(string $to, string $name, string $subject, array $data = [])
    {
        Mail::send('emails.layout', $data, function ($m) use ($to, $name, $subject) {
            $m->to($to, $name)->subject($subject);
        });
    }
}
