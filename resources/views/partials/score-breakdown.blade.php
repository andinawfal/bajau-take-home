@php
  $categoryTone = match ($assessment->category) {
      \App\Enums\RecommendationCategory::Priority => 'badge-success',
      \App\Enums\RecommendationCategory::Considered => 'badge-info',
      \App\Enums\RecommendationCategory::NotEligible => 'badge-soft',
  };
  $criteriaBreakdown = $assessment->breakdown['criteria'] ?? [];
  $totalWeight = $assessment->breakdown['total_weight'] ?? 100;
@endphp

<section class="card min-w-0 p-6" aria-labelledby="score-heading">
  <div class="flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
      <p id="score-heading" class="text-caption font-medium text-muted">Skor akhir pra-survei</p>
      <p class="mt-1 text-score font-semibold text-ink">{{ number_format($assessment->final_score, 2, ',', '.') }}</p>
      <p class="mt-1 text-caption text-muted">Skala 0–100, dibulatkan 2 desimal.</p>
    </div>
    <div class="flex min-w-0 flex-col items-start gap-2 sm:items-end">
      <span class="badge {{ $categoryTone }}">{{ $assessment->category->label() }}</span>
      <span class="text-body-sm text-graphite">
        Rekomendasi sistem:
        <strong class="font-semibold text-ink">{{ $assessment->system_recommendation->recommendationLabel() }}</strong>
      </span>
    </div>
  </div>

  <div class="mt-5 hidden overflow-x-auto rounded-lg border border-line sm:block">
    <table class="min-w-full divide-y divide-line text-body-sm">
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

  <div class="mt-5 grid gap-3 sm:hidden">
    @foreach ($criteriaBreakdown as $item)
      <article class="rounded-lg border border-line bg-white p-4">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-medium text-ink">{{ $item['name'] }}</p>
            <p class="mt-1 text-body-sm text-muted">{{ $item['score_label'] }}</p>
          </div>
          <div class="shrink-0 text-right">
            <p class="text-caption text-muted">Kontribusi</p>
            <p class="mt-0.5 text-subheading font-semibold tabular-nums text-ink">{{ number_format((float) $item['contribution'], 2, ',', '.') }}</p>
          </div>
        </div>
        <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 border-t border-line pt-3 text-body-sm">
          <div class="flex gap-1.5">
            <dt class="text-muted">Skor</dt>
            <dd class="font-medium tabular-nums text-graphite">{{ number_format((float) $item['score'], 0, ',', '.') }}</dd>
          </div>
          <div class="flex gap-1.5">
            <dt class="text-muted">Bobot</dt>
            <dd class="font-medium tabular-nums text-graphite">{{ $item['weight'] }}%</dd>
          </div>
        </dl>
      </article>
    @endforeach

    <div class="flex items-center justify-between gap-3 rounded-lg border border-line bg-paper px-4 py-3 text-body-sm">
      <div>
        <p class="font-semibold text-ink">Total</p>
        <p class="text-caption text-muted">Bobot {{ $totalWeight }}%</p>
      </div>
      <p class="text-subheading font-semibold tabular-nums text-ink">{{ number_format($assessment->final_score, 2, ',', '.') }}</p>
    </div>
  </div>

  <p class="mt-3 text-caption text-muted">
    Rumus: Σ (skor kriteria × bobot) ÷ 100. Bobot disimpan sebagai snapshot saat verifikasi, jadi perubahan bobot berikutnya tidak mengubah penilaian ini.
    @if ($assessment->calculated_at)
      Dihitung {{ $assessment->calculated_at->translatedFormat('d M Y H:i') }}@if ($assessment->calculator) oleh {{ $assessment->calculator->name }}@endif.
    @endif
  </p>
</section>
