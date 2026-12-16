@extends('layouts.app')

@section('title', 'Detail Penilaian')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <a href="{{ route('assessor.applications.index', ['tab' => $application->status->isDecided() ? 'decided' : 'pending']) }}" class="text-sm font-medium text-accent underline-offset-2 hover:underline">← Kembali ke daftar penilaian</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink">Detail Penilaian</h1>
        <p class="mt-1 text-sm text-muted">{{ $application->user->name }} · NISN {{ $application->nisn }} · Kelas {{ $application->class_name }}</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        @include('partials.status-badge', ['status' => $application->status])
      </div>
    </div>

    @include('partials.score-breakdown', ['assessment' => $application->assessment])

    @if ($application->decision)
      @include('partials.decision-summary', ['application' => $application])
    @endif

    <section class="card p-6">
      <h2 class="text-base font-semibold text-ink">Data siswa dan keluarga</h2>
      <div class="mt-4">
        @include('partials.student-data', ['application' => $application])
      </div>
    </section>

    <section class="card p-6" aria-labelledby="assessor-documents-heading">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="assessor-documents-heading" class="text-base font-semibold text-ink">Dokumen pendukung</h2>
        <p class="text-xs text-muted">Semua dokumen sudah dinyatakan valid oleh operator.</p>
      </div>
      <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach (\App\Enums\DocumentType::cases() as $type)
          @php($document = $documents[$type->value] ?? null)
          <div class="rounded-lg border border-line p-4">
            <p class="text-xs font-medium text-graphite">{{ $type->label() }}</p>
            @if ($document)
              <div class="mt-2 flex flex-wrap items-center gap-2">
                @include('partials.document-status-badge', ['status' => $document->status])
                <a href="{{ route('documents.show', $document) }}" class="text-xs font-medium text-accent underline underline-offset-2 hover:text-accent-strong">{{ $document->original_name }}</a>
              </div>
            @else
              <p class="mt-2 text-xs text-muted">Dokumen belum diunggah.</p>
            @endif
          </div>
        @endforeach
      </div>
    </section>

    @if ($application->status === \App\Enums\ApplicationStatus::Verified)
      <section class="card p-6" aria-labelledby="decision-form-heading">
        <h2 id="decision-form-heading" class="text-base font-semibold text-ink">Keputusan Asesor</h2>
        <p class="mt-1 max-w-3xl text-sm leading-relaxed text-muted">
          Rekomendasi sistem: <strong class="font-semibold text-ink">{{ $application->assessment->system_recommendation->recommendationLabel() }}</strong>.
          Keputusan yang berbeda dari rekomendasi sistem wajib menyertakan alasan override minimal 10 karakter. Keputusan bersifat final dan tidak bisa diubah setelah disimpan.
        </p>

        <form method="POST" action="{{ route('assessor.applications.decide', $application) }}" class="mt-5 grid gap-4">
          @csrf
          <fieldset>
            <legend class="label">Pilih keputusan <span class="text-danger" aria-hidden="true">*</span></legend>
            <div class="grid gap-3 sm:grid-cols-2">
              <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-white p-4 transition-colors hover:bg-paper has-[:checked]:border-ink has-[:checked]:bg-paper">
                <input type="radio" name="decision" value="recommended" @checked(old('decision') === 'recommended') required class="mt-0.5 h-4 w-4 border-line text-ink">
                <span>
                  <span class="block text-sm font-semibold text-ink">Lanjut Survei</span>
                  <span class="mt-0.5 block text-xs leading-relaxed text-muted">Direkomendasikan untuk kunjungan rumah dan verifikasi lanjutan.</span>
                </span>
              </label>
              <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-white p-4 transition-colors hover:bg-paper has-[:checked]:border-ink has-[:checked]:bg-paper">
                <input type="radio" name="decision" value="not_recommended" @checked(old('decision') === 'not_recommended') required class="mt-0.5 h-4 w-4 border-line text-ink">
                <span>
                  <span class="block text-sm font-semibold text-ink">Tidak Lanjut Survei</span>
                  <span class="mt-0.5 block text-xs leading-relaxed text-muted">Belum direkomendasikan untuk tahap survei rumah.</span>
                </span>
              </label>
            </div>
          </fieldset>

          <div>
            <label for="override_reason" class="label">Alasan override <span class="font-normal text-muted">(wajib jika keputusan berbeda dari rekomendasi sistem)</span></label>
            <textarea id="override_reason" name="override_reason" rows="3" maxlength="1000" class="input" placeholder="Tuliskan pertimbangan tambahan atau temuan lapangan yang relevan." aria-describedby="override-hint">{{ old('override_reason') }}</textarea>
            <span id="override-hint" class="hint">Minimal 10 karakter jika keputusan berbeda dari rekomendasi sistem. Alasan dicatat untuk audit.</span>
            @error('override_reason')<span class="field-error">{{ $message }}</span>@enderror
          </div>

          <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
          </div>
        </form>
      </section>
    @elseif ($application->decision)
      <div class="alert alert-success mb-0" role="status">
        Keputusan untuk pengajuan ini sudah disimpan dan bersifat final. Perubahan tidak dapat dilakukan lagi.
      </div>
    @endif
  </div>
@endsection

@push('scripts')
  <script>
    (() => {
      const systemRecommendation = @json($application->assessment->system_recommendation->value);
      const textarea = document.getElementById('override_reason');
      const hint = document.getElementById('override-hint');

      if (!textarea || !hint) {
        return;
      }

      const radios = Array.from(document.querySelectorAll('input[name="decision"]'));

      const syncDecisionHint = () => {
        const selected = radios.find((radio) => radio.checked)?.value;
        const isOverride = Boolean(selected) && selected !== systemRecommendation;

        textarea.required = isOverride;

        if (!selected) {
          hint.textContent = 'Pilih keputusan terlebih dahulu. Alasan override wajib diisi jika keputusan berbeda dari rekomendasi sistem.';
          return;
        }

        hint.textContent = isOverride
          ? 'Keputusan ini berbeda dari rekomendasi sistem. Alasan override wajib diisi minimal 10 karakter.'
          : 'Keputusan ini sesuai rekomendasi sistem. Alasan override tidak diperlukan.';
      };

      radios.forEach((radio) => radio.addEventListener('change', syncDecisionHint));
      syncDecisionHint();
    })();
  </script>
@endpush
