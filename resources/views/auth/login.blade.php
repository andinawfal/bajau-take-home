@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
  <div class="mx-auto grid max-w-md gap-6 py-6 sm:py-10">
    <div>
      <h1 class="text-heading font-semibold text-ink">Masuk ke SiBantu</h1>
      <p class="mt-1 text-body text-muted">Kelola pengajuan bantuan biaya pendidikan dari satu tempat.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="card grid gap-4 p-6">
      @csrf
      <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required autofocus class="input" placeholder="nama@sekolah.sch.id">
        @error('email')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div>
        <label for="password" class="label">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
        @error('password')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <label class="flex items-center gap-2 text-body-sm text-graphite">
        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-line text-ink">
        Ingat saya di perangkat ini
      </label>

      <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <p class="text-center text-body-sm text-muted">
      Belum punya akun siswa?
      <a href="{{ route('register') }}" class="font-medium text-accent underline underline-offset-2 hover:text-accent-strong">Daftar sebagai siswa</a>
    </p>

    <details class="card p-4 text-body-sm">
      <summary class="cursor-pointer font-medium text-ink">Lihat akun demo</summary>
      <div class="mt-3 grid gap-1.5 text-caption text-muted">
        <p><code class="rounded bg-paper px-1.5 py-0.5 text-graphite">student@demo.test</code> atau <code class="rounded bg-paper px-1.5 py-0.5 text-graphite">student.revision@demo.test</code> · siswa</p>
        <p><code class="rounded bg-paper px-1.5 py-0.5 text-graphite">operator@demo.test</code> · operator sekolah</p>
        <p><code class="rounded bg-paper px-1.5 py-0.5 text-graphite">assessor@demo.test</code> · asesor</p>
        <p class="mt-1">Semua akun demo memakai password <code class="rounded bg-paper px-1.5 py-0.5 text-graphite">password</code>.</p>
      </div>
    </details>
  </div>
@endsection
