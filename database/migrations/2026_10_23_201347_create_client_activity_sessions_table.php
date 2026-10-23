<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('client_activity_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('session_title');
            $table->string('activity_type')->default('Pengujian Sistem');
            $table->date('session_date')->nullable();
            $table->text('summary')->nullable();
            $table->string('status')->default('active'); // active, completed, archived
            $table->json('findings')->nullable();
            $table->json('todos')->nullable();
            $table->json('action_plans')->nullable();
            $table->json('approval_requests')->nullable();
            $table->json('client_tasks')->nullable();
            $table->json('client_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_activity_sessions');
    }
};
