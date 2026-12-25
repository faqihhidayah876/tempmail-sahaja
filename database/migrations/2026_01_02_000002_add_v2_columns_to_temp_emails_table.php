<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('temp_emails', function (Blueprint $table) {
            $table->string('thread_id', 64)->nullable()->after('subject')->index();
            $table->string('otp_code', 16)->nullable()->after('thread_id')->index();
            $table->string('label', 32)->nullable()->default('inbox')->after('otp_code');
            $table->text('attachments_meta')->nullable()->after('body_text');
            $table->unsignedInteger('phishing_score')->nullable()->after('size_kb');
            $table->text('ai_summary')->nullable()->after('phishing_score');
            $table->boolean('is_internal')->default(false)->after('is_admin_message');

            $table->index(['mailbox_id', 'label', 'is_deleted', 'received_at'], 'temp_emails_mailbox_label_del_rec_idx');
        });
    }

    public function down(): void
    {
        Schema::table('temp_emails', function (Blueprint $table) {
            $table->dropIndex('temp_emails_mailbox_label_del_rec_idx');
            $table->dropColumn([
                'thread_id',
                'otp_code',
                'label',
                'attachments_meta',
                'phishing_score',
                'ai_summary',
                'is_internal',
            ]);
        });
    }
};

