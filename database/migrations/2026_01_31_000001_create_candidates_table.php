<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->onDelete('cascade');
            
            // Basic info
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('cv_file_path');
            $table->text('cv_parsed_text')->nullable();
            $table->enum('status', ['pending', 'reviewed', 'shortlisted', 'rejected'])->default('pending');
            
            // AI evaluation results (JSON)
            $table->json('profile_summary')->nullable();
            $table->json('skill_evaluations')->nullable();
            $table->json('missing_skills')->nullable();
            $table->json('job_fit_summary')->nullable();
            
            // AI score
            $table->integer('ai_score')->nullable();
            $table->text('ai_score_note')->nullable();
            
            $table->timestamps();
            
            $table->index(['job_id', 'status']);
            $table->index('ai_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
