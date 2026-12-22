<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('temp_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mailbox_id')->constrained('mailboxes')->cascadeOnDelete();
            $table->string('sender_name', 255)->nullable();
            $table->string('sender_email', 255)->nullable();
            $table->string('recipient_email', 255);
            $table->string('subject', 500)->nullable();
            $table->longText('body_html')->nullable();
            $table->longText('body_text')->nullable();
            $table->unsignedInteger('size_kb')->default(0);
            $table->boolean('is_admin_message')->default(false);
            $table->boolean('is_read')->default(false);
            $table->boolean('is_starred')->default(false);
            $table->boolean('is_deleted')->default(false);
            $table->timestamp('deleted_at')->nullable()->index();
            $table->timestamp('received_at')->index();
            $table->timestamps();

            $table->index('mailbox_id');
            $table->index(['mailbox_id', 'is_deleted', 'received_at']);
            $table->index(['mailbox_id', 'is_starred', 'is_deleted']);
            $table->index(['mailbox_id', 'is_deleted', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temp_emails');
    }
};

