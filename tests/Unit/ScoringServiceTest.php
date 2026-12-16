<?php

namespace Tests\Unit;

use App\Enums\AssessorDecision;
use App\Enums\HousingCondition;
use App\Enums\RecommendationCategory;
use App\Models\ScoringCriterion;
use App\Services\ScoringService;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Tests\TestCase;

class ScoringServiceTest extends TestCase
{
    private ScoringService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ScoringService;
    }

    public function test_example_input_produces_expected_score_and_breakdown(): void
    {
        $data = [
            'monthly_income' => 1_000_000,
            'dependents_count' => 4,
            'housing_condition' => HousingCondition::OwnedInadequate->value,
            'distance_km' => 10.0,
            'report_average' => 80.0,
        ];

        $result = $this->service->calculate($data, $this->criteria());

        $this->assertSame(84.0, $result['final_score']);
        $this->assertSame(RecommendationCategory::Priority->value, $result['category']);
        $this->assertSame(AssessorDecision::Recommended->value, $result['system_recommendation']);
        $this->assertCount(5, $result['breakdown']['criteria']);
        $this->assertSame(100, $result['breakdown']['total_weight']);
        $this->assertSame(84.0, $result['breakdown']['total_contribution']);
        $this->assertSame([100.0, 80.0, 60.0, 100.0, 60.0], array_column($result['breakdown']['criteria'], 'score'));
        $this->assertSame([40.0, 16.0, 12.0, 10.0, 6.0], array_column($result['breakdown']['criteria'], 'contribution'));
        $this->assertSame([40, 20, 20, 10, 10], array_column($result['breakdown']['criteria'], 'weight'));
    }

    public function test_income_rubric_boundaries(): void
    {
        $expectations = [
            0 => 100.0,
            1_000_000 => 100.0,
            1_000_001 => 80.0,
            1_500_000 => 80.0,
            1_500_001 => 60.0,
            2_000_000 => 60.0,
            2_000_001 => 40.0,
            2_500_000 => 40.0,
            2_500_001 => 20.0,
            3_000_000 => 20.0,
            3_000_001 => 0.0,
            10_000_000 => 0.0,
        ];

        foreach ($expectations as $income => $expectedScore) {
            $score = $this->scoreFor('income', $this->data(['monthly_income' => $income]));
            $this->assertSame($expectedScore, $score, "Income {$income} should score {$expectedScore}.");
        }
    }

    public function test_dependents_rubric_boundaries(): void
    {
        $expectations = [0 => 0.0, 1 => 20.0, 2 => 40.0, 3 => 60.0, 4 => 80.0, 5 => 100.0, 8 => 100.0];

        foreach ($expectations as $dependents => $expectedScore) {
            $score = $this->scoreFor('dependents', $this->data(['dependents_count' => $dependents]));
            $this->assertSame($expectedScore, $score, "Dependents {$dependents} should score {$expectedScore}.");
        }
    }

    public function test_housing_condition_rubric_options(): void
    {
        $expectations = [
            HousingCondition::LivingWithRelatives->value => 100.0,
            HousingCondition::Rented->value => 80.0,
            HousingCondition::OwnedInadequate->value => 60.0,
            HousingCondition::OwnedAdequate->value => 30.0,
        ];

        foreach ($expectations as $condition => $expectedScore) {
            $score = $this->scoreFor('housing', $this->data(['housing_condition' => $condition]));
            $this->assertSame($expectedScore, $score, "Housing {$condition} should score {$expectedScore}.");
        }
    }

    public function test_distance_rubric_boundaries(): void
    {
        $expectations = [1.99 => 25.0, 2.0 => 50.0, 4.99 => 50.0, 5.0 => 75.0, 9.99 => 75.0, 10.0 => 100.0, 25.0 => 100.0];

        foreach ($expectations as $distance => $expectedScore) {
            $score = $this->scoreFor('distance', $this->data(['distance_km' => $distance]));
            $this->assertSame($expectedScore, $score, "Distance {$distance} should score {$expectedScore}.");
        }
    }

    public function test_report_average_rubric_boundaries(): void
    {
        $expectations = [
            74.99 => 0.0,
            75.0 => 30.0,
            79.99 => 30.0,
            80.0 => 60.0,
            84.99 => 60.0,
            85.0 => 80.0,
            89.99 => 80.0,
            90.0 => 100.0,
            100.0 => 100.0,
        ];

        foreach ($expectations as $average => $expectedScore) {
            $score = $this->scoreFor('report_average', $this->data(['report_average' => $average]));
            $this->assertSame($expectedScore, $score, "Report average {$average} should score {$expectedScore}.");
        }
    }

    public function test_category_and_recommendation_thresholds(): void
    {
        $this->assertSame(RecommendationCategory::NotEligible, $this->service->categoryFor(0.0));
        $this->assertSame(RecommendationCategory::NotEligible, $this->service->categoryFor(59.99));
        $this->assertSame(RecommendationCategory::Considered, $this->service->categoryFor(60.0));
        $this->assertSame(RecommendationCategory::Considered, $this->service->categoryFor(74.99));
        $this->assertSame(RecommendationCategory::Priority, $this->service->categoryFor(75.0));
        $this->assertSame(RecommendationCategory::Priority, $this->service->categoryFor(100.0));

        $this->assertSame(AssessorDecision::Recommended, $this->service->systemRecommendationFor(RecommendationCategory::Priority));
        $this->assertSame(AssessorDecision::Recommended, $this->service->systemRecommendationFor(RecommendationCategory::Considered));
        $this->assertSame(AssessorDecision::NotRecommended, $this->service->systemRecommendationFor(RecommendationCategory::NotEligible));
    }

    public function test_scoring_is_deterministic_bounded_and_contributions_sum_to_final_score(): void
    {
        $data = $this->data([
            'monthly_income' => 1_750_000,
            'dependents_count' => 3,
            'housing_condition' => HousingCondition::Rented->value,
            'distance_km' => 6.25,
            'report_average' => 86.5,
        ]);

        $first = $this->service->calculate($data, $this->criteria());
        $second = $this->service->calculate($data, $this->criteria());

        $this->assertSame($first, $second);
        $this->assertGreaterThanOrEqual(0.0, $first['final_score']);
        $this->assertLessThanOrEqual(100.0, $first['final_score']);
        $this->assertSame($first['breakdown']['total_contribution'], $first['final_score']);
        $this->assertSame(
            round(array_sum(array_column($first['breakdown']['criteria'], 'contribution')), 2),
            $first['final_score'],
        );
        $this->assertSame(
            100,
            array_sum(array_column($first['breakdown']['criteria'], 'weight')),
        );
    }

    public function test_lower_income_never_scores_lower_than_higher_income(): void
    {
        $low = $this->service->calculate($this->data(['monthly_income' => 500_000]), $this->criteria());
        $middle = $this->service->calculate($this->data(['monthly_income' => 2_000_000]), $this->criteria());
        $high = $this->service->calculate($this->data(['monthly_income' => 5_000_000]), $this->criteria());

        $this->assertGreaterThanOrEqual($middle['final_score'], $low['final_score']);
        $this->assertGreaterThanOrEqual($high['final_score'], $middle['final_score']);
        $this->assertGreaterThan($high['final_score'], $low['final_score']);
    }

    public function test_total_weight_not_equal_to_100_is_rejected(): void
    {
        $criteria = $this->criteria(['income' => 30]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Total bobot kriteria aktif harus 100, saat ini 90.');

        $this->service->calculate($this->data(), $criteria);
    }

    public function test_no_active_criteria_is_rejected(): void
    {
        $criteria = $this->criteria()->map(function (ScoringCriterion $criterion): ScoringCriterion {
            $criterion->is_active = false;

            return $criterion;
        });

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tidak ada kriteria aktif');

        $this->service->calculate($this->data(), $criteria);
    }

    public function test_inactive_criterion_is_ignored_when_other_active_weights_total_100(): void
    {
        $criteria = $this->criteria(['income' => 50])->map(function (ScoringCriterion $criterion): ScoringCriterion {
            if ($criterion->code === 'distance') {
                $criterion->is_active = false;
            }

            return $criterion;
        });

        $result = $this->service->calculate($this->data(), $criteria);

        $this->assertCount(4, $result['breakdown']['criteria']);
        $this->assertNotContains('distance', array_column($result['breakdown']['criteria'], 'code'));
        $this->assertSame(50, $result['breakdown']['criteria'][0]['weight']);
    }

    /**
     * @param  array<string, int>  $weightOverrides
     * @return Collection<int, ScoringCriterion>
     */
    private function criteria(array $weightOverrides = []): Collection
    {
        $weights = array_merge([
            'income' => 40,
            'dependents' => 20,
            'housing' => 20,
            'distance' => 10,
            'report_average' => 10,
        ], $weightOverrides);

        $names = [
            'income' => 'Penghasilan orang tua/wali per bulan',
            'dependents' => 'Jumlah tanggungan keluarga',
            'housing' => 'Kondisi tempat tinggal',
            'distance' => 'Jarak rumah ke sekolah',
            'report_average' => 'Rata-rata rapor',
        ];

        return collect($weights)->map(
            fn (int $weight, string $code) => new ScoringCriterion([
                'code' => $code,
                'name' => $names[$code],
                'weight' => $weight,
                'description' => 'Deskripsi '.$code,
                'is_active' => true,
            ]),
        )->values();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return array_merge([
            'monthly_income' => 1_000_000,
            'dependents_count' => 4,
            'housing_condition' => HousingCondition::OwnedInadequate->value,
            'distance_km' => 10.0,
            'report_average' => 80.0,
        ], $overrides);
    }

    private function scoreFor(string $code, array $data): float
    {
        $result = $this->service->calculate($data, $this->criteria());

        foreach ($result['breakdown']['criteria'] as $item) {
            if ($item['code'] === $code) {
                return (float) $item['score'];
            }
        }

        $this->fail("Criterion {$code} not found in breakdown.");
    }
}
