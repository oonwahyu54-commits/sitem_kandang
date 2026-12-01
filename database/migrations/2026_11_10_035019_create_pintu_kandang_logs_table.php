<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pintu_kandang_logs', function (Blueprint $table) {
            $table->id();
            $table->string('status_pintu');  // TERBUKA / TERTUTUP
            $table->integer('pintu_sudut');  // 0 / 90
            $table->float('jarak_sensor');   // cm
            $table->string('kondisi_hewan'); // AMAN / TERHALANG
            $table->string('pemicu')->default('OTOMATIS'); // OTOMATIS / MANUAL
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pintu_kandang_logs');
    }
};
