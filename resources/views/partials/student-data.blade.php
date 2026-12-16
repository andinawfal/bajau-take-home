<dl class="grid gap-x-6 gap-y-4 text-body-sm sm:grid-cols-2 lg:grid-cols-3">
  <div>
    <dt class="text-caption text-muted">Nama siswa</dt>
    <dd class="mt-0.5 font-medium text-ink">{{ $application->user->name }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">NISN</dt>
    <dd class="mt-0.5 tabular-nums text-graphite">{{ $application->nisn }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Kelas</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->class_name }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Tanggal lahir</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->date_of_birth?->translatedFormat('d M Y') ?? '-' }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Nomor HP / WhatsApp</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->phone_number }}</dd>
  </div>
  <div class="sm:col-span-2 lg:col-span-3">
    <dt class="text-caption text-muted">Alamat lengkap</dt>
    <dd class="mt-0.5 whitespace-pre-line text-graphite">{{ $application->address }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Nama orang tua / wali</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->parent_name }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Pekerjaan orang tua / wali</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->parent_occupation }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Penghasilan per bulan</dt>
    <dd class="mt-0.5 tabular-nums text-graphite">Rp{{ number_format($application->monthly_income, 0, ',', '.') }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Jumlah tanggungan</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->dependents_count }} orang</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Kondisi tempat tinggal</dt>
    <dd class="mt-0.5 text-graphite">{{ $application->housing_condition->label() }}</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Jarak rumah ke sekolah</dt>
    <dd class="mt-0.5 tabular-nums text-graphite">{{ number_format($application->distance_km, 2, ',', '.') }} km</dd>
  </div>
  <div>
    <dt class="text-caption text-muted">Rata-rata rapor</dt>
    <dd class="mt-0.5 tabular-nums text-graphite">{{ number_format($application->report_average, 2, ',', '.') }}</dd>
  </div>
</dl>
