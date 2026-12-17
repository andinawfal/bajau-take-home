@extends('layouts.app')

@section('title', 'Dashboard Operator')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-heading font-semibold text-ink">Dashboard Operator</h1>
        <p class="mt-1 text-body text-muted">Pantau pengajuan masuk, verifikasi dokumen, dan kelola bobot penilaian.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <a href="{{ route('operator.criteria.edit') }}" class="btn btn-ghost">Kelola Kriteria</a>
        <a href="{{ route('operator.reports.export') }}" class="btn btn-primary">Unduh Rekap CSV</a>
      </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
      <a href="{{ route('operator.applications.index') }}" class="rounded-xl border border-ink bg-ink p-4 text-white no-underline shadow-card transition-opacity hover:opacity-90">
        <p class="text-caption font-medium text-white/70">Total Pengajuan</p>
        <p class="mt-1 text-heading font-semibold tabular-nums">{{ $total }}</p>
      </a>
      @foreach (\App\Enums\ApplicationStatus::cases() as $status)
        <a href="{{ route('operator.applications.index', ['status' => $status->value]) }}" class="card p-4 text-graphite no-underline transition-shadow hover:shadow-md">
          <p class="text-caption font-medium text-muted">{{ $status->label() }}</p>
          <p class="mt-1 text-heading font-semibold tabular-nums text-ink">{{ $statusCounts[$status->value] ?? 0 }}</p>
        </a>
      @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
      <section class="card min-w-0 p-6 lg:col-span-2" aria-labelledby="recent-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 id="recent-heading" class="text-subheading font-medium text-ink">Pengajuan terbaru</h2>
          <a href="{{ route('operator.applications.index') }}" class="text-body-sm font-medium text-accent underline-offset-2 hover:underline">Lihat semua</a>
        </div>

        @if ($recentApplications->isEmpty())
          <p class="mt-4 text-body-sm text-muted">Belum ada pengajuan yang masuk.</p>
        @else
          <div class="mt-4 hidden overflow-x-auto rounded-lg border border-line sm:block">
            <table class="min-w-full divide-y divide-line text-body-sm">
              <thead class="bg-paper">
                <tr>
                  <th scope="col" class="table-th">Siswa</th>
                  <th scope="col" class="table-th">Status</th>
                  <th scope="col" class="table-th">Dikirim</th>
                  <th scope="col" class="table-th text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-line bg-white">
                @foreach ($recentApplications as $application)
                  <tr>
                    <td class="table-td">
                      <p class="font-medium text-ink">{{ $application->user->name }}</p>
                      <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }} · {{ $application->class_name }}</p>
                    </td>
                    <td class="table-td">
                      @include('partials.status-badge', ['status' => $application->status])
                    </td>
                    <td class="table-td whitespace-nowrap text-caption text-muted">
                      {{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}
                    </td>
                    <td class="table-td text-right">
                      <a href="{{ route('operator.applications.show', $application) }}" class="btn btn-ghost btn-sm">Buka</a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="mt-4 grid gap-3 sm:hidden">
            @foreach ($recentApplications as $application)
              <article class="rounded-lg border border-line bg-white p-4">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="font-medium text-ink">{{ $application->user->name }}</p>
                    <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }} · {{ $application->class_name }}</p>
                  </div>
                  @include('partials.status-badge', ['status' => $application->status])
                </div>
                <div class="mt-3 border-t border-line pt-3">
                  <p class="text-caption text-muted">Dikirim</p>
                  <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</p>
                </div>
                <a href="{{ route('operator.applications.show', $application) }}" class="btn btn-ghost btn-sm btn-block mt-3">Buka</a>
              </article>
            @endforeach
          </div>
        @endif
      </section>

      <aside class="card p-6">
        <h2 class="text-subheading font-medium text-ink">Aksi cepat</h2>
        <div class="mt-4 grid gap-2">
          <a href="{{ route('operator.applications.index', ['status' => \App\Enums\ApplicationStatus::Submitted->value]) }}" class="btn btn-ghost btn-block">Periksa Pengajuan Baru</a>
          <a href="{{ route('operator.criteria.edit') }}" class="btn btn-ghost btn-block">Atur Bobot Kriteria</a>
          <a href="{{ route('operator.reports.export') }}" class="btn btn-soft btn-block">Unduh Rekap CSV</a>
        </div>
        <p class="mt-4 text-body-sm text-muted">
          Tombol verifikasi dan hitung skor aktif setelah keempat dokumen pengajuan berstatus valid.
        </p>
      </aside>
    </div>
  </div>
@endsection
