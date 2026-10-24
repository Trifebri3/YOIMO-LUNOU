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
        Schema::create('personal_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('personal_agenda_id')->nullable()->constrained('personal_agendas')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type')->default('general'); // meeting, email, event, travel, note, qa, general
            $table->dateTime('remind_at');
            $table->integer('offset_minutes')->nullable(); // e.g. 30 for 30 min before, 1440 for H-1
            $table->boolean('is_completed')->default(false);
            $table->dateTime('completed_at')->nullable();
            $table->boolean('is_snoozed')->default(false);
            $table->dateTime('snoozed_until')->nullable();
            $table->string('priority')->default('normal'); // low, normal, high, urgent
            $table->string('action_url')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'remind_at', 'is_completed']);
            $table->index(['user_id', 'is_completed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_reminders');
    }
};
