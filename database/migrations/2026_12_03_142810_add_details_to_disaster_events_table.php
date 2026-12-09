<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('disaster_events', function (Blueprint $table) {
            $table->text('summary')->nullable()->after('waktu_kejadian');
            $table->string('severity', 50)->nullable()->after('summary');
            $table->string('source_url', 500)->nullable()->after('severity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disaster_events', function (Blueprint $table) {
            $table->dropColumn(['summary', 'severity', 'source_url']);
        });
    }
};
