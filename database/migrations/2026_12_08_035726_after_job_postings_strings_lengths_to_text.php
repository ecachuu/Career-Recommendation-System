<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->text('jsearch_job_id')->change();
            $table->text('job_apply_link')->nullable()->change();
            $table->text('job_title')->change();
        });
    }

    public function down(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->string('jsearch_job_id', 255)->change();
            $table->string('job_apply_link', 255)->nullable()->change();
            $table->string('job_title', 255)->change();
        });
    }
};