@extends('layouts.app')

@section('title', 'Kriteria Penilaian')

@section('content')
  @php
    $hasOldInput = session()->hasOldInput();
    $selectedIds = $hasOldInput
        ? array_map('intval', (array) old('active'))
        : $criteria->where('is_active', true)->pluck('id')->all();
    $initialTotal = 0;
    foreach ($criteria as $criterion) {
        if (in_array($criterion->id, $selectedIds, true)) {
            $initialTotal += (int) old("weights.{$criterion->id}", $criterion->weight);
        }
    }
  @endphp

  <div class="grid gap-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight text-ink">Kriteria Penilaian</h1>
      <p class="mt-1 max-w-3xl text-sm leading-relaxed text-muted">
        Atur bobot dan kriteria yang aktif untuk penilaian awal. Total bobot kriteria aktif wajib tepat {{ $requiredTotal }}. Perubahan bobot hanya berlaku untuk verifikasi berikutnya; penilaian lama tetap memakai snapshot bobot saat dihitung.
      </p>
    </div>

    <form method="POST" action="{{ route('operator.criteria.update') }}" class="grid gap-4">
      @csrf
      @method('PATCH')

      @foreach ($criteria as $criterion)
        @php
          $definition = config('scoring.criteria.'.$criterion->code, []);
          $rubricParts = [];
          if (isset($definition['options'])) {
              foreach ($definition['options'] as $option) {
                  $rubricParts[] = $option['label'].' = '.$option['score'];
              }
          } else {
              foreach ($definition['bands'] ?? [] as $band) {
                  $rubricParts[] = $band['label'].' = '.$band['score'];
              }
          }
          $isActive = in_array($criterion->id, $selectedIds, true);
        @endphp

        <div class="card p-5" data-criterion-row>
          <div class="grid gap-4 sm:grid-cols-[auto_minmax(0,1fr)_140px] sm:items-start">
            <input
              id="active-{{ $criterion->id }}"
              name="active[]"
              type="checkbox"
              value="{{ $criterion->id }}"
              @checked($isActive)
              class="criterion-active mt-1 h-4 w-4 rounded border-line text-ink"
            >
            <div>
              <label for="active-{{ $criterion->id }}" class="text-sm font-semibold text-ink">{{ $criterion->name }}</label>
              <p class="mt-1 text-xs leading-relaxed text-muted">{{ $criterion->description ?: ($definition['description'] ?? '') }}</p>
              <p class="mt-2 text-xs leading-relaxed text-graphite"><span class="font-medium">Rubrik:</span> {{ implode('; ', $rubricParts) }}</p>
            </div>
            <div>
              <label for="weight-{{ $criterion->id }}" class="label">Bobot (%)</label>
              <input
                id="weight-{{ $criterion->id }}"
                name="weights[{{ $criterion->id }}]"
                type="number"
                min="0"
                max="100"
                step="1"
                value="{{ old("weights.{$criterion->id}", $criterion->weight) }}"
                class="criterion-weight input text-right tabular-nums"
                required
              >
            </div>
          </div>
        </div>
      @endforeach

      <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-white px-5 py-4 shadow-card">
        <p class="text-sm text-graphite">
          Total bobot kriteria aktif:
          <strong id="weight-total" class="text-base tabular-nums" style="color: {{ $initialTotal === $requiredTotal ? '#166534' : '#991b1b' }}">{{ $initialTotal }}</strong>
          <span class="text-muted">/ {{ $requiredTotal }}</span>
        </p>
        <div class="flex flex-wrap gap-2">
          <a href="{{ route('operator.dashboard') }}" class="btn btn-ghost">Batal</a>
          <button type="submit" class="btn btn-primary">Simpan Bobot</button>
        </div>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
  <script>
    (() => {
      const rows = Array.from(document.querySelectorAll('[data-criterion-row]'));
      const totalEl = document.getElementById('weight-total');
      const requiredTotal = {{ $requiredTotal }};

      const updateTotal = () => {
        let total = 0;

        rows.forEach((row) => {
          const active = row.querySelector('.criterion-active');
          const weight = row.querySelector('.criterion-weight');

          if (active && active.checked) {
            total += Number.parseInt(weight?.value || '0', 10) || 0;
          }
        });

        totalEl.textContent = String(total);
        totalEl.style.color = total === requiredTotal ? '#166534' : '#991b1b';
      };

      rows.forEach((row) => {
        row.querySelector('.criterion-active')?.addEventListener('change', updateTotal);
        row.querySelector('.criterion-weight')?.addEventListener('input', updateTotal);
      });
    })();
  </script>
@endpush
