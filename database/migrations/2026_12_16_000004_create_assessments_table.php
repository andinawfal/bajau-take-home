<?php

use App\Enums\AssessorDecision;
use App\Enums\RecommendationCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('final_score', 5, 2);
            $table->enum('category', array_column(RecommendationCategory::cases(), 'value'))->index();
            $table->enum('system_recommendation', array_column(AssessorDecision::cases(), 'value'))->index();
            $table->json('breakdown');
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
