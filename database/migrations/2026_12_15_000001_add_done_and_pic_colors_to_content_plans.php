<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('content_plans', 'is_done')) {
                $table->boolean('is_done')->default(false)->after('workflow_status')->index();
            }
            if (! Schema::hasColumn('content_plans', 'done_at')) {
                $table->timestamp('done_at')->nullable()->after('is_done');
            }
            if (! Schema::hasColumn('content_plans', 'done_by')) {
                // Match users.id (INT UNSIGNED); no FK — legacy users table.
                $table->unsignedInteger('done_by')->nullable()->after('done_at')->index();
            }
        });

        if (! Schema::hasTable('content_plan_pic_colors')) {
            Schema::create('content_plan_pic_colors', function (Blueprint $table) {
                $table->id();
                // Match users.id (INT UNSIGNED); no FK — legacy users table.
                $table->unsignedInteger('user_id')->unique();
                $table->string('color', 7); // #RRGGBB
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_plan_pic_colors');

        Schema::table('content_plans', function (Blueprint $table) {
            if (Schema::hasColumn('content_plans', 'done_by')) {
                $table->dropColumn('done_by');
            }
            if (Schema::hasColumn('content_plans', 'done_at')) {
                $table->dropColumn('done_at');
            }
            if (Schema::hasColumn('content_plans', 'is_done')) {
                $table->dropColumn('is_done');
            }
        });
    }
};
