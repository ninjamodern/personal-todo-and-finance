<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('type', 20)->default('todo')->after('name');
            $table->index('type');
        });

        $now = now();
        $starterHabitCategories = [
            ['name' => 'Kesehatan', 'type' => 'habit', 'color' => '#10b981', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Ibadah', 'type' => 'habit', 'color' => '#8b5cf6', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pengembangan Diri', 'type' => 'habit', 'color' => '#0ea5e9', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Produktivitas', 'type' => 'habit', 'color' => '#f59e0b', 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('categories')->insert($starterHabitCategories);
    }

    public function down(): void
    {
        DB::table('categories')->where('type', 'habit')->delete();

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn('type');
        });
    }
};
