@php
  $tone = match ($status) {
      \App\Enums\ApplicationStatus::Submitted => 'badge-warning',
      \App\Enums\ApplicationStatus::Revision => 'badge-danger',
      \App\Enums\ApplicationStatus::Verified => 'badge-info',
      \App\Enums\ApplicationStatus::Recommended => 'badge-success',
      \App\Enums\ApplicationStatus::NotRecommended => 'badge-soft',
  };
@endphp
<span class="badge {{ $tone }}">{{ $status->label() }}</span>
