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
            $table->string('external_id', 120)->nullable()->after('sumber_api');
            $table->unique(['sumber_api', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disaster_events', function (Blueprint $table) {
            $table->dropUnique(['sumber_api', 'external_id']);
            $table->dropColumn('external_id');
        });
    }
};
