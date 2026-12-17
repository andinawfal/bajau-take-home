@extends('layouts.app')

@section('title', 'Pengajuan Masuk')

@section('content')
  <div class="grid gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-heading font-semibold text-ink">Pengajuan Masuk</h1>
        <p class="mt-1 text-body text-muted">Total {{ $total }} pengajuan tercatat. Cari berdasarkan nama atau NISN, atau filter status.</p>
      </div>
      <a href="{{ route('operator.reports.export') }}" class="btn btn-ghost">Unduh Rekap CSV</a>
    </div>

    <form method="GET" action="{{ route('operator.applications.index') }}" class="card grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_220px_auto_auto] sm:items-end">
      <div>
        <label for="search" class="label">Cari siswa</label>
        <input id="search" name="q" type="search" value="{{ $search }}" placeholder="Nama atau NISN" class="input">
      </div>
      <div>
        <label for="status-filter" class="label">Status</label>
        <select id="status-filter" name="status" class="input">
          <option value="">Semua status</option>
          @foreach (\App\Enums\ApplicationStatus::cases() as $status)
            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
          @endforeach
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Terapkan</button>
      @if ($search !== '' || $statusFilter !== '')
        <a href="{{ route('operator.applications.index') }}" class="btn btn-ghost">Reset</a>
      @endif
    </form>

    <section class="card min-w-0 overflow-hidden" aria-labelledby="applications-heading">
      <h2 id="applications-heading" class="sr-only">Daftar pengajuan</h2>

      @if ($applications->isEmpty())
        <div class="p-8 text-center">
          <h3 class="text-heading-sm font-semibold text-ink">Tidak ada pengajuan yang cocok</h3>
          <p class="mx-auto mt-1 max-w-md text-body-sm text-muted">Coba ubah kata kunci pencarian atau pilih status lain.</p>
          <a href="{{ route('operator.applications.index') }}" class="btn btn-ghost mt-4">Lihat semua pengajuan</a>
        </div>
      @else
        <div class="hidden overflow-x-auto sm:block">
          <table class="min-w-full divide-y divide-line text-body-sm">
            <thead class="bg-paper">
              <tr>
                <th scope="col" class="table-th">Siswa</th>
                <th scope="col" class="table-th">Kelas</th>
                <th scope="col" class="table-th">Status</th>
                <th scope="col" class="table-th">Skor</th>
                <th scope="col" class="table-th">Dikirim</th>
                <th scope="col" class="table-th text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line bg-white">
              @foreach ($applications as $application)
                <tr>
                  <td class="table-td">
                    <p class="font-medium text-ink">{{ $application->user->name }}</p>
                    <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }}</p>
                  </td>
                  <td class="table-td whitespace-nowrap">{{ $application->class_name }}</td>
                  <td class="table-td">
                    @include('partials.status-badge', ['status' => $application->status])
                  </td>
                  <td class="table-td tabular-nums">
                    @if ($application->assessment)
                      <span class="font-medium text-ink">{{ number_format($application->assessment->final_score, 2, ',', '.') }}</span>
                      <span class="block text-caption text-muted">{{ $application->assessment->category->label() }}</span>
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                  <td class="table-td whitespace-nowrap text-caption text-muted">
                    {{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}
                  </td>
                  <td class="table-td text-right">
                    <a href="{{ route('operator.applications.show', $application) }}" class="btn btn-ghost btn-sm">Lihat Detail</a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="grid gap-3 p-4 sm:hidden">
          @foreach ($applications as $application)
            <article class="rounded-lg border border-line bg-white p-4">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="font-medium text-ink">{{ $application->user->name }}</p>
                  <p class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->nisn }}</p>
                </div>
                @include('partials.status-badge', ['status' => $application->status])
              </div>
              <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-line pt-3 text-body-sm">
                <div>
                  <dt class="text-caption text-muted">Kelas</dt>
                  <dd class="mt-0.5 font-medium text-graphite">{{ $application->class_name }}</dd>
                </div>
                <div>
                  <dt class="text-caption text-muted">Skor</dt>
                  <dd class="mt-0.5 tabular-nums">
                    @if ($application->assessment)
                      <span class="font-medium text-ink">{{ number_format($application->assessment->final_score, 2, ',', '.') }}</span>
                      <span class="block text-caption text-muted">{{ $application->assessment->category->label() }}</span>
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </dd>
                </div>
                <div class="col-span-2">
                  <dt class="text-caption text-muted">Dikirim</dt>
                  <dd class="mt-0.5 text-caption tabular-nums text-muted">{{ $application->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                </div>
              </dl>
              <a href="{{ route('operator.applications.show', $application) }}" class="btn btn-ghost btn-sm btn-block mt-3">Lihat Detail</a>
            </article>
          @endforeach
        </div>

        <div class="border-t border-line px-4 pb-4 sm:px-6">
          {{ $applications->links('partials.pagination') }}
        </div>
      @endif
    </section>
  </div>
@endsection
