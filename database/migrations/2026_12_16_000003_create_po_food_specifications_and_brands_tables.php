<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('po_food_specifications')) {
            Schema::create('po_food_specifications', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255)->unique();
                $table->unsignedInteger('usage_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('po_food_brands')) {
            Schema::create('po_food_brands', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->unsignedInteger('usage_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // Backfill dari data PO yang sudah ada.
        if (Schema::hasColumn('purchase_order_food_items', 'specification')) {
            $this->backfill('po_food_specifications', 'specification');
        }
        if (Schema::hasColumn('purchase_order_food_items', 'brand')) {
            $this->backfill('po_food_brands', 'brand');
        }
    }

    protected function backfill(string $table, string $column): void
    {
        $now = now();
        DB::table('purchase_order_food_items')
            ->select($column, DB::raw('COUNT(*) as total'))
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->groupBy($column)
            ->orderBy($column)
            ->get()
            ->chunk(500)
            ->each(function ($chunk) use ($table, $column, $now) {
                $seen = [];
                $rows = [];
                foreach ($chunk as $r) {
                    $name = trim((string) $r->{$column});
                    $key = mb_strtolower($name);
                    if ($name === '' || isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $rows[] = [
                        'name' => $name,
                        'usage_count' => (int) $r->total,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if ($rows) {
                    DB::table($table)->insertOrIgnore($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_food_brands');
        Schema::dropIfExists('po_food_specifications');
    }
};
