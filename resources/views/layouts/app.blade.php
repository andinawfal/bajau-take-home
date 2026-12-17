<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SiBantu') | SiBantu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  </head>
  <body>
    <a class="skip-link" href="#main">Lewati ke konten utama</a>

    <header class="bg-paper">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-5 sm:px-6">
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex items-baseline gap-2 no-underline">
          <span class="text-subheading font-semibold text-ink">SiBantu</span>
          <span class="hidden text-caption text-muted lg:inline">Bantuan biaya pendidikan</span>
        </a>

        @auth
          @php($role = auth()->user()->role)
          <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-1 md:ms-auto md:me-10">
            @if ($role === \App\Enums\UserRole::Student)
              <a href="{{ route('student.dashboard') }}" class="nav-link {{ request()->routeIs('student.dashboard') ? 'nav-link-active' : '' }}">Dashboard</a>
              <a href="{{ route('student.application.show') }}" class="nav-link {{ request()->routeIs('student.application.*') ? 'nav-link-active' : '' }}">Pengajuan</a>
            @elseif ($role === \App\Enums\UserRole::Operator)
              <a href="{{ route('operator.dashboard') }}" class="nav-link {{ request()->routeIs('operator.dashboard') ? 'nav-link-active' : '' }}">Dashboard</a>
              <a href="{{ route('operator.applications.index') }}" class="nav-link {{ request()->routeIs('operator.applications.*') ? 'nav-link-active' : '' }}">Pengajuan</a>
              <a href="{{ route('operator.criteria.edit') }}" class="nav-link {{ request()->routeIs('operator.criteria.*') ? 'nav-link-active' : '' }}">Kriteria</a>
            @elseif ($role === \App\Enums\UserRole::Assessor)
              <a href="{{ route('assessor.dashboard') }}" class="nav-link {{ request()->routeIs('assessor.dashboard') ? 'nav-link-active' : '' }}">Dashboard</a>
              <a href="{{ route('assessor.applications.index') }}" class="nav-link {{ request()->routeIs('assessor.applications.*') ? 'nav-link-active' : '' }}">Penilaian</a>
              <a href="{{ route('assessor.reports.export') }}" class="nav-link">Unduh CSV</a>
            @endif
          </nav>

          <div class="group relative ms-auto flex items-center md:ms-0">
            <span class="hidden max-w-[14rem] truncate rounded-full border border-line bg-white px-3 py-1 text-caption text-graphite md:inline-block">
              {{ $role->label() }} · {{ auth()->user()->name }}
            </span>
            <form method="POST" action="{{ route('logout') }}" class="m-0 md:absolute md:end-0 md:top-full md:z-30 md:flex md:w-full md:justify-end md:pt-2 md:pointer-events-none md:opacity-0 md:transition-opacity md:duration-150 md:group-hover:pointer-events-auto md:group-hover:opacity-100 md:group-focus-within:pointer-events-auto md:group-focus-within:opacity-100">
              @csrf
              <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
            </form>
          </div>
        @endauth
      </div>
    </header>

    <main id="main" tabindex="-1" class="mx-auto w-full max-w-6xl px-4 pb-12 sm:px-6">
      @include('partials.flash')
      @yield('content')
    </main>

    <footer class="border-t border-line">
      <div class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-caption text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <p>SiBantu · Aplikasi demo seleksi awal bantuan biaya pendidikan.</p>
        <p>Seluruh data dan dokumen bersifat sintetis.</p>
      </div>
    </footer>

    @stack('scripts')
  </body>
</html>
