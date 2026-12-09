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
            if (! Schema::hasColumn('disaster_events', 'external_id')) {
                $table->string('external_id', 120)->nullable()->after('sumber_api');
            }

            if (! Schema::hasColumn('disaster_events', 'summary')) {
                $table->text('summary')->nullable()->after('waktu_kejadian');
            }

            if (! Schema::hasColumn('disaster_events', 'severity')) {
                $table->string('severity', 50)->nullable()->after('summary');
            }

            if (! Schema::hasColumn('disaster_events', 'source_url')) {
                $table->string('source_url', 500)->nullable()->after('severity');
            }

            $table->unique('external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disaster_events', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
        });
    }
};
