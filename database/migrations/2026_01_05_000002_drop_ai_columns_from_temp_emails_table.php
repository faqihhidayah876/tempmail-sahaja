<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $cols = [];
        if (Schema::hasColumn('temp_emails', 'ai_summary')) {
            $cols[] = 'ai_summary';
        }
        if (Schema::hasColumn('temp_emails', 'phishing_score')) {
            $cols[] = 'phishing_score';
        }

        if (! empty($cols)) {
            Schema::table('temp_emails', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }

    public function down(): void
    {
        Schema::table('temp_emails', function (Blueprint $table) {
            if (! Schema::hasColumn('temp_emails', 'phishing_score')) {
                $table->unsignedInteger('phishing_score')->nullable()->after('size_kb');
            }
            if (! Schema::hasColumn('temp_emails', 'ai_summary')) {
                $table->text('ai_summary')->nullable()->after('phishing_score');
            }
        });
    }
};

