@php($decisionRecord = $application->decision)

@if ($decisionRecord)
  <section class="card p-6" aria-labelledby="decision-summary-heading">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 id="decision-summary-heading" class="text-subheading font-medium text-ink">Keputusan Asesor</h2>
      @if ($decisionRecord->is_override)
        <span class="badge badge-warning">Override</span>
      @else
        <span class="badge badge-neutral">Sesuai Rekomendasi Sistem</span>
      @endif
    </div>

    <dl class="mt-4 grid gap-4 text-body-sm sm:grid-cols-2">
      <div>
        <dt class="text-caption text-muted">Keputusan</dt>
        <dd class="mt-0.5 font-medium text-ink">{{ $decisionRecord->decision->label() }}</dd>
      </div>
      <div>
        <dt class="text-caption text-muted">Diputuskan oleh</dt>
        <dd class="mt-0.5 text-graphite">{{ $decisionRecord->assessor?->name ?? 'Asesor' }}</dd>
      </div>
      <div>
        <dt class="text-caption text-muted">Tanggal keputusan</dt>
        <dd class="mt-0.5 text-graphite">{{ $decisionRecord->decided_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
      </div>
      <div>
        <dt class="text-caption text-muted">Rekomendasi sistem</dt>
        <dd class="mt-0.5 text-graphite">{{ $application->assessment?->system_recommendation?->recommendationLabel() ?? '-' }}</dd>
      </div>
      @if ($decisionRecord->is_override)
        <div class="sm:col-span-2">
          <dt class="text-caption text-muted">Alasan override</dt>
          <dd class="mt-0.5 whitespace-pre-line text-graphite">{{ $decisionRecord->override_reason }}</dd>
        </div>
      @endif
    </dl>
  </section>
@endif
