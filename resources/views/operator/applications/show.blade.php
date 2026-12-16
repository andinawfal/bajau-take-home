@extends('layouts.app')

@section('title', 'Detail Pengajuan')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <a href="{{ route('operator.applications.index') }}" class="text-body-sm font-medium text-accent underline-offset-2 hover:underline">← Kembali ke daftar pengajuan</a>
        <h1 class="mt-2 text-heading font-semibold text-ink">Detail Pengajuan</h1>
        <p class="mt-1 text-body text-muted">{{ $application->user->name }} · NISN {{ $application->nisn }} · Kelas {{ $application->class_name }}</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        @include('partials.status-badge', ['status' => $application->status])
      </div>
    </div>

    <section class="card p-6">
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h2 class="text-subheading font-medium text-ink">Ringkasan proses</h2>
          <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-caption text-muted">
            <span>Dikirim: <strong class="font-medium text-graphite">{{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</strong></span>
            @if ($application->verified_at)
              <span>Diverifikasi: <strong class="font-medium text-graphite">{{ $application->verified_at->translatedFormat('d M Y H:i') }}</strong></span>
            @endif
          </div>
        </div>
      </div>

      @if ($application->status === \App\Enums\ApplicationStatus::Revision)
        <div class="alert alert-warning mb-0 mt-4">
          <p class="font-semibold">Menunggu siswa memperbaiki pengajuan</p>
          <p class="mt-1 whitespace-pre-line">{{ $application->operator_notes }}</p>
        </div>
      @elseif ($application->status === \App\Enums\ApplicationStatus::Verified)
        <div class="alert alert-info mb-0 mt-4">
          Pengajuan sudah diverifikasi dan menunggu keputusan asesor. Data, dokumen, dan skor tidak bisa diubah lagi.
        </div>
      @elseif ($application->status->isDecided())
        <div class="alert alert-success mb-0 mt-4">
          Pengajuan sudah diputuskan asesor.
        </div>
      @endif

      @if ($application->status === \App\Enums\ApplicationStatus::Submitted)
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
          <div class="rounded-lg border border-line bg-paper p-4">
            <h3 class="text-subheading font-medium text-ink">Verifikasi & Hitung Skor</h3>
            <p class="mt-1 text-body-sm text-muted">Pastikan keempat dokumen valid. Sistem akan menghitung skor, kategori, dan rekomendasi awal lalu menyimpan breakdown-nya.</p>
            @if ($application->hasAllValidDocuments())
              <form method="POST" action="{{ route('operator.applications.verify', $application) }}" class="mt-3">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-primary">Verifikasi & Hitung Skor</button>
              </form>
            @else
              <button type="button" class="btn btn-primary mt-3" disabled>Verifikasi & Hitung Skor</button>
              <p class="mt-2 text-caption font-medium text-warning">Keempat dokumen harus berstatus valid sebelum verifikasi.</p>
            @endif
          </div>

          <form method="POST" action="{{ route('operator.applications.revision', $application) }}" class="rounded-lg border border-line bg-white p-4">
            @csrf
            @method('PATCH')
            <label for="operator_notes" class="label !text-graphite">Minta Revisi</label>
            <textarea id="operator_notes" name="operator_notes" rows="2" maxlength="1000" required class="input" placeholder="Jelaskan data atau dokumen yang perlu diperbaiki siswa">{{ old('operator_notes') }}</textarea>
            <span class="hint">Catatan wajib diisi dan akan tampil ke siswa.</span>
            <button type="submit" class="btn btn-ghost mt-3">Minta Revisi</button>
          </form>
        </div>
      @endif
    </section>

    @if ($application->assessment)
      @include('partials.score-breakdown', ['assessment' => $application->assessment])
    @endif

    @include('partials.decision-summary', ['application' => $application])

    <section class="card p-6">
      <h2 class="text-subheading font-medium text-ink">Data pengajuan</h2>

      @if ($application->status === \App\Enums\ApplicationStatus::Submitted)
        <p class="mt-1 text-body-sm text-muted">Operator bisa mengoreksi data saat pengajuan menunggu verifikasi. Perubahan akan dipakai saat skor dihitung.</p>
        <form method="POST" action="{{ route('operator.applications.update', $application) }}" class="mt-4 grid gap-4">
          @csrf
          @method('PATCH')
          @include('partials.application-fields', ['application' => $application])
          <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">Simpan Koreksi Data</button>
          </div>
        </form>
      @else
        <div class="mt-4">
          @include('partials.student-data', ['application' => $application])
        </div>
      @endif
    </section>

    <section class="card p-6" aria-labelledby="documents-heading">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="documents-heading" class="text-subheading font-medium text-ink">Dokumen pendukung</h2>
        <p class="text-caption text-muted">4 dokumen wajib · validasi tersedia saat menunggu verifikasi</p>
      </div>

      <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @foreach (\App\Enums\DocumentType::cases() as $type)
          @php($document = $documents[$type->value] ?? null)
          <div class="rounded-lg border border-line p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div>
                <h3 class="text-subheading font-medium text-ink">{{ $type->label() }}</h3>
                <p class="mt-0.5 text-body-sm text-muted">{{ $type->description() }}</p>
              </div>
              @if ($document)
                @include('partials.document-status-badge', ['status' => $document->status])
              @endif
            </div>

            @if ($document)
              <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-caption">
                <a href="{{ route('documents.show', $document) }}" class="font-medium text-accent underline underline-offset-2 hover:text-accent-strong">{{ $document->original_name }}</a>
                <span class="text-muted">({{ number_format($document->size / 1024, 0, ',', '.') }} KB)</span>
              </p>
              @if ($document->notes)
                <p class="mt-2 rounded-md bg-paper px-2.5 py-1.5 text-caption text-graphite"><span class="font-medium">Catatan:</span> {{ $document->notes }}</p>
              @endif

              @if ($application->status === \App\Enums\ApplicationStatus::Submitted)
                <form method="POST" action="{{ route('operator.documents.validate', $document) }}" class="mt-3 grid gap-3 sm:grid-cols-[140px_minmax(0,1fr)_auto] sm:items-end">
                  @csrf
                  @method('PATCH')
                  <div>
                    <label for="doc-status-{{ $document->id }}" class="label">Status</label>
                    <select id="doc-status-{{ $document->id }}" name="status" class="input">
                      <option value="valid" @selected($document->status === \App\Enums\DocumentStatus::Valid)>Valid</option>
                      <option value="invalid" @selected($document->status === \App\Enums\DocumentStatus::Invalid)>Tidak Valid</option>
                    </select>
                  </div>
                  <div>
                    <label for="doc-notes-{{ $document->id }}" class="label">Catatan (wajib jika tidak valid)</label>
                    <input id="doc-notes-{{ $document->id }}" name="notes" type="text" maxlength="500" value="{{ $document->notes }}" class="input" placeholder="Contoh: SKTM tidak terbaca">
                  </div>
                  <button type="submit" class="btn btn-ghost">Simpan</button>
                </form>
              @endif
            @else
              <p class="mt-3 text-caption text-muted">Dokumen belum diunggah.</p>
            @endif
          </div>
        @endforeach
      </div>
    </section>
  </div>
@endsection
