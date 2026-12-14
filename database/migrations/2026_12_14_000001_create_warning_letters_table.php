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
        Schema::create('warning_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->constrained('users');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->unsignedTinyInteger('level'); // 1 = SP 1, 2 = SP 2, 3 = SP 3
            $table->date('issued_date');
            $table->unsignedTinyInteger('validity_months');
            $table->date('expired_date');
            $table->text('notes')->nullable();
            $table->string('attachment')->nullable(); // Keterangan/tulisan lampiran (mis. LAMPIRAN - SP 1)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warning_letters');
    }
};
