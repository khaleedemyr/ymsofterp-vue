<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_food_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_order_food_items', 'specification')) {
                $table->string('specification', 255)->nullable()->after('unit_id');
            }
            if (!Schema::hasColumn('purchase_order_food_items', 'brand')) {
                $table->string('brand', 100)->nullable()->after('specification');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_food_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_order_food_items', 'brand')) {
                $table->dropColumn('brand');
            }
            if (Schema::hasColumn('purchase_order_food_items', 'specification')) {
                $table->dropColumn('specification');
            }
        });
    }
};
