<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scoring criteria
    |--------------------------------------------------------------------------
    | Each active criterion is stored in scoring_criteria (code, weight).
    | The rubric and field mapping stay here so scoring is deterministic and
    | easy to audit. Weight totals are validated by ScoringService at runtime.
    */
    'criteria' => [
        'income' => [
            'name' => 'Penghasilan orang tua/wali per bulan',
            'short_name' => 'Penghasilan',
            'field' => 'monthly_income',
            'description' => 'Total penghasilan bulanan orang tua atau wali.',
            'bands' => [
                ['max' => 1_000_000, 'score' => 100, 'label' => '≤ Rp1.000.000'],
                ['max' => 1_500_000, 'score' => 80, 'label' => 'Rp1.000.001 - Rp1.500.000'],
                ['max' => 2_000_000, 'score' => 60, 'label' => 'Rp1.500.001 - Rp2.000.000'],
                ['max' => 2_500_000, 'score' => 40, 'label' => 'Rp2.000.001 - Rp2.500.000'],
                ['max' => 3_000_000, 'score' => 20, 'label' => 'Rp2.500.001 - Rp3.000.000'],
                ['max' => null, 'score' => 0, 'label' => '> Rp3.000.000'],
            ],
        ],
        'dependents' => [
            'name' => 'Jumlah tanggungan keluarga',
            'short_name' => 'Tanggungan',
            'field' => 'dependents_count',
            'description' => 'Anggota keluarga yang ditanggung orang tua, tidak termasuk pelamar.',
            'bands' => [
                ['min' => 5, 'score' => 100, 'label' => '≥ 5 orang'],
                ['equals' => 4, 'score' => 80, 'label' => '4 orang'],
                ['equals' => 3, 'score' => 60, 'label' => '3 orang'],
                ['equals' => 2, 'score' => 40, 'label' => '2 orang'],
                ['equals' => 1, 'score' => 20, 'label' => '1 orang'],
                ['equals' => 0, 'score' => 0, 'label' => '0 orang'],
            ],
        ],
        'housing' => [
            'name' => 'Kondisi tempat tinggal',
            'short_name' => 'Tempat tinggal',
            'field' => 'housing_condition',
            'description' => 'Kondisi rumah yang ditempati pelamar bersama keluarga.',
            'options' => [
                'living_with_relatives' => ['score' => 100, 'label' => 'Menumpang keluarga'],
                'rented' => ['score' => 80, 'label' => 'Kontrak / sewa'],
                'owned_inadequate' => ['score' => 60, 'label' => 'Milik sendiri, tidak layak'],
                'owned_adequate' => ['score' => 30, 'label' => 'Milik sendiri, layak'],
            ],
        ],
        'distance' => [
            'name' => 'Jarak rumah ke sekolah',
            'short_name' => 'Jarak',
            'field' => 'distance_km',
            'description' => 'Jarak tempuh dari rumah ke sekolah dalam kilometer.',
            'bands' => [
                ['min' => 10, 'score' => 100, 'label' => '≥ 10 km'],
                ['min' => 5, 'score' => 75, 'label' => '5 - <10 km'],
                ['min' => 2, 'score' => 50, 'label' => '2 - <5 km'],
                ['min' => 0, 'score' => 25, 'label' => '< 2 km'],
            ],
        ],
        'report_average' => [
            'name' => 'Rata-rata rapor',
            'short_name' => 'Rata-rata rapor',
            'field' => 'report_average',
            'description' => 'Rata-rata nilai rapor semester terakhir.',
            'bands' => [
                ['min' => 90, 'score' => 100, 'label' => '≥ 90'],
                ['min' => 85, 'score' => 80, 'label' => '85 - <90'],
                ['min' => 80, 'score' => 60, 'label' => '80 - <85'],
                ['min' => 75, 'score' => 30, 'label' => '75 - <80'],
                ['min' => 0, 'score' => 0, 'label' => '< 75'],
            ],
        ],
    ],

    'category_thresholds' => [
        'priority' => 75.0,
        'considered' => 60.0,
    ],

    'required_weight_total' => 100,

    'override_reason_min_length' => 10,

    'uploads' => [
        'max_kb' => 2048,
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],
];
