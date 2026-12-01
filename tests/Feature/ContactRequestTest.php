<?php

namespace Tests\Feature;

use App\Mail\ContactRequestMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_request_is_sent_to_the_clinic_email(): void
    {
        Mail::fake();
        config(['mail.contact_recipient' => 'hotro@mindguide.vn']);

        $response = $this->post(route('contact.send'), [
            'name' => 'Nguyen Van A',
            'phone' => '0912345678',
            'email' => 'customer@example.com',
            'message' => 'Toi muon duoc tu van ve goi dich vu phu hop.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        Mail::assertSent(ContactRequestMail::class, function (ContactRequestMail $mail): bool {
            return $mail->hasTo('hotro@mindguide.vn')
                && $mail->hasReplyTo('customer@example.com');
        });
    }
}
