<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connect_feature_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('role', 40)->default('team_member'); // feature_admin, project_officer, team_member, viewer
            $table->string('notify_whatsapp', 30)->nullable();
            $table->string('notify_email')->nullable();
            $table->boolean('can_create_reports')->default(true);
            $table->boolean('can_update_status')->default(false);
            $table->boolean('can_manage_contacts')->default(false);
            $table->boolean('can_view_reports')->default(true);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('connect_workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('source_type', 30)->default('independent'); // yoin_project, independent
            $table->foreignId('external_project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('status', 30)->default('active'); // active, archived
            $table->string('notify_whatsapp', 30)->nullable();
            $table->string('notify_email')->nullable();
            $table->json('notification_recipients')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30)->index();
            $table->string('email')->nullable();
            $table->string('role_label', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('prefer_whatsapp')->default(true);
            $table->boolean('prefer_email')->default(false);
            $table->string('quiet_hours_start', 10)->nullable();
            $table->string('quiet_hours_end', 10)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('connect_contacts')->nullOnDelete();
            $table->string('phone', 30)->index();
            $table->string('current_step', 60)->default('idle');
            $table->string('flow_type', 40)->nullable(); // consultation, revision, complaint, other
            $table->json('session_data')->nullable();
            $table->timestamp('last_interaction_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 30)->unique();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('connect_contacts')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name');
            $table->string('sender_phone', 30)->nullable()->index();
            $table->string('sender_email')->nullable();
            $table->string('project_name')->nullable();
            $table->string('type', 30)->default('revision'); // consultation, revision, complaint, other
            $table->string('work_section')->nullable();
            $table->text('description');
            $table->string('priority', 20)->default('Medium'); // Low, Medium, High, Urgent
            $table->string('status', 40)->default('Pending Review')->index(); // Pending Review, Reviewed, Revision Requested, In Progress, Completed, Rejected
            $table->date('deadline')->nullable()->index();
            $table->string('consultation_schedule')->nullable();
            $table->string('consultation_format', 60)->nullable();
            $table->string('source', 30)->default('dashboard'); // whatsapp_bot, dashboard
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('revision_id')->nullable()->constrained('connect_revisions')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assignee_name')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('To Do')->index(); // To Do, In Progress, Blocked, Completed, Cancelled
            $table->string('priority', 20)->default('Medium');
            $table->date('deadline')->nullable()->index();
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained('connect_revisions')->cascadeOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('updated_by_name')->nullable();
            $table->boolean('notify_sender')->default(true);
            $table->timestamps();
        });

        Schema::create('connect_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('name');
            $table->string('channel', 20)->default('whatsapp'); // whatsapp, email
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('connect_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('revision_id')->nullable()->constrained('connect_revisions')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('connect_contacts')->nullOnDelete();
            $table->string('direction', 20)->default('outbound'); // inbound, outbound
            $table->string('channel', 20)->default('whatsapp'); // whatsapp, email
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->text('content');
            $table->string('provider_id')->nullable()->index();
            $table->string('delivery_status', 30)->default('queued')->index(); // queued, sent, delivered, failed, received
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('revision_id')->nullable()->constrained('connect_revisions')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('connect_tasks')->cascadeOnDelete();
            $table->string('reminder_type', 40)->index(); // deadline_2d, deadline_today, overdue, unreviewed_2d, stale_task_3d
            $table->string('channel', 20)->default('both');
            $table->string('recipient');
            $table->timestamp('scheduled_at');
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 20)->default('pending'); // pending, sent, failed, skipped
            $table->timestamps();
        });

        Schema::create('connect_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30)->default('fonnte');
            $table->string('provider_message_id', 120)->nullable()->index();
            $table->string('sender', 40)->nullable()->index();
            $table->json('payload');
            $table->string('status', 30)->default('received'); // received, processed, ignored, failed
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_integrations', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->string('device_name')->nullable();
            $table->string('device_number', 30)->nullable();
            $table->text('api_token')->nullable();
            $table->string('webhook_secret')->nullable();
            $table->string('bot_trigger', 60)->default('/digiservice');
            $table->string('default_admin_whatsapp', 30)->nullable();
            $table->string('default_admin_email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('connect_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('connect_workspaces')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('action', 80)->index();
            $table->string('entity_type', 60)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connect_activity_logs');
        Schema::dropIfExists('connect_integrations');
        Schema::dropIfExists('connect_webhook_events');
        Schema::dropIfExists('connect_reminders');
        Schema::dropIfExists('connect_messages');
        Schema::dropIfExists('connect_templates');
        Schema::dropIfExists('connect_updates');
        Schema::dropIfExists('connect_tasks');
        Schema::dropIfExists('connect_revisions');
        Schema::dropIfExists('connect_conversations');
        Schema::dropIfExists('connect_contacts');
        Schema::dropIfExists('connect_workspaces');
        Schema::dropIfExists('connect_feature_accesses');
    }
};
