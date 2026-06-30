<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('jenis_laporan', 40);

            $table->unsignedSmallInteger(
                'periode_hari'
            );

            $table->date('periode_awal');
            $table->date('periode_akhir');

            /*
             * Menyimpan angka faktual yang dihitung Laravel.
             */
            $table->json('data_ringkasan');

            /*
             * Menyimpan narasi hasil Gemini.
             */
            $table->longText('hasil_ai');

            $table->string('model', 100)
                ->nullable();

            $table->timestamps();

            $table->index('jenis_laporan');
            $table->index('periode_awal');
            $table->index('periode_akhir');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_reports');
    }
};
