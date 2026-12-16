<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_item_serials', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_item_serials', 'specification')) {
                $table->string('specification', 255)->nullable();
            }
            if (!Schema::hasColumn('inventory_item_serials', 'brand')) {
                $table->string('brand', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_item_serials', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_item_serials', 'brand')) {
                $table->dropColumn('brand');
            }
            if (Schema::hasColumn('inventory_item_serials', 'specification')) {
                $table->dropColumn('specification');
            }
        });
    }
};
