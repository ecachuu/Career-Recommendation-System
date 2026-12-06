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
        Schema::create('job_posting_roles', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('career_roles', 'role_id')->onDelete('cascade');
            $table->foreignId('posting_id')->constrained('job_postings', 'posting_id')->onDelete('cascade');
            $table->primary(['role_id', 'posting_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_posting_roles');
    }
};
