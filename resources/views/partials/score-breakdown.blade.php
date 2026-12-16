@php
  $categoryTone = match ($assessment->category) {
      \App\Enums\RecommendationCategory::Priority => 'badge-success',
      \App\Enums\RecommendationCategory::Considered => 'badge-info',
      \App\Enums\RecommendationCategory::NotEligible => 'badge-soft',
  };
  $criteriaBreakdown = $assessment->breakdown['criteria'] ?? [];
  $totalWeight = $assessment->breakdown['total_weight'] ?? 100;
@endphp

<section class="card p-6" aria-labelledby="score-heading">
  <div class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <p id="score-heading" class="text-xs font-medium text-muted">Skor akhir pra-survei</p>
      <p class="mt-1 text-4xl font-semibold tracking-tight text-ink">{{ number_format($assessment->final_score, 2, ',', '.') }}</p>
      <p class="mt-1 text-xs text-muted">Skala 0–100, dibulatkan 2 desimal.</p>
    </div>
    <div class="flex flex-col items-start gap-2 sm:items-end">
      <span class="badge {{ $categoryTone }}">{{ $assessment->category->label() }}</span>
      <span class="text-sm text-graphite">
        Rekomendasi sistem:
        <strong class="font-semibold text-ink">{{ $assessment->system_recommendation->recommendationLabel() }}</strong>
      </span>
    </div>
  </div>

  <div class="mt-5 overflow-x-auto rounded-lg border border-line">
    <table class="min-w-full divide-y divide-line text-sm">
      <thead class="bg-paper">
        <tr>
          <th scope="col" class="table-th">Kriteria</th>
          <th scope="col" class="table-th">Nilai</th>
          <th scope="col" class="table-th">Skor</th>
          <th scope="col" class="table-th">Bobot</th>
          <th scope="col" class="table-th text-right">Kontribusi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line bg-white">
        @foreach ($criteriaBreakdown as $item)
          <tr>
            <td class="table-td font-medium text-ink">{{ $item['name'] }}</td>
            <td class="table-td text-muted">{{ $item['score_label'] }}</td>
            <td class="table-td tabular-nums">{{ number_format((float) $item['score'], 0, ',', '.') }}</td>
            <td class="table-td tabular-nums">{{ $item['weight'] }}%</td>
            <td class="table-td text-right tabular-nums">{{ number_format((float) $item['contribution'], 2, ',', '.') }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot class="bg-paper font-semibold text-ink">
        <tr>
          <td class="table-td" colspan="3">Total</td>
          <td class="table-td tabular-nums">{{ $totalWeight }}%</td>
          <td class="table-td text-right tabular-nums">{{ number_format($assessment->final_score, 2, ',', '.') }}</td>
        </tr>
      </tfoot>
    </table>
  </div>

  <p class="mt-3 text-xs leading-relaxed text-muted">
    Rumus: Σ (skor kriteria × bobot) ÷ 100. Bobot disimpan sebagai snapshot saat verifikasi, jadi perubahan bobot berikutnya tidak mengubah penilaian ini.
    @if ($assessment->calculated_at)
      Dihitung {{ $assessment->calculated_at->translatedFormat('d M Y H:i') }}@if ($assessment->calculator) oleh {{ $assessment->calculator->name }}@endif.
    @endif
  </p>
</section>
