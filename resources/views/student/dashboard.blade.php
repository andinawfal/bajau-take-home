@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('content')
  <div class="grid gap-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight text-ink">Halo, {{ auth()->user()->name }}</h1>
      <p class="mt-1 text-sm text-muted">Pantau status pengajuan bantuan biaya pendidikanmu di sini.</p>
    </div>

    @if (! $application)
      <section class="card p-6 sm:p-8">
        <span class="badge badge-soft">Belum ada pengajuan</span>
        <h2 class="mt-4 text-xl font-semibold tracking-tight text-ink">Ajukan bantuan biaya pendidikan</h2>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
          Lengkapi data diri, data orang tua, dan empat dokumen pendukung. Setelah dikirim, operator sekolah akan memeriksa kelengkapan dokumen sebelum penilaian awal dilakukan.
        </p>

        <ol class="mt-5 grid gap-3 text-sm text-graphite sm:grid-cols-3">
          <li class="rounded-lg border border-line bg-paper p-4">
            <span class="text-xs font-semibold text-ink">1. Isi data</span>
            <p class="mt-1 text-xs leading-relaxed text-muted">Lengkapi data siswa, orang tua, dan kondisi ekonomi keluarga.</p>
          </li>
          <li class="rounded-lg border border-line bg-paper p-4">
            <span class="text-xs font-semibold text-ink">2. Unggah dokumen</span>
            <p class="mt-1 text-xs leading-relaxed text-muted">Siapkan KK, SKTM, bukti penghasilan, dan rapor semester terakhir.</p>
          </li>
          <li class="rounded-lg border border-line bg-paper p-4">
            <span class="text-xs font-semibold text-ink">3. Pantau status</span>
            <p class="mt-1 text-xs leading-relaxed text-muted">Lihat apakah pengajuan menunggu verifikasi, perlu revisi, atau sudah diputuskan.</p>
          </li>
        </ol>

        <div class="mt-6">
          <a href="{{ route('student.application.show') }}" class="btn btn-primary">Mulai Isi Pengajuan</a>
        </div>
      </section>
    @else
      @php
        $status = $application->status;
        $steps = [
            ['label' => 'Pengajuan dikirim', 'done' => true],
            ['label' => 'Verifikasi operator', 'done' => in_array($status, [\App\Enums\ApplicationStatus::Verified, \App\Enums\ApplicationStatus::Recommended, \App\Enums\ApplicationStatus::NotRecommended], true)],
            ['label' => 'Penilaian awal', 'done' => in_array($status, [\App\Enums\ApplicationStatus::Verified, \App\Enums\ApplicationStatus::Recommended, \App\Enums\ApplicationStatus::NotRecommended], true)],
            ['label' => 'Keputusan asesor', 'done' => in_array($status, [\App\Enums\ApplicationStatus::Recommended, \App\Enums\ApplicationStatus::NotRecommended], true)],
        ];
      @endphp

      <section class="card p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <p class="text-xs font-medium text-muted">Status pengajuan saat ini</p>
            <div class="mt-2">
              @include('partials.status-badge', ['status' => $status])
            </div>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted">
              @switch($status)
                @case(\App\Enums\ApplicationStatus::Submitted)
                  Pengajuan sudah dikirim dan sedang menunggu pemeriksaan operator sekolah.
                  @break
                @case(\App\Enums\ApplicationStatus::Revision)
                  Operator meminta perbaikan. Baca catatan di bawah, perbaiki data atau dokumen, lalu kirim ulang pengajuan.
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
              @endswitch
            </p>
          </div>

          <a href="{{ route('student.application.show') }}" class="btn {{ $status === \App\Enums\ApplicationStatus::Revision ? 'btn-primary' : 'btn-ghost' }}">
            {{ $status === \App\Enums\ApplicationStatus::Revision ? 'Perbaiki Pengajuan' : 'Lihat Detail Pengajuan' }}
          </a>
        </div>

        @if ($status === \App\Enums\ApplicationStatus::Revision && $application->operator_notes)
          <div class="alert alert-warning mb-0 mt-5" role="status">
            <p class="font-semibold">Catatan operator:</p>
            <p class="mt-1 whitespace-pre-line">{{ $application->operator_notes }}</p>
          </div>
        @endif
      </section>

      <section class="card p-6">
        <h2 class="text-base font-semibold text-ink">Ringkasan pengajuan</h2>
        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <dt class="text-xs text-muted">NISN</dt>
            <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $application->nisn }}</dd>
          </div>
          <div>
            <dt class="text-xs text-muted">Kelas</dt>
            <dd class="mt-0.5 font-medium text-ink">{{ $application->class_name }}</dd>
          </div>
          <div>
            <dt class="text-xs text-muted">Tanggal kirim</dt>
            <dd class="mt-0.5 font-medium text-ink">{{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
          </div>
          <div>
            <dt class="text-xs text-muted">Dokumen</dt>
            <dd class="mt-0.5 font-medium text-ink">{{ $application->documents->count() }} dari 4 dokumen</dd>
          </div>
        </dl>
      </section>

      <section class="card p-6">
        <h2 class="text-base font-semibold text-ink">Tahapan pengajuan</h2>
        <ol class="mt-4 grid gap-3 sm:grid-cols-4">
          @foreach ($steps as $step)
            <li class="flex items-center gap-3 rounded-lg border border-line p-3 text-sm {{ $step['done'] ? 'bg-white' : 'bg-paper' }}">
              <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $step['done'] ? 'bg-ink text-white' : 'border border-line bg-white text-muted' }}">
                {{ $step['done'] ? '✓' : $loop->iteration }}
              </span>
              <span class="{{ $step['done'] ? 'font-medium text-ink' : 'text-muted' }}">{{ $step['label'] }}</span>
            </li>
          @endforeach
        </ol>
      </section>
    @endif
  </div>
@endsection
