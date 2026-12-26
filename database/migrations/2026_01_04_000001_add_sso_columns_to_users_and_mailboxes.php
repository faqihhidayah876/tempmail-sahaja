<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('provider', 32)->nullable()->after('is_admin');
            $table->string('provider_user_id', 64)->nullable()->after('provider');
            $table->string('username', 64)->nullable()->after('provider_user_id');
            $table->string('sahaja_email', 191)->nullable()->after('username');
            $table->string('avatar', 500)->nullable()->after('sahaja_email');
            $table->text('access_token')->nullable()->after('avatar');
            $table->text('refresh_token')->nullable()->after('access_token');
            $table->timestamp('token_expires_at')->nullable()->after('refresh_token');

            $table->unique(['provider', 'provider_user_id'], 'users_provider_user_unique');
        });

        Schema::table('mailboxes', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('mailboxes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_provider_user_unique');
            $table->dropColumn([
                'provider',
                'provider_user_id',
                'username',
                'sahaja_email',
                'avatar',
                'access_token',
                'refresh_token',
                'token_expires_at',
            ]);
        });
    }
};

