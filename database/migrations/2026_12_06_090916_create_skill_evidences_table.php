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
        Schema::create('skill_evidences', function (Blueprint $table) {
            $table->id('evidence_id');
            $table->integer('changed_file_count');
            $table->decimal('changed_file_percentage', 5, 2); //allow dari 0.00 until 999.99
            $table->timestamp('analysed_at')->useCurrent();
            $table->foreignId('profile_id')->constrained('github_profiles', 'profile_id')->onDelete('cascade');
            $table->foreignId('assessment_id')->constrained('assessments', 'assessment_id')->onDelete('cascade');
            $table->foreignId('skill_id')->constrained('skills', 'skill_id')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skill_evidences');
    }
};
