<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nomor RWS yang diinput user saat menerima barang di Retail Food.
     */
    public function up(): void
    {
        if (! Schema::hasTable('retail_food') || Schema::hasColumn('retail_food', 'rws_number')) {
            return;
        }

        Schema::table('retail_food', function (Blueprint $table) {
            $table->string('rws_number', 255)->nullable()->after('supplier_id');
            $table->index('rws_number');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('retail_food') || ! Schema::hasColumn('retail_food', 'rws_number')) {
            return;
        }

        Schema::table('retail_food', function (Blueprint $table) {
            $table->dropIndex(['rws_number']);
            $table->dropColumn('rws_number');
        });
    }
};
