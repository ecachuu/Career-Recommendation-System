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
        Schema::create('retrieval_schedules', function (Blueprint $table) {
            $table->id('schedule_id');
            $table->integer('frequency_days');
            $table->timestamp('start_datetime');
            $table->boolean('is_active')->default(true);
            $table->timestamp('updated_at')->useCurrent();
            $table->foreignId('updated_by')->constrained('users', 'user_id')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retrieval_schedules');
    }
};
