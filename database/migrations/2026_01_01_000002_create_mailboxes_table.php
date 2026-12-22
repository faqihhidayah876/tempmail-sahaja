<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mailboxes', function (Blueprint $table) {
            $table->id();
            $table->string('local_part', 32)->unique();
            $table->string('address', 128)->unique();
            $table->string('token', 64)->unique();
            $table->string('lifespan', 16);
            $table->timestamp('expires_at')->nullable()->index();
            $table->string('ip_created', 45)->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mailboxes');
    }
};

