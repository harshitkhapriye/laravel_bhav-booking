@php
    $defaultEntries = (int) ($default_entries ?? 10);
@endphp
<select class="form-control form-control-sm entries" aria-label="Entries per page" style="width: auto; display: inline-block;">
    @foreach([10, 25, 50, 100, 1000] as $opt)
        <option value="{{ $opt }}" {{ $defaultEntries === $opt ? 'selected' : '' }}>{{ $opt }}</option>
    @endforeach
</select>
