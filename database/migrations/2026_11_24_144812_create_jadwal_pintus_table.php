<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::create('jadwal_pintus', function (Blueprint $table) {
        $table->id();
        $table->string('waktu_buka')->default('06:00');
        $table->string('waktu_tutup')->default('18:00');
        $table->timestamps();
    });
}
};
