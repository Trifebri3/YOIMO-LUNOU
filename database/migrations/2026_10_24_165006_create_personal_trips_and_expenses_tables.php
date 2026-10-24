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
        Schema::create('personal_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('destination');
            $table->string('purpose')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('duration_days')->default(1);
            $table->unsignedSmallInteger('duration_nights')->default(0);
            $table->string('transportation')->nullable();
            $table->string('accommodation')->nullable();
            $table->string('status')->default('Planned'); // Planned, Ongoing, Completed, Cancelled
            $table->text('notes')->nullable();
            $table->decimal('total_budget', 14, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'start_date']);
        });

        Schema::create('personal_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('personal_trip_id')->nullable()->constrained('personal_trips')->nullOnDelete();
            $table->foreignId('personal_agenda_id')->nullable()->constrained('personal_agendas')->nullOnDelete();
            $table->string('title');
            $table->string('category')->default('Lainnya'); // Transportasi, Penginapan, Konsumsi, Tiket Acara, Belanja Pribadi, Operasional, Lainnya
            $table->decimal('amount', 14, 2);
            $table->string('coverage_type')->default('personal'); // personal, sponsored, reimbursement
            $table->date('expense_date');
            $table->string('receipt_attachment')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'expense_date']);
            $table->index(['personal_trip_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_expenses');
        Schema::dropIfExists('personal_trips');
    }
};
