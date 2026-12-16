<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ScoringCriterion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CriterionController extends Controller
{
    public function edit(): View
    {
        $criteria = ScoringCriterion::query()->orderBy('id')->get();

        return view('operator.criteria.edit', [
            'criteria' => $criteria,
            'requiredTotal' => (int) config('scoring.required_weight_total', 100),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $criteria = ScoringCriterion::query()->orderBy('id')->get();
        $rules = [
            'active' => ['nullable', 'array'],
            'weights' => ['required', 'array'],
        ];

        foreach ($criteria as $criterion) {
            $rules["weights.{$criterion->id}"] = ['required', 'integer', 'min:0', 'max:100'];
        }

        $validated = $request->validate($rules);
        $activeIds = array_map('intval', $validated['active'] ?? []);
        $activeTotal = 0;

        foreach ($criteria as $criterion) {
            if (in_array($criterion->id, $activeIds, true)) {
                $activeTotal += (int) $validated['weights'][$criterion->id];
            }
        }

        $requiredTotal = (int) config('scoring.required_weight_total', 100);

        if ($activeTotal !== $requiredTotal) {
            throw ValidationException::withMessages([
                'weights' => "Total bobot kriteria aktif harus tepat {$requiredTotal}. Saat ini {$activeTotal}.",
            ]);
        }

        DB::transaction(function () use ($criteria, $validated, $activeIds): void {
            foreach ($criteria as $criterion) {
                $criterion->update([
                    'weight' => (int) $validated['weights'][$criterion->id],
                    'is_active' => in_array($criterion->id, $activeIds, true),
                ]);
            }
        });

        return redirect()
            ->route('operator.criteria.edit')
            ->with('success', 'Bobot kriteria berhasil diperbarui. Penilaian lama tidak berubah karena memakai snapshot bobot.');
    }
}
