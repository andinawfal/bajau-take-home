@extends('layouts.app')

@section('title', 'Dashboard Asesor')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-heading font-semibold text-ink">Dashboard Asesor</h1>
        <p class="mt-1 text-body text-muted">Tinjau skor dan rekomendasi awal, lalu putuskan siapa yang lanjut ke survei rumah.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <a href="{{ route('assessor.applications.index') }}" class="btn btn-ghost">Lihat Semua Penilaian</a>
        <a href="{{ route('assessor.reports.export') }}" class="btn btn-primary">Unduh Rekap CSV</a>
      </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <a href="{{ route('assessor.applications.index') }}" class="card p-5 text-graphite no-underline">
        <p class="text-caption font-medium text-muted">Belum Diputuskan</p>
        <p class="mt-1 text-heading font-semibold tabular-nums text-ink">{{ $pendingCount }}</p>
        <p class="mt-1 text-body-sm text-muted">Pengajuan terverifikasi menunggu keputusan</p>
      </a>
      <a href="{{ route('assessor.applications.index', ['tab' => 'decided']) }}" class="card p-5 text-graphite no-underline">
        <p class="text-caption font-medium text-muted">Sudah Diputuskan</p>
        <p class="mt-1 text-heading font-semibold tabular-nums text-ink">{{ $decidedCount }}</p>
        <p class="mt-1 text-body-sm text-muted">Total keputusan asesor tersimpan</p>
      </a>
      <div class="card p-5">
        <p class="text-caption font-medium text-muted">Direkomendasikan</p>
        <p class="mt-1 text-heading font-semibold tabular-nums text-success">{{ $recommendedCount }}</p>
        <p class="mt-1 text-body-sm text-muted">Lanjut survei rumah</p>
      </div>
      <div class="card p-5">
        <p class="text-caption font-medium text-muted">Tidak Direkomendasikan</p>
        <p class="mt-1 text-heading font-semibold tabular-nums text-graphite">{{ $notRecommendedCount }}</p>
        <p class="mt-1 text-body-sm text-muted">Tidak lanjut ke tahap berikutnya</p>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
      <section class="card min-w-0 p-6 lg:col-span-2" aria-labelledby="top-pending-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 id="top-pending-heading" class="text-subheading font-medium text-ink">Skor tertinggi yang menunggu keputusan</h2>
          <a href="{{ route('assessor.applications.index') }}" class="text-body-sm font-medium text-accent underline-offset-2 hover:underline">Buka daftar lengkap</a>
        </div>

        @if ($topPending->isEmpty())
          <p class="mt-4 text-body-sm text-muted">Belum ada pengajuan terverifikasi yang menunggu keputusan.</p>
        @else
          <div class="mt-4 hidden overflow-x-auto rounded-lg border border-line sm:block">
            <table class="min-w-full divide-y divide-line text-body-sm">
              <thead class="bg-paper">
                <tr>
                  <th scope="col" class="table-th">Peringkat</th>
                  <th scope="col" class="table-th">Siswa</th>
                  <th scope="col" class="table-th">Skor</th>
                  <th scope="col" class="table-th">Kategori</th>
                  <th scope="col" class="table-th text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-line bg-white">
                @foreach ($topPending as $application)
                  @php
                    $categoryTone = match ($application->assessment->category) {
                        \App\Enums\RecommendationCategory::Priority => 'badge-success',
                        \App\Enums\RecommendationCategory::Considered => 'badge-info',
                        \App\Enums\RecommendationCategory::NotEligible => 'badge-soft',
                    };
                  @endphp
                  <tr>
                    <td class="table-td tabular-nums font-medium text-ink">{{ $loop->iteration }}</td>
                    <td class="table-td">
                      <p class="font-medium text-ink">{{ $application->user->name }}</p>
                      <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }} · {{ $application->class_name }}</p>
                    </td>
                    <td class="table-td tabular-nums font-semibold text-ink">{{ number_format($application->assessment->final_score, 2, ',', '.') }}</td>
                    <td class="table-td">
                      <span class="badge {{ $categoryTone }}">{{ $application->assessment->category->label() }}</span>
                    </td>
                    <td class="table-td text-right">
                      <a href="{{ route('assessor.applications.show', $application) }}" class="btn btn-ghost btn-sm">Buka</a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="mt-4 grid gap-3 sm:hidden">
            @foreach ($topPending as $application)
              @php
                $categoryTone = match ($application->assessment->category) {
                    \App\Enums\RecommendationCategory::Priority => 'badge-success',
                    \App\Enums\RecommendationCategory::Considered => 'badge-info',
                    \App\Enums\RecommendationCategory::NotEligible => 'badge-soft',
                };
              @endphp
              <article class="rounded-lg border border-line bg-white p-4">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex min-w-0 items-start gap-2">
                    <span class="mt-0.5 inline-flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full bg-ink px-1.5 text-caption font-medium tabular-nums text-white">{{ $loop->iteration }}</span>
                    <div class="min-w-0">
                      <p class="font-medium text-ink">{{ $application->user->name }}</p>
                      <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }} · {{ $application->class_name }}</p>
                    </div>
                  </div>
                  <span class="badge {{ $categoryTone }} shrink-0">{{ $application->assessment->category->label() }}</span>
                </div>
                <div class="mt-3 border-t border-line pt-3">
                  <p class="text-caption text-muted">Skor</p>
                  <p class="mt-0.5 text-subheading font-semibold tabular-nums text-ink">{{ number_format($application->assessment->final_score, 2, ',', '.') }}</p>
                </div>
                <a href="{{ route('assessor.applications.show', $application) }}" class="btn btn-ghost btn-sm btn-block mt-3">Buka</a>
              </article>
            @endforeach
          </div>
        @endif
      </section>

      <aside class="card p-6">
        <h2 class="text-subheading font-medium text-ink">Panduan keputusan</h2>
        <ul class="mt-3 grid gap-2.5 text-body-sm text-muted">
          <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span><span>Pengajuan diurutkan dari skor tertinggi. Jika skor sama, waktu kirim paling awal didahulukan.</span></li>
          <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span><span>Skor pra-survei adalah rekomendasi awal, bukan keputusan akhir sekolah.</span></li>
          <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span><span>Keputusan yang berbeda dari rekomendasi sistem wajib menyertakan alasan override.</span></li>
          <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span><span>Keputusan asesor bersifat final dan hanya bisa disimpan satu kali per pengajuan.</span></li>
        </ul>
      </aside>
    </div>
  </div>
@endsection
