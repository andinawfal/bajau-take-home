@php
  $tone = match ($status) {
      \App\Enums\DocumentStatus::Pending => 'badge-warning',
      \App\Enums\DocumentStatus::Valid => 'badge-success',
      \App\Enums\DocumentStatus::Invalid => 'badge-danger',
  };
@endphp
<span class="badge {{ $tone }}">{{ $status->label() }}</span>
