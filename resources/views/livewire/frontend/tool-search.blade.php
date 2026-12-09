<div>
    {{-- Search Bar --}}
    <div class="tn-card p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-8 col-lg-9">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-body-secondary">
                        <i data-lucide="search" width="18" height="18"></i>
                    </span>
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="query"
                        class="form-control border-start-0 tn-input ps-0"
                        placeholder="Search tools... (e.g. Percentage, EMI, JSON, AI Cost, GST)"
                        aria-label="Search tools"
                    >
                </div>
            </div>
            <div class="col-md-4 col-lg-3 d-flex gap-2">
                <select wire:model.live="categorySlug" class="form-select tn-input d-lg-none" aria-label="Filter by category">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @if($query !== '' || $categorySlug !== '')
                    <button type="button" wire:click="resetFilters" class="btn btn-tn-soft w-100">
                        <i data-lucide="rotate-ccw" width="15" height="15" class="me-1"></i> Reset
                    </button>
                @else
                    <a href="{{ route('categories.index') }}" class="btn btn-tn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                        <i data-lucide="layers" width="15" height="15"></i> Categories
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Horizontal Category Filter Pills --}}
    <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter tools by category">
        <button
            type="button"
            wire:click="$set('categorySlug', '')"
            class="tn-filter-pill {{ $categorySlug === '' ? 'active' : '' }}"
        >
            <i data-lucide="layout-grid" width="14" height="14"></i>
            <span>All Tools</span>
        </button>
        @foreach($categories as $category)
            <button
                type="button"
                wire:click="$set('categorySlug', '{{ $category->slug }}')"
                class="tn-filter-pill {{ $categorySlug === $category->slug ? 'active' : '' }}"
            >
                <i data-lucide="{{ $category->icon ?: 'folder' }}" width="14" height="14"></i>
                <span>{{ $category->name }}</span>
            </button>
        @endforeach
    </div>

    <div class="row g-4 align-items-start">
        {{-- Desktop Left Sidebar --}}
        @if(! $compact)
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="tn-card p-3 mb-3">
                    <div class="fw-bold small text-uppercase text-body-secondary px-2 mb-2" style="letter-spacing: 0.04em;">
                        Categories
                    </div>
                    <div class="tn-sidebar-list">
                        <button
                            type="button"
                            wire:click="$set('categorySlug', '')"
                            class="tn-sidebar-item {{ $categorySlug === '' ? 'active' : '' }}"
                        >
                            <span class="d-inline-flex align-items-center gap-2 text-truncate">
                                <i data-lucide="layout-grid" width="16" height="16"></i>
                                <span class="text-truncate">All Tools</span>
                            </span>
                            <span class="badge rounded-pill text-bg-light border text-body-secondary">All</span>
                        </button>
                        @foreach($categories as $category)
                            @php
                                $catCount = $category->active_tools_count ?? $category->tools()->published()->count();
                            @endphp
                            <button
                                type="button"
                                wire:click="$set('categorySlug', '{{ $category->slug }}')"
                                class="tn-sidebar-item {{ $categorySlug === $category->slug ? 'active' : '' }}"
                            >
                                <span class="d-inline-flex align-items-center gap-2 text-truncate">
                                    <i data-lucide="{{ $category->icon ?: 'folder' }}" width="16" height="16"></i>
                                    <span class="text-truncate">{{ $category->name }}</span>
                                </span>
                                <span class="badge rounded-pill text-bg-light border text-body-secondary">{{ $catCount }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Free-First Promo Card (Replaces any Pro Upgrade card) --}}
                <div class="tn-promo-soft p-4">
                    <div class="tn-icon-tile tn-tint-purple mb-3" style="width: 40px; height: 40px; border-radius: 10px;">
                        <i data-lucide="sparkles" width="20" height="20"></i>
                    </div>
                    <h2 class="h6 fw-bold mb-2">100% Free Forever</h2>
                    <ul class="list-unstyled small text-body-secondary d-grid gap-2 mb-3">
                        <li class="d-flex align-items-center gap-2">
                            <i data-lucide="check" width="14" height="14" class="text-success flex-shrink-0"></i>
                            <span>All tools unlocked free</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i data-lucide="check" width="14" height="14" class="text-success flex-shrink-0"></i>
                            <span>No paid subscriptions</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i data-lucide="check" width="14" height="14" class="text-success flex-shrink-0"></i>
                            <span>Save favorites &amp; exports</span>
                        </li>
                    </ul>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-tn-primary btn-sm w-100">
                            Open Free Workspace
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-tn-primary btn-sm w-100">
                            Create Free Account
                        </a>
                    @endauth
                </div>
            </aside>
        @endif

        {{-- Main Tool Grid --}}
        <div class="{{ $compact ? 'col-12' : 'col-lg-9' }}">
            @php
                $activeCategory = $categories->firstWhere('slug', $categorySlug);
                $totalDisplayed = method_exists($tools, 'total') ? $tools->total() : $tools->count();
            @endphp

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0">
                    {{ $activeCategory ? $activeCategory->name : 'All Tools' }}
                    <span class="text-body-secondary fw-normal small">({{ $totalDisplayed }})</span>
                </h2>
                @if(method_exists($tools, 'firstItem') && $tools->total() > 0)
                    <span class="small text-body-secondary">
                        Showing {{ $tools->firstItem() }}&ndash;{{ $tools->lastItem() }} of {{ $tools->total() }} tools
                    </span>
                @endif
            </div>

            @if($tools->count() > 0)
                <div class="row g-3 row-cols-1 row-cols-sm-2 {{ $compact ? 'row-cols-lg-4' : 'row-cols-xl-3' }}">
                    @foreach($tools as $tool)
                        <div class="col">
                            <x-tool-card :tool="$tool" />
                        </div>
                    @endforeach
                </div>

                @if(! $compact && method_exists($tools, 'links'))
                    <div class="mt-4">
                        {{ $tools->links() }}
                    </div>
                @endif
            @else
                <div class="tn-card p-5 text-center">
                    <img src="{{ asset('assets/images/empty-search.svg') }}" alt="No matching tools found" width="190" height="120" class="mx-auto mb-3 d-block tn-visual-float">
                    <div class="tn-icon-tile tn-tint-blue mx-auto mb-3">
                        <i data-lucide="search-x" width="22" height="22"></i>
                    </div>
                    <h3 class="h6 fw-bold mb-1">
                        @if($query !== '' || $categorySlug !== '')
                            No matching tools found for your filter.
                        @else
                            Tool Registry Foundation Ready
                        @endif
                    </h3>
                    <p class="text-body-secondary small mb-3">
                        @if($query !== '' || $categorySlug !== '')
                            Try clearing your search query or switching to another category.
                        @else
                            Categories and the central Tool Registry are initialized.
                        @endif
                    </p>
                    @if($query !== '' || $categorySlug !== '')
                        <button type="button" wire:click="resetFilters" class="btn btn-tn-primary btn-sm d-inline-flex align-items-center gap-1">
                            <i data-lucide="rotate-ccw" width="14" height="14"></i> Clear Filters
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
