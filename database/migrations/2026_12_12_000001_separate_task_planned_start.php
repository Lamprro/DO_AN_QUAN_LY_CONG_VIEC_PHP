<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dateTime('planned_start_at')->nullable();
        });

        // Only TODO unambiguously has no actual start. Preserve other historical timestamps.
        DB::table('tasks')->where('status', 'TODO')->whereNotNull('started_at')
            ->update(['planned_start_at' => DB::raw('started_at'), 'started_at' => null]);
    }

    public function down(): void
    {
        DB::table('tasks')->whereNull('started_at')->whereNotNull('planned_start_at')
            ->update(['started_at' => DB::raw('planned_start_at')]);
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn('planned_start_at'));
    }
};
