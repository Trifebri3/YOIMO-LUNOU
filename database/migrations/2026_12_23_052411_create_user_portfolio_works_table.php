<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_portfolio_works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 60)->default('real_startup')->index(); // pencapaian, kampus_pro, real_startup, aktivitas_pro, social_impact, lainnya
            $table->string('title');
            $table->string('organization')->nullable();
            $table->string('role_title')->nullable();
            $table->text('description')->nullable();
            $table->text('impact_metrics')->nullable();
            $table->string('skills')->nullable();
            $table->string('demo_url')->nullable();
            $table->json('evidence_files')->nullable();
            $table->boolean('is_published_linkedin')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_portfolio_works');
    }
};
