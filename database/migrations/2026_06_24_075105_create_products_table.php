<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->string('kode_barang', 30)
                ->unique();

            $table->string('nama_barang', 150);

            $table->string('satuan', 30);

            $table->decimal('harga_beli', 15, 2)
                ->default(0);

            $table->decimal('harga_jual', 15, 2)
                ->default(0);

            $table->unsignedInteger('stok')
                ->default(0);

            $table->unsignedInteger('stok_minimum')
                ->default(0);

            $table->boolean('status')
                ->default(true);

            $table->timestamps();

            $table->index('nama_barang');
            $table->index('status');
            $table->index('stok');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
