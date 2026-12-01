<?php

namespace App\Services;

use App\Mail\ContactRequestMail;
use Illuminate\Support\Facades\Mail;

class ContactRequestService
{
    /**
     * @param  array{name:string, phone:?string, email:string, message:string}  $contact
     */
    public function send(array $contact): void
    {
        Mail::to((string) config('mail.contact_recipient'))->send(new ContactRequestMail(
            name: $contact['name'],
            phone: $contact['phone'],
            email: $contact['email'],
            message: $contact['message'],
        ));
    }
}
