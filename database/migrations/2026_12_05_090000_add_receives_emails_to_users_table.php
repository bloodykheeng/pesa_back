<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the system sends this account any email (the user, 5 Dec 2026).
 *
 * Emails to addresses that do not exist bounce, and bounces cost the sender: MailDog locked the mailbox after 8 of
 * 17 emails bounced in late Nov 2026 (staff order alerts to the seeded admin's placeholder johndoe@gmail.com, and
 * customers who signed up with made-up addresses). Switched off, an account gets no email at all
 * (App\Mail\SkipMutedRecipients drops it at send time); bell alerts in the dashboard and pushes in the app still
 * reach it. On by default, so nothing changes for anyone until a staff member turns it off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('receives_emails')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('receives_emails');
        });
    }
};
