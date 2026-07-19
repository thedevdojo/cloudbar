<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('environments', function (Blueprint $table) {
            $table->string('primary_domain')->nullable()->after('vanity_domain');
            $table->timestamp('domains_synced_at')->nullable()->after('deep_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('environments', function (Blueprint $table) {
            $table->dropColumn(['primary_domain', 'domains_synced_at']);
        });
    }
};
