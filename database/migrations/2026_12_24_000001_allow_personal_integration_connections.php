<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Google Calendar belongs to a user, not to a workspace. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_connections', fn (Blueprint $table) => $table->uuid('workspace_id')->nullable()->change());
    }

    public function down(): void
    {
        DB::table('integration_connections')->whereNull('workspace_id')->delete();
        Schema::table('integration_connections', fn (Blueprint $table) => $table->uuid('workspace_id')->nullable(false)->change());
    }
};
