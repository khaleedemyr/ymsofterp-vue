<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_outlet_sync_keys', function (Blueprint $table) {
            $table->id();
            $table->string('kode_outlet', 32)->unique();
            $table->string('api_key_hash')->nullable();
            $table->string('key_hint', 8)->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamp('generated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('enabled');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_outlet_sync_keys');
    }
};
