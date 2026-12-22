<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_linkedin_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('linkedin_name')->nullable();
            $table->string('linkedin_profile_url')->nullable();
            $table->string('author_urn', 150)->nullable(); // e.g. urn:li:person:xxxx
            $table->text('access_token')->nullable(); // encrypted
            $table->string('client_id')->nullable();
            $table->text('client_secret')->nullable(); // encrypted
            $table->string('default_visibility', 30)->default('PUBLIC'); // PUBLIC, CONNECTIONS
            $table->boolean('is_connected')->default(false);
            $table->timestamp('connected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_linkedin_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode', 30)->default('quick_share'); // quick_share, direct_api
            $table->text('content');
            $table->string('share_url')->nullable();
            $table->string('visibility', 30)->default('PUBLIC');
            $table->string('status', 30)->default('published'); // published, draft, failed
            $table->string('external_post_id')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_linkedin_posts');
        Schema::dropIfExists('user_linkedin_accounts');
    }
};
