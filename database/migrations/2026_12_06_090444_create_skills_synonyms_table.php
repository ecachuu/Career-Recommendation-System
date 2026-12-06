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
        Schema::create('skills_synonyms', function (Blueprint $table) {
            $table->id('synonym_id');
            $table->string('synonym_text')->unique();
            $table->foreignId('skill_id')->constrained('skills', 'skill_id')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skills_synonyms');
    }
};
