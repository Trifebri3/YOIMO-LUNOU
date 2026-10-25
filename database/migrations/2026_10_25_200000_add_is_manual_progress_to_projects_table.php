<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('is_manual_progress')->default(false)->after('progress_percentage');
        });

        // Pastikan seluruh proyek yang sudah ada memiliki share_token
        $projects = DB::table('projects')->whereNull('share_token')->get();
        foreach ($projects as $project) {
            DB::table('projects')->where('id', $project->id)->update([
                'share_token' => Str::random(32),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('is_manual_progress');
        });
    }
};
