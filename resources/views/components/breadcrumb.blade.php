@props(['items' => []])

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small align-items-center mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('home') }}" class="text-decoration-none text-body-secondary d-inline-flex align-items-center gap-1">
                <i data-lucide="home" width="14" height="14"></i>
                <span>Home</span>
            </a>
        </li>
        @foreach($items as $item)
            @if($loop->last || empty($item['url']))
                <li class="breadcrumb-item active fw-semibold text-body" aria-current="page">{{ $item['name'] }}</li>
            @else
                <li class="breadcrumb-item">
                    <a href="{{ $item['url'] }}" class="text-decoration-none text-body-secondary">{{ $item['name'] }}</a>
                </li>
            @endif
        @endforeach
    </ol>
</nav>
