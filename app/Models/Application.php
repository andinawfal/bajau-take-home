<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\HousingCondition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nisn',
        'class_name',
        'date_of_birth',
        'address',
        'phone_number',
        'parent_name',
        'parent_occupation',
        'monthly_income',
        'dependents_count',
        'housing_condition',
        'distance_km',
        'report_average',
        'status',
        'operator_notes',
        'submitted_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'monthly_income' => 'integer',
            'dependents_count' => 'integer',
            'housing_condition' => HousingCondition::class,
            'distance_km' => 'float',
            'report_average' => 'float',
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(Assessment::class);
    }

    public function decision(): HasOne
    {
        return $this->hasOne(AssessorDecision::class);
    }

    public function isEditableByStudent(): bool
    {
        return $this->status->isEditableByStudent();
    }

    public function hasAllValidDocuments(): bool
    {
        $documents = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();

        if ($documents->count() !== count(DocumentType::cases())) {
            return false;
        }

        return $documents->every(
            fn (Document $document) => $document->status === DocumentStatus::Valid,
        );
    }

    /**
     * Raw values needed by ScoringService.
     *
     * @return array<string, mixed>
     */
    public function scoringData(): array
    {
        return [
            'monthly_income' => $this->monthly_income,
            'dependents_count' => $this->dependents_count,
            'housing_condition' => $this->housing_condition instanceof HousingCondition
                ? $this->housing_condition->value
                : $this->housing_condition,
            'distance_km' => $this->distance_km,
            'report_average' => $this->report_average,
        ];
    }
}
