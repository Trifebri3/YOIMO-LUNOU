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
        Schema::create('personal_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('personal_agenda_id')->nullable()->constrained('personal_agendas')->nullOnDelete();
            $table->string('title');
            $table->longText('content');
            $table->string('category')->default('bebas'); // bebas, hasil_meeting, ide_spontan, qa, keputusan, jurnal
            $table->json('tags')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->string('color')->default('slate');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_pinned']);
            $table->index(['user_id', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_notes');
    }
};
