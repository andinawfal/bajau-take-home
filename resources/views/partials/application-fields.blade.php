@php($application = $application ?? null)

<div class="grid gap-4 sm:grid-cols-2">
  <div>
    <label for="nisn" class="label">NISN <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="nisn" name="nisn" type="text" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="{{ old('nisn', $application?->nisn) }}" placeholder="10 digit NISN" required class="input">
    @error('nisn')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="class_name" class="label">Kelas <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="class_name" name="class_name" type="text" maxlength="30" value="{{ old('class_name', $application?->class_name) }}" placeholder="Contoh: XII IPA 1" required class="input">
    @error('class_name')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="date_of_birth" class="label">Tanggal lahir <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="date_of_birth" name="date_of_birth" type="date" max="{{ now()->format('Y-m-d') }}" value="{{ old('date_of_birth', $application?->date_of_birth?->format('Y-m-d')) }}" required class="input">
    @error('date_of_birth')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="phone_number" class="label">Nomor HP / WhatsApp <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="phone_number" name="phone_number" type="tel" maxlength="20" value="{{ old('phone_number', $application?->phone_number) }}" placeholder="Contoh: 081234567890" required class="input">
    @error('phone_number')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div class="sm:col-span-2">
    <label for="address" class="label">Alamat lengkap <span class="text-danger" aria-hidden="true">*</span></label>
    <textarea id="address" name="address" rows="3" maxlength="500" placeholder="Jalan, RT/RW, kelurahan, kecamatan, kabupaten/kota" required class="input">{{ old('address', $application?->address) }}</textarea>
    @error('address')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="parent_name" class="label">Nama orang tua / wali <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="parent_name" name="parent_name" type="text" maxlength="120" value="{{ old('parent_name', $application?->parent_name) }}" required class="input">
    @error('parent_name')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="parent_occupation" class="label">Pekerjaan orang tua / wali <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="parent_occupation" name="parent_occupation" type="text" maxlength="100" value="{{ old('parent_occupation', $application?->parent_occupation) }}" placeholder="Contoh: Buruh harian" required class="input">
    @error('parent_occupation')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="monthly_income" class="label">Penghasilan orang tua / wali per bulan (Rp) <span class="text-danger" aria-hidden="true">*</span></label>
    @php($monthlyIncomeDigits = preg_replace('/\D+/', '', (string) old('monthly_income', $application?->monthly_income ?? '')))
    <input id="monthly_income" name="monthly_income" type="text" inputmode="numeric" autocomplete="off" value="{{ $monthlyIncomeDigits !== '' ? number_format((int) $monthlyIncomeDigits) : '' }}" placeholder="Contoh: 1,500,000" required class="input" data-thousands-input>
    @error('monthly_income')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="dependents_count" class="label">Jumlah tanggungan keluarga <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="dependents_count" name="dependents_count" type="number" min="0" max="20" step="1" inputmode="numeric" value="{{ old('dependents_count', $application?->dependents_count) }}" placeholder="Tidak termasuk pelamar" required class="input">
    <span class="hint">Anggota keluarga yang ditanggung orang tua, tidak termasuk pelamar.</span>
    @error('dependents_count')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="housing_condition" class="label">Kondisi tempat tinggal <span class="text-danger" aria-hidden="true">*</span></label>
    <select id="housing_condition" name="housing_condition" required class="input">
      <option value="" disabled @selected(old('housing_condition', $application?->housing_condition?->value) === null)>Pilih kondisi</option>
      @foreach (\App\Enums\HousingCondition::cases() as $condition)
        <option value="{{ $condition->value }}" @selected(old('housing_condition', $application?->housing_condition?->value) === $condition->value)>{{ $condition->label() }}</option>
      @endforeach
    </select>
    @error('housing_condition')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="distance_km" class="label">Jarak rumah ke sekolah (km) <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="distance_km" name="distance_km" type="number" min="0" max="100" step="0.01" inputmode="decimal" value="{{ old('distance_km', $application?->distance_km) }}" placeholder="Contoh: 4.5" required class="input">
    <span class="hint">Gunakan titik (.) untuk desimal, contoh: 4.5.</span>
    @error('distance_km')<span class="field-error">{{ $message }}</span>@enderror
  </div>

  <div>
    <label for="report_average" class="label">Rata-rata rapor semester terakhir <span class="text-danger" aria-hidden="true">*</span></label>
    <input id="report_average" name="report_average" type="number" min="0" max="100" step="0.01" inputmode="decimal" value="{{ old('report_average', $application?->report_average) }}" placeholder="Contoh: 84.5" required class="input">
    <span class="hint">Gunakan titik (.) untuk desimal, contoh: 84.5.</span>
    @error('report_average')<span class="field-error">{{ $message }}</span>@enderror
  </div>
</div>
