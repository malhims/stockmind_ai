<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('nomor_transaksi', 40)
                ->unique();

            $table->string('jenis', 10);

            $table->string('alasan', 30);

            $table->unsignedInteger('jumlah');

            $table->unsignedInteger('stok_sebelum');

            $table->unsignedInteger('stok_sesudah');

            $table->dateTime('tanggal_transaksi');

            $table->text('keterangan')
                ->nullable();

            $table->timestamps();

            $table->index('jenis');
            $table->index('alasan');
            $table->index('tanggal_transaksi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
