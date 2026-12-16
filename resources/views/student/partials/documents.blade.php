@php($documents = $documents ?? collect())
@php($required = $required ?? true)

<div class="grid gap-4 sm:grid-cols-2">
  @foreach (\App\Enums\DocumentType::cases() as $type)
    @php($document = $documents[$type->value] ?? null)
    <div class="rounded-lg border border-line bg-white p-4">
      <label for="document-{{ $type->value }}" class="label !text-graphite">
        {{ $type->label() }}
        @if ($required)
          <span class="text-danger" aria-hidden="true">*</span>
        @else
          <span class="font-normal text-muted">(opsional jika tidak diganti)</span>
        @endif
      </label>
      <p class="text-body-sm text-muted">{{ $type->description() }}</p>

      @if ($document)
        <div class="mt-3 flex flex-wrap items-center gap-2 text-caption">
          @include('partials.document-status-badge', ['status' => $document->status])
          <span class="max-w-full truncate text-graphite">{{ $document->original_name }}</span>
          <a href="{{ route('documents.show', $document) }}" class="font-medium text-accent underline underline-offset-2 hover:text-accent-strong">Unduh</a>
        </div>
        @if ($document->notes)
          <p class="mt-2 rounded-md bg-paper px-2.5 py-1.5 text-caption text-graphite"><span class="font-medium">Catatan operator:</span> {{ $document->notes }}</p>
        @endif
      @endif

      <input id="document-{{ $type->value }}" name="documents[{{ $type->value }}]" type="file" accept=".pdf,.jpg,.jpeg,.png" @required($required) class="mt-3 block w-full text-caption text-graphite file:mr-3 file:rounded-full file:border file:border-line file:bg-paper file:px-3 file:py-1.5 file:text-caption file:font-medium file:text-graphite hover:file:bg-white">
      <span class="hint">PDF, JPG, atau PNG. Maksimal 2 MB.</span>
      @error("documents.{$type->value}")<span class="field-error">{{ $message }}</span>@enderror
    </div>
  @endforeach
</div>
