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
        Schema::create('recommendations', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('career_roles', 'role_id')->onDelete('cascade');
            $table->foreignId('assessment_id')->constrained('assessments', 'assessment_id')->onDelete('cascade');
            $table->decimal('skill_match_score', 5, 2); //allow dari 0.00 until 999.99
            $table->decimal('interest_score', 5, 2);
            $table->decimal('final_score', 5, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['role_id', 'assessment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
