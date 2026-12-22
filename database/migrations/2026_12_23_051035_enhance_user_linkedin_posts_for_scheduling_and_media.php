<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_linkedin_posts', function (Blueprint $table) {
            $table->foreignId('project_task_id')->nullable()->after('project_id')->constrained('project_tasks')->nullOnDelete();
            $table->string('category', 80)->nullable()->after('mode');
            $table->text('raw_input')->nullable()->after('category');
            $table->string('media_path')->nullable()->after('share_url');
            $table->timestamp('scheduled_at')->nullable()->index()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('user_linkedin_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_task_id');
            $table->dropColumn(['category', 'raw_input', 'media_path', 'scheduled_at']);
        });
    }
};
