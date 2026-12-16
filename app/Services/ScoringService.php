<?php

namespace App\Services;

use App\Enums\AssessorDecision;
use App\Enums\RecommendationCategory;
use App\Models\ScoringCriterion;
use InvalidArgumentException;

class ScoringService
{
    /**
     * Calculate the pre-screening score from application data and active criteria.
     *
     * @param  array<string, mixed>  $applicationData
     * @param  iterable<int, ScoringCriterion>  $criteria
     * @return array{
     *     final_score: float,
     *     category: string,
     *     system_recommendation: string,
     *     breakdown: array{
     *         criteria: list<array<string, mixed>>,
     *         total_weight: int,
     *         total_contribution: float
     *     }
     * }
     */
    public function calculate(array $applicationData, iterable $criteria): array
    {
        $activeCriteria = [];

        foreach ($criteria as $criterion) {
            if (! $criterion instanceof ScoringCriterion) {
                throw new InvalidArgumentException('Kriteria penilaian tidak valid.');
            }

            if ($criterion->is_active) {
                $activeCriteria[] = $criterion;
            }
        }

        if ($activeCriteria === []) {
            throw new InvalidArgumentException('Tidak ada kriteria aktif yang bisa dihitung.');
        }

        $totalWeight = array_sum(array_map(
            fn (ScoringCriterion $criterion) => (int) $criterion->weight,
            $activeCriteria,
        ));

        $requiredWeight = (int) config('scoring.required_weight_total', 100);

        if ($totalWeight !== $requiredWeight) {
            throw new InvalidArgumentException(
                "Total bobot kriteria aktif harus {$requiredWeight}, saat ini {$totalWeight}.",
            );
        }

        $items = [];

        foreach ($activeCriteria as $criterion) {
            $definition = config("scoring.criteria.{$criterion->code}");

            if (! is_array($definition)) {
                throw new InvalidArgumentException("Kriteria tidak dikenal: {$criterion->code}.");
            }

            $field = $definition['field'];

            if (! array_key_exists($field, $applicationData) || $applicationData[$field] === null || $applicationData[$field] === '') {
                throw new InvalidArgumentException("Nilai untuk kriteria {$criterion->name} belum diisi.");
            }

            $value = $applicationData[$field];
            $scored = $this->scoreValue($criterion->code, $definition, $value);
            $weight = (int) $criterion->weight;
            $contribution = round($scored['score'] * $weight / 100, 2);

            $items[] = [
                'code' => $criterion->code,
                'name' => $definition['name'],
                'short_name' => $definition['short_name'] ?? $definition['name'],
                'field' => $field,
                'value' => $value,
                'score' => $scored['score'],
                'score_label' => $scored['label'],
                'weight' => $weight,
                'contribution' => $contribution,
            ];
        }

        $finalScore = round(array_sum(array_column($items, 'contribution')), 2);
        $category = $this->categoryFor($finalScore);
        $recommendation = $this->systemRecommendationFor($category);

        return [
            'final_score' => $finalScore,
            'category' => $category->value,
            'system_recommendation' => $recommendation->value,
            'breakdown' => [
                'criteria' => $items,
                'total_weight' => $totalWeight,
                'total_contribution' => $finalScore,
            ],
        ];
    }

    public function categoryFor(float $score): RecommendationCategory
    {
        $priorityThreshold = (float) config('scoring.category_thresholds.priority', 75);
        $consideredThreshold = (float) config('scoring.category_thresholds.considered', 60);

        if ($score >= $priorityThreshold) {
            return RecommendationCategory::Priority;
        }

        if ($score >= $consideredThreshold) {
            return RecommendationCategory::Considered;
        }

        return RecommendationCategory::NotEligible;
    }

    public function systemRecommendationFor(RecommendationCategory $category): AssessorDecision
    {
        return in_array($category, [RecommendationCategory::Priority, RecommendationCategory::Considered], true)
            ? AssessorDecision::Recommended
            : AssessorDecision::NotRecommended;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array{score: float, label: string}
     */
    private function scoreValue(string $code, array $definition, mixed $value): array
    {
        if (isset($definition['options']) && is_array($definition['options'])) {
            if (! is_string($value) || ! isset($definition['options'][$value])) {
                throw new InvalidArgumentException("Nilai untuk kriteria {$code} tidak dikenali.");
            }

            $option = $definition['options'][$value];

            return [
                'score' => (float) $option['score'],
                'label' => (string) $option['label'],
            ];
        }

        if (! is_numeric($value)) {
            throw new InvalidArgumentException("Nilai untuk kriteria {$code} harus berupa angka.");
        }

        $numericValue = (float) $value;

        foreach ($definition['bands'] as $band) {
            $matches = false;

            if (array_key_exists('equals', $band)) {
                $matches = abs($numericValue - (float) $band['equals']) < 0.00001;
            } elseif (array_key_exists('min', $band)) {
                $matches = $numericValue >= (float) $band['min'];
            } elseif (array_key_exists('max', $band)) {
                $matches = $band['max'] === null || $numericValue <= (float) $band['max'];
            }

            if ($matches) {
                return [
                    'score' => (float) $band['score'],
                    'label' => (string) $band['label'],
                ];
            }
        }

        throw new InvalidArgumentException("Nilai untuk kriteria {$code} tidak masuk rubrik mana pun.");
    }
}
