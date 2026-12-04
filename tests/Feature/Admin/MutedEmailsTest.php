<?php

namespace Tests\Feature\Admin;

use App\Mail\ViewMail;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

/**
 * An account's "send emails" switch (users.receives_emails, App\Mail\SkipMutedRecipients). The array mailer is real
 * sending, so MessageSending fires as in production (Mail::fake would skip it). Each test fails without the listener.
 */
class MutedEmailsTest extends AdminTestCase
{
    /** Creating an account sends it a welcome email: start counting from here. */
    private function clearOutbox(): void
    {
        Mail::mailer('array')->getSymfonyTransport()->flush();
    }

    private function sent(): array
    {
        return collect(Mail::mailer('array')->getSymfonyTransport()->messages())
            ->map(fn ($m) => collect($m->getOriginalMessage()->getTo())->map->getAddress()->all())
            ->all();
    }

    public function test_an_account_with_emails_off_gets_none_and_others_still_do(): void
    {
        $placeholder = $this->admin(['email' => 'johndoe@gmail.com', 'receives_emails' => false]);
        $real = $this->admin(['email' => 'boss@elevatepesa.com']);
        $this->clearOutbox();

        Mail::to($placeholder->email)->send(new ViewMail('emails.generalNotification', ['notificationMessage' => 'Hi'], 'Order alert'));
        Mail::to($real->email)->send(new ViewMail('emails.generalNotification', ['notificationMessage' => 'Hi'], 'Order alert'));
        Mail::to('someone-without-an-account@example.com')->send(new ViewMail('emails.generalNotification', ['notificationMessage' => 'Hi'], 'Hello'));

        $this->assertSame([['boss@elevatepesa.com'], ['someone-without-an-account@example.com']], $this->sent());
    }

    public function test_a_muted_recipient_is_dropped_from_an_email_to_several(): void
    {
        $this->customer(['email' => 'made-up@gmail.com', 'receives_emails' => false]);
        $this->customer(['email' => 'real@gmail.com']);
        $this->clearOutbox();

        Mail::to(['made-up@gmail.com', 'real@gmail.com'])->send(new ViewMail('emails.generalNotification', ['notificationMessage' => 'Hi'], 'Weekend'));

        $this->assertSame([['real@gmail.com']], $this->sent());
    }

    public function test_the_welcome_email_to_a_muted_new_account_is_dropped_too(): void
    {
        $this->customer(['email' => 'made-up@gmail.com', 'receives_emails' => false]);
        $this->customer(['email' => 'real@gmail.com']);

        $this->assertSame([['real@gmail.com']], $this->sent());
    }

    public function test_staff_switch_it_off_from_the_account_form_and_it_is_on_by_default(): void
    {
        $customer = $this->customer(['email' => 'asimwe1@gmail.com']);
        Sanctum::actingAs($this->admin());

        $this->post("/api/admin/users/{$customer->id}", [
            'name' => $customer->name, 'email' => $customer->email, 'status' => 'active', 'role' => 'Customer', 'receives_emails' => '0',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.receives_emails', false);

        $this->assertFalse($customer->fresh()->receives_emails);
        $this->assertTrue($this->customer()->fresh()->receives_emails, 'on by default');
    }
}
