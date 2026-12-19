<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('manager_hrd', 'super_admin', 'admin_hrd', 'supervisor', 'karyawan') NOT NULL DEFAULT 'karyawan'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 30)->default('karyawan')->change();
            });
        }

        Schema::create('spv_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->unsignedTinyInteger('weight');
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('account_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', ['create', 'update', 'delete']);
            $table->json('payload')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('spv_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('evaluator_hash', 64);
            $table->decimal('final_score', 5, 2);
            $table->string('category', 50);
            $table->text('notes')->nullable();
            $table->timestamp('evaluated_at');
            $table->timestamps();

            $table->unique(['period_id', 'evaluator_hash']);
        });

        Schema::create('spv_evaluation_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spv_evaluation_id')->constrained('spv_evaluations')->cascadeOnDelete();
            $table->foreignId('spv_indicator_id')->constrained('spv_indicators');
            $table->unsignedTinyInteger('score');
            $table->unsignedTinyInteger('converted_score');
            $table->decimal('weighted_score', 5, 2);
            $table->timestamps();

            $table->unique(['spv_evaluation_id', 'spv_indicator_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spv_evaluation_details');
        Schema::dropIfExists('spv_evaluations');
        Schema::dropIfExists('account_change_requests');
        Schema::dropIfExists('spv_indicators');

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin_hrd', 'manager_hrd', 'supervisor', 'karyawan') NOT NULL DEFAULT 'karyawan'");
        }
    }
};
