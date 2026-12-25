<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mailboxes', function (Blueprint $table) {
            $table->string('visibility', 16)->default('public')->after('lifespan')->index();
            $table->string('pin_hash', 255)->nullable()->after('visibility');
            $table->string('prefix_alias', 32)->nullable()->after('pin_hash');
            $table->string('telegram_chat_id', 32)->nullable()->after('prefix_alias')->index();
            $table->boolean('burn_after_read')->default(false)->after('telegram_chat_id');
            $table->unsignedInteger('extended_count')->default(0)->after('burn_after_read');
            $table->unsignedInteger('lookup_count')->default(0)->after('extended_count');
            $table->string('share_token', 64)->nullable()->unique()->after('lookup_count');
            $table->timestamp('share_expires_at')->nullable()->after('share_token');
        });
    }

    public function down(): void
    {
        Schema::table('mailboxes', function (Blueprint $table) {
            $table->dropColumn([
                'visibility',
                'pin_hash',
                'prefix_alias',
                'telegram_chat_id',
                'burn_after_read',
                'extended_count',
                'lookup_count',
                'share_token',
                'share_expires_at',
            ]);
        });
    }
};

