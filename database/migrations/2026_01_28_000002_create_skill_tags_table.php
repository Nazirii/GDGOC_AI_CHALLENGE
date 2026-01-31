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
        Schema::create('skill_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->onDelete('cascade');
            $table->string('skill_name');
            $table->enum('required_level', ['Beginner', 'Intermediate', 'Advanced']);
            $table->enum('requirement_type', ['required', 'optional']);
            $table->json('level_definition')->nullable();
            $table->json('nice_to_have_criteria')->nullable();
            $table->text('ai_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skill_tags');
    }
};
