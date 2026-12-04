<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

/**
 * The one place that honours an account's "send emails" switch (`users.receives_emails`, the user, 5 Dec 2026).
 *
 * Laravel fires MessageSending just before any email leaves, queued ones included (in the worker, at send time), and
 * cancels the send when a listener returns false. Every email in the API goes through here: password resets, account
 * emails, staff order alerts, messages to customers. A recipient whose account has emails switched off is dropped;
 * with nobody left, nothing is sent. An address with no account (or with emails on) is untouched.
 *
 * Why: an address that does not exist bounces, and bounces cost the sender (MailDog locked the mailbox in Nov 2026).
 */
class SkipMutedRecipients
{
    /** Null lets the email go (other listeners still run); false cancels it. */
    public function handle(MessageSending $event): ?bool
    {
        $to = $event->message->getTo();
        if ($to === []) {
            return null;
        }

        $muted = User::query()
            ->whereIn('email', array_map(fn (Address $a) => $a->getAddress(), $to))
            ->where('receives_emails', false)
            ->pluck('email')
            ->map(fn (string $email) => strtolower($email))
            ->all();

        if ($muted === []) {
            return null;
        }

        $keep = array_values(array_filter($to, fn (Address $a) => ! in_array(strtolower($a->getAddress()), $muted, true)));
        Log::info('Email not sent to accounts with emails switched off', ['to' => $muted, 'subject' => $event->message->getSubject()]);

        if ($keep === []) {
            return false;
        }

        $event->message->to(...$keep);

        return null;
    }
}
