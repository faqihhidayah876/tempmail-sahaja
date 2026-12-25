<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lookup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45);
            $table->string('address', 128);
            $table->boolean('found')->default(false);
            $table->timestamps();

            $table->index(['ip', 'created_at']);
            $table->index(['address', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lookup_logs');
    }
};

