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
        Schema::create('disaster_events', function (Blueprint $table) {
            $table->id();
            $table->string('sumber_api', 100)->index();
            $table->string('nama_bencana');
            $table->string('lokasi');
            $table->decimal('koordinat_lat', 10, 8);
            $table->decimal('koordinat_lng', 11, 8);
            $table->dateTime('waktu_kejadian')->index();
            $table->timestamps();

            $table->index(['koordinat_lat', 'koordinat_lng']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disaster_events');
    }
};
