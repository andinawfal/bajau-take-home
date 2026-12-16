<?php

namespace App\Models;

use App\Enums\AssessorDecision;
use App\Enums\RecommendationCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'final_score',
        'category',
        'system_recommendation',
        'breakdown',
        'calculated_by',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'final_score' => 'float',
            'category' => RecommendationCategory::class,
            'system_recommendation' => AssessorDecision::class,
            'breakdown' => 'array',
            'calculated_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }
}
