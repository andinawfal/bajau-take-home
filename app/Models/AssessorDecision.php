<?php

namespace App\Models;

use App\Enums\AssessorDecision as AssessorDecisionEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorDecision extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'assessor_id',
        'decision',
        'is_override',
        'override_reason',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => AssessorDecisionEnum::class,
            'is_override' => 'boolean',
            'decided_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}
