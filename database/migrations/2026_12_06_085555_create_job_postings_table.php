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
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id('posting_id');
            $table->string('jsearch_job_id')->unique();
            $table->string('job_title');
            $table->string('job_employer')->nullable();
            $table->string('job_city')->nullable();
            $table->string('job_country')->nullable();
            $table->text('job_apply_link')->nullable();
            $table->text('job_description')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('retrieved_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
