@props([
    'data' => [],
    'anchor' => [],
])

@php
    $title = is_array($data) ? ($data['title'] ?? 'Orders') : 'Orders';
    $path = is_array($data) ? ($data['path'] ?? []) : [];
    $anchors = is_array($anchor) ? $anchor : [];
@endphp

<div class="ju-bc-bar d-flex flex-wrap align-items-center justify-content-between mb-3 px-3 py-2 bg-white border rounded shadow-sm">
    <div class="d-flex flex-column">
        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1rem;">{{ $title }}</h5>
        @if(! empty($path))
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0 bg-transparent" style="font-size: 0.78rem;">
                    @foreach($path as $label => $url)
                        <li class="breadcrumb-item">
                            <a href="{{ $url }}" class="text-decoration-none">{{ $label }}</a>
                        </li>
                    @endforeach
                    <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
                </ol>
            </nav>
        @endif
    </div>

    @if(! empty($anchors))
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @foreach($anchors as $item)
                @if(is_string($item))
                    {!! $item !!}
                @elseif(is_array($item) && ($item['type'] ?? '') === 'button')
                    <a href="{{ $item['url'] ?? '#' }}" class="btn btn-sm btn-outline-primary font-weight-bold">
                        @if(! empty($item['icon']))<i class="{{ $item['icon'] }} mr-1"></i>@endif
                        {{ $item['title'] ?? '' }}
                    </a>
                @elseif(is_array($item) && ($item['type'] ?? '') === 'menu')
                    <div class="dropdown d-inline-block">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle font-weight-bold" type="button" data-toggle="dropdown" aria-expanded="false">
                            Views
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            @foreach(($item['items'] ?? []) as $menuItem)
                                @php
                                    $routeName = $menuItem['route'] ?? null;
                                    $href = ($routeName && \Illuminate\Support\Facades\Route::has($routeName)) ? route($routeName) : '#';
                                @endphp
                                <a class="dropdown-item {{ ! empty($menuItem['is_default']) ? 'active' : '' }}" href="{{ $href }}">
                                    {{ $menuItem['title'] ?? '' }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
