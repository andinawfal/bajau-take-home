<?php

namespace Database\Seeders;

use App\Models\ScoringCriterion;
use Illuminate\Database\Seeder;

class ScoringCriterionSeeder extends Seeder
{
    public function run(): void
    {
        $weights = [
            'income' => 40,
            'dependents' => 20,
            'housing' => 20,
            'distance' => 10,
            'report_average' => 10,
        ];

        foreach ($weights as $code => $weight) {
            $definition = config("scoring.criteria.{$code}");

            ScoringCriterion::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'weight' => $weight,
                    'description' => $definition['description'] ?? null,
                    'is_active' => true,
                ],
            );
        }
    }
}
