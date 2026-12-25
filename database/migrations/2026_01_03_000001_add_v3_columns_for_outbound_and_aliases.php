<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mailboxes', function (Blueprint $table) {
            $table->text('aliases')->nullable()->after('prefix_alias');
        });

        Schema::table('temp_emails', function (Blueprint $table) {
            $table->boolean('is_sent')->default(false)->after('is_internal')->index();
            $table->string('delivery_status', 16)->default('received')->after('is_sent');
            $table->string('delivery_error', 500)->nullable()->after('delivery_status');

            $table->index(['mailbox_id', 'is_sent', 'is_deleted', 'received_at'], 'temp_emails_mailbox_sent_del_rec_idx');
        });
    }

    public function down(): void
    {
        Schema::table('mailboxes', function (Blueprint $table) {
            $table->dropColumn('aliases');
        });

        Schema::table('temp_emails', function (Blueprint $table) {
            $table->dropIndex('temp_emails_mailbox_sent_del_rec_idx');
            $table->dropColumn(['is_sent', 'delivery_status', 'delivery_error']);
        });
    }
};

