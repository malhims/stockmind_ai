<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('stock_movement_id')
                ->nullable()
                ->constrained('stock_movements')
                ->nullOnDelete();

            $table->string('nomor_opname', 40)
                ->unique();

            $table->unsignedInteger('stok_sistem');

            $table->unsignedInteger('stok_fisik');

            $table->integer('selisih');

            $table->dateTime('tanggal_opname');

            $table->text('keterangan')
                ->nullable();

            $table->timestamps();

            $table->index('tanggal_opname');
            $table->index('selisih');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opnames');
    }
};
