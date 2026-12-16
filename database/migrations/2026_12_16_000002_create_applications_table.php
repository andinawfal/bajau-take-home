<?php

use App\Enums\ApplicationStatus;
use App\Enums\HousingCondition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nisn', 10)->unique();
            $table->string('class_name', 30);
            $table->date('date_of_birth');
            $table->text('address');
            $table->string('phone_number', 20);
            $table->string('parent_name', 120);
            $table->string('parent_occupation', 100);
            $table->unsignedInteger('monthly_income');
            $table->unsignedTinyInteger('dependents_count');
            $table->enum('housing_condition', array_column(HousingCondition::cases(), 'value'));
            $table->decimal('distance_km', 5, 2);
            $table->decimal('report_average', 5, 2);
            $table->enum('status', array_column(ApplicationStatus::cases(), 'value'))
                ->default(ApplicationStatus::Submitted->value)
                ->index();
            $table->text('operator_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
