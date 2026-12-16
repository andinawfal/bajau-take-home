@extends('layouts.app')

@section('title', 'Pengajuan Bantuan')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-heading font-semibold text-ink">Pengajuan Bantuan</h1>
        <p class="mt-1 text-body text-muted">
          @if (! $application)
            Lengkapi data dan dokumen di bawah untuk mengajukan bantuan biaya pendidikan.
          @elseif ($application->isEditableByStudent())
            Perbaiki data atau dokumen sesuai catatan operator, lalu kirim ulang pengajuan.
          @else
            Detail pengajuan yang sudah kamu kirim.
          @endif
        </p>
      </div>
      <a href="{{ route('student.dashboard') }}" class="text-body-sm font-medium text-accent underline-offset-2 hover:underline">← Kembali ke dashboard</a>
    </div>

    @if (! $application)
      <form method="POST" action="{{ route('student.application.store') }}" enctype="multipart/form-data" class="grid gap-6">
        @csrf

        <section class="card p-6">
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-subheading font-medium text-ink">Data siswa dan keluarga</h2>
            <p class="text-caption text-muted">Nama akun: <span class="font-medium text-graphite">{{ auth()->user()->name }}</span></p>
          </div>
          <div class="mt-4">
            @include('partials.application-fields')
          </div>
        </section>

        <section class="card p-6">
          <h2 class="text-subheading font-medium text-ink">Dokumen pendukung</h2>
          <p class="mt-1 text-body-sm text-muted">Keempat dokumen wajib diunggah. Operator sekolah akan memeriksa status valid atau tidak valid tiap dokumen.</p>
          <div class="mt-4">
            @include('student.partials.documents', ['documents' => collect(), 'required' => true])
          </div>
        </section>

        <div class="flex flex-wrap justify-end gap-2">
          <a href="{{ route('student.dashboard') }}" class="btn btn-ghost">Batal</a>
          <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
        </div>
      </form>
    @elseif ($application->isEditableByStudent())
      <div class="alert alert-warning mb-0" role="status">
        <p class="font-semibold">Pengajuan perlu revisi</p>
        <p class="mt-1 whitespace-pre-line">{{ $application->operator_notes ?: 'Operator meminta perbaikan data atau dokumen.' }}</p>
      </div>

      <form method="POST" action="{{ route('student.application.update') }}" enctype="multipart/form-data" class="grid gap-6">
        @csrf
        @method('PUT')

        <section class="card p-6">
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-subheading font-medium text-ink">Langkah 1: Perbaiki data dan dokumen</h2>
            <p class="text-caption text-muted">Nama akun: <span class="font-medium text-graphite">{{ auth()->user()->name }}</span></p>
          </div>
          <div class="mt-4">
            @include('partials.application-fields', ['application' => $application])
          </div>

          <h3 class="mt-6 text-subheading font-medium text-ink">Dokumen pendukung</h3>
          <p class="mt-1 text-body-sm text-muted">Ganti hanya dokumen yang perlu diperbaiki. Dokumen yang sudah valid tidak wajib diganti.</p>
          <div class="mt-4">
            @include('student.partials.documents', ['documents' => $documents, 'required' => false])
          </div>
        </section>

        <div class="flex flex-wrap justify-end gap-2">
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>

      <section class="card p-6">
        <h2 class="text-subheading font-medium text-ink">Langkah 2: Kirim ulang pengajuan</h2>
        <p class="mt-1 max-w-2xl text-body text-muted">
          Setelah perubahan tersimpan, klik tombol di bawah agar pengajuan kembali diperiksa operator. Pastikan data dan dokumen sudah benar karena pengajuan tidak bisa diubah lagi selama menunggu verifikasi.
        </p>
        <form method="POST" action="{{ route('student.application.submit') }}" class="mt-4">
          @csrf
          <button type="submit" class="btn btn-primary">Kirim Ulang Pengajuan</button>
        </form>
      </section>
    @else
      @php($status = $application->status)

      <section class="card p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p class="text-caption font-medium text-muted">Status pengajuan</p>
            <div class="mt-2">
              @include('partials.status-badge', ['status' => $status])
            </div>
          </div>
          <div class="text-right text-caption text-muted">
            <p>Dikirim: <span class="font-medium text-graphite">{{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</span></p>
            @if ($application->verified_at)
              <p class="mt-1">Diverifikasi: <span class="font-medium text-graphite">{{ $application->verified_at->translatedFormat('d M Y H:i') }}</span></p>
            @endif
          </div>
        </div>

        <p class="mt-4 max-w-2xl text-body text-muted">
          @switch($status)
            @case(\App\Enums\ApplicationStatus::Submitted)
              Pengajuan sedang menunggu pemeriksaan operator sekolah. Data dan dokumen belum bisa diubah selama proses verifikasi.
              @break
            @case(\App\Enums\ApplicationStatus::Verified)
              Dokumen sudah diverifikasi operator. Pengajuan sedang masuk tahap penilaian awal dan keputusan asesor.
              @break
            @case(\App\Enums\ApplicationStatus::Recommended)
              Pengajuan sudah diputuskan untuk lanjut ke tahap berikutnya. Tim sekolah akan menghubungi untuk langkah selanjutnya.
              @break
            @case(\App\Enums\ApplicationStatus::NotRecommended)
              Pengajuan belum direkomendasikan untuk lanjut pada tahap ini. Kamu bisa menghubungi operator sekolah bila perlu penjelasan.
              @break
            @default
              Status pengajuan sedang diperbarui.
          @endswitch
        </p>
      </section>

      <section class="card p-6">
        <h2 class="text-subheading font-medium text-ink">Data yang diajukan</h2>
        <div class="mt-4">
          @include('partials.student-data', ['application' => $application])
        </div>
      </section>

      <section class="card p-6">
        <h2 class="text-subheading font-medium text-ink">Dokumen pendukung</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
          @foreach (\App\Enums\DocumentType::cases() as $type)
            @php($document = $documents[$type->value] ?? null)
            <div class="rounded-lg border border-line p-4">
              <p class="text-caption font-medium text-graphite">{{ $type->label() }}</p>
              @if ($document)
                <div class="mt-2 flex flex-wrap items-center gap-2">
                  @include('partials.document-status-badge', ['status' => $document->status])
                  <a href="{{ route('documents.show', $document) }}" class="text-caption font-medium text-accent underline underline-offset-2 hover:text-accent-strong">{{ $document->original_name }}</a>
                </div>
                @if ($document->notes)
                  <p class="mt-2 rounded-md bg-paper px-2.5 py-1.5 text-caption text-graphite"><span class="font-medium">Catatan operator:</span> {{ $document->notes }}</p>
                @endif
              @else
                <p class="mt-2 text-caption text-muted">Dokumen belum diunggah.</p>
              @endif
            </div>
          @endforeach
        </div>
      </section>
    @endif
  </div>
@endsection
