@extends('layouts.app')

@section('title', 'Daftar Siswa')

@section('content')
  <div class="mx-auto grid max-w-md gap-6 py-6 sm:py-10">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight text-ink">Daftar akun siswa</h1>
      <p class="mt-1 text-sm text-muted">Setelah mendaftar, kamu bisa mengisi pengajuan bantuan biaya pendidikan.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="card grid gap-4 p-6">
      @csrf
      <div>
        <label for="name" class="label">Nama lengkap</label>
        <input id="name" name="name" type="text" autocomplete="name" maxlength="100" value="{{ old('name') }}" required autofocus class="input" placeholder="Nama sesuai rapor">
        @error('name')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required class="input" placeholder="nama@email.com">
        @error('email')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div>
        <label for="password" class="label">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required class="input">
        <span class="hint">Minimal 8 karakter.</span>
        @error('password')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div>
        <label for="password_confirmation" class="label">Ulangi password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="input">
      </div>

      <button type="submit" class="btn btn-primary btn-block">Daftar sebagai siswa</button>
    </form>

    <p class="text-center text-sm text-muted">
      Sudah punya akun?
      <a href="{{ route('login') }}" class="font-medium text-accent underline underline-offset-2 hover:text-accent-strong">Masuk di sini</a>
    </p>
  </div>
@endsection
