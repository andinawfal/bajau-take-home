@extends('layouts.app')

@section('title', 'Penilaian Pengajuan')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-heading font-semibold text-ink">Penilaian Pengajuan</h1>
        <p class="mt-1 text-body text-muted">Pengajuan terverifikasi diurutkan dari skor tertinggi. Skor sama diurutkan dari waktu kirim paling awal.</p>
      </div>
      <a href="{{ route('assessor.reports.export') }}" class="btn btn-ghost">Unduh Rekap CSV</a>
    </div>

    <nav aria-label="Filter keputusan" class="flex flex-wrap gap-2">
      <a href="{{ route('assessor.applications.index') }}" class="btn btn-sm {{ $tab === 'pending' ? 'btn-primary' : 'btn-ghost' }}" @if ($tab === 'pending') aria-current="page" @endif>
        Belum Diputuskan ({{ $pendingCount }})
      </a>
      <a href="{{ route('assessor.applications.index', ['tab' => 'decided']) }}" class="btn btn-sm {{ $tab === 'decided' ? 'btn-primary' : 'btn-ghost' }}" @if ($tab === 'decided') aria-current="page" @endif>
        Sudah Diputuskan ({{ $decidedCount }})
      </a>
    </nav>

    <section class="card min-w-0 overflow-hidden" aria-labelledby="assessor-list-heading">
      <h2 id="assessor-list-heading" class="sr-only">{{ $tab === 'pending' ? 'Daftar belum diputuskan' : 'Daftar sudah diputuskan' }}</h2>

      @if ($applications->isEmpty())
        <div class="p-8 text-center">
          <h3 class="text-heading-sm font-semibold text-ink">{{ $tab === 'pending' ? 'Tidak ada pengajuan yang menunggu' : 'Belum ada keputusan asesor' }}</h3>
          <p class="mx-auto mt-1 max-w-md text-body-sm text-muted">
            {{ $tab === 'pending' ? 'Semua pengajuan terverifikasi sudah diputuskan atau belum ada yang diverifikasi operator.' : 'Keputusan asesor yang sudah disimpan akan muncul di sini.' }}
          </p>
          @if ($tab === 'pending' && $decidedCount > 0)
            <a href="{{ route('assessor.applications.index', ['tab' => 'decided']) }}" class="btn btn-ghost mt-4">Lihat yang sudah diputuskan</a>
          @endif
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-line text-body-sm">
            <thead class="bg-paper">
              @if ($tab === 'pending')
                <tr>
                  <th scope="col" class="table-th">#</th>
                  <th scope="col" class="table-th">Siswa</th>
                  <th scope="col" class="table-th">Skor</th>
                  <th scope="col" class="table-th">Rekomendasi Sistem</th>
                  <th scope="col" class="table-th">Dikirim</th>
                  <th scope="col" class="table-th text-right">Aksi</th>
                </tr>
              @else
                <tr>
                  <th scope="col" class="table-th">#</th>
                  <th scope="col" class="table-th">Siswa</th>
                  <th scope="col" class="table-th">Skor</th>
                  <th scope="col" class="table-th">Keputusan</th>
                  <th scope="col" class="table-th">Override</th>
                  <th scope="col" class="table-th">Diputuskan</th>
                  <th scope="col" class="table-th text-right">Aksi</th>
                </tr>
              @endif
            </thead>
            <tbody class="divide-y divide-line bg-white">
              @foreach ($applications as $application)
                @php
                  $categoryTone = match ($application->assessment->category) {
                      \App\Enums\RecommendationCategory::Priority => 'badge-success',
                      \App\Enums\RecommendationCategory::Considered => 'badge-info',
                      \App\Enums\RecommendationCategory::NotEligible => 'badge-soft',
                  };
                @endphp
                <tr>
                  <td class="table-td tabular-nums text-muted">{{ $applications->firstItem() + $loop->index }}</td>
                  <td class="table-td">
                    <p class="font-medium text-ink">{{ $application->user->name }}</p>
                    <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }} · {{ $application->class_name }}</p>
                  </td>
                  <td class="table-td">
                    <p class="font-semibold tabular-nums text-ink">{{ number_format($application->assessment->final_score, 2, ',', '.') }}</p>
                    <p class="mt-0.5 text-caption text-muted">{{ $application->assessment->category->label() }}</p>
                  </td>

                  @if ($tab === 'pending')
                    <td class="table-td">
                      <span class="badge {{ $categoryTone }}">{{ $application->assessment->system_recommendation->recommendationLabel() }}</span>
                    </td>
                    <td class="table-td whitespace-nowrap text-caption text-muted">
                      {{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}
                    </td>
                  @else
                    <td class="table-td whitespace-nowrap">
                      <span class="font-medium text-ink">{{ $application->decision?->decision?->label() ?? '-' }}</span>
                    </td>
                    <td class="table-td">
                      @if ($application->decision?->is_override)
                        <span class="badge badge-warning">Override</span>
                      @else
                        <span class="badge badge-neutral">Sesuai</span>
                      @endif
                    </td>
                    <td class="table-td whitespace-nowrap text-caption text-muted">
                      {{ $application->decision?->decided_at?->translatedFormat('d M Y H:i') ?? '-' }}
                    </td>
                  @endif

                  <td class="table-td text-right">
                    <a href="{{ route('assessor.applications.show', $application) }}" class="btn btn-ghost btn-sm">
                      {{ $tab === 'pending' ? 'Buka Penilaian' : 'Lihat Detail' }}
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="border-t border-line px-4 pb-4 sm:px-6">
          {{ $applications->links('partials.pagination') }}
        </div>
      @endif
    </section>
  </div>
@endsection
