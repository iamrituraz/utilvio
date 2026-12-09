<div class="d-grid gap-4">
    <div class="tn-card p-4">
        <h2 class="h6 fw-bold mb-3">Global SEO, Search Console &amp; Robots.txt</h2>
        <form wire:submit="saveGlobalSeo" class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Title Tag Suffix</label>
                <input type="text" wire:model="meta_title_suffix" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Search Engine Indexing</label>
                <select wire:model="robots_index" class="form-select">
                    <option value="1">Allow Indexing (index,follow)</option>
                    <option value="0">Disallow Indexing (noindex,nofollow)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Google Search Console Verification Code</label>
                <input type="text" wire:model="google_site_verification" class="form-control" placeholder="Verification token content">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small">Bing Webmaster Verification Code</label>
                <input type="text" wire:model="bing_site_verification" class="form-control" placeholder="msvalidate.01 token">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small">GA4 Measurement ID</label>
                <input type="text" wire:model="ga4_measurement_id" class="form-control" placeholder="G-XXXXXXXXXX (loads only after consent)">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold small">Default Meta Description</label>
                <input type="text" wire:model="default_meta_description" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold small">robots.txt Contents</label>
                <textarea wire:model="robots_txt" rows="4" class="form-control font-monospace small"></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-tn-primary btn-sm">Save SEO &amp; Robots.txt</button>
                <a href="{{ route('sitemap') }}" target="_blank" class="btn btn-outline-secondary btn-sm ms-2">Preview XML Sitemap</a>
            </div>
        </form>
    </div>

    <div class="tn-card p-4">
        <h2 class="h6 fw-bold mb-3">URL Redirect Manager (301 / 302)</h2>
        <form wire:submit="createRedirect" class="row g-2 align-items-end mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Source Path</label>
                <input type="text" wire:model="source_path" class="form-control form-control-sm @error('source_path') is-invalid @enderror" placeholder="/old-calculator">
                @error('source_path') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Destination Path</label>
                <input type="text" wire:model="destination_path" class="form-control form-control-sm @error('destination_path') is-invalid @enderror" placeholder="/tools/gst-calculator">
                @error('destination_path') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold small">Type</label>
                <select wire:model="redirect_type" class="form-select form-select-sm">
                    <option value="301">301 Permanent</option>
                    <option value="302">302 Temporary</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-tn-primary btn-sm">Add Redirect</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead><tr><th>Source</th><th>Destination</th><th>Type</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse($redirects as $r)
                        <tr>
                            <td><code>{{ $r->source_path }}</code></td>
                            <td><code>{{ $r->destination_path }}</code></td>
                            <td>{{ $r->redirect_type }}</td>
                            <td>
                                <button type="button" wire:click="toggleRedirect({{ $r->id }})" class="badge border-0 {{ $r->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($r->status) }}
                                </button>
                            </td>
                            <td class="text-end">
                                <button type="button" wire:click="deleteRedirect({{ $r->id }})" class="btn btn-sm btn-outline-danger">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-3 text-body-secondary">No redirects configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $redirects->links() }}</div>
    </div>
</div>
