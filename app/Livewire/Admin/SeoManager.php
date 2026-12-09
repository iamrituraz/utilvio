<?php

namespace App\Livewire\Admin;

use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SeoManager extends Component
{
    use WithPagination;

    // Global SEO & Search Console
    public string $meta_title_suffix = '';

    public string $default_meta_description = '';

    public string $robots_index = '1';

    public string $google_site_verification = '';

    public string $bing_site_verification = '';

    public string $ga4_measurement_id = '';

    public string $robots_txt = '';

    // Redirect form
    public string $source_path = '';

    public string $destination_path = '';

    public int $redirect_type = 301;

    public function mount(): void
    {
        $defaultSuffix = (string) config('brand.seo.title_suffix', ' | Every Days Tool');
        $rawSuffix = (string) SiteSetting::getValue('meta_title_suffix', $defaultSuffix);
        $this->meta_title_suffix = \App\Support\Brand::normalize($rawSuffix) ?: $defaultSuffix;
        $this->default_meta_description = \App\Support\Brand::normalize((string) SiteSetting::getValue('default_meta_description', (string) config('brand.seo.default_description')));
        $this->robots_index = (string) SiteSetting::getValue('robots_index', '1');
        $this->google_site_verification = (string) SiteSetting::getValue('google_site_verification', (string) config('brand.verification.google', ''));
        $this->bing_site_verification = (string) SiteSetting::getValue('bing_site_verification', (string) config('brand.verification.bing', ''));
        $this->ga4_measurement_id = (string) SiteSetting::getValue('ga4_measurement_id', (string) config('brand.analytics.ga4_measurement_id', ''));
        $robotsPath = public_path('robots.txt');
        $this->robots_txt = is_file($robotsPath) ? (string) file_get_contents($robotsPath) : "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nSitemap: https://everydaystool.com/sitemap.xml\n";
    }

    public function saveGlobalSeo(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'meta_title_suffix' => ['required', 'string', 'max:80'],
            'default_meta_description' => ['required', 'string', 'max:320'],
            'robots_index' => ['required', 'in:0,1'],
            'google_site_verification' => ['nullable', 'string', 'max:120'],
            'bing_site_verification' => ['nullable', 'string', 'max:120'],
            'ga4_measurement_id' => ['nullable', 'string', 'max:40'],
            'robots_txt' => ['required', 'string', 'max:10000'],
        ]);

        SiteSetting::setValue('meta_title_suffix', $validated['meta_title_suffix'], 'seo');
        SiteSetting::setValue('default_meta_description', $validated['default_meta_description'], 'seo');
        SiteSetting::setValue('robots_index', $validated['robots_index'], 'seo');
        SiteSetting::setValue('google_site_verification', $validated['google_site_verification'] ?? '', 'seo');
        SiteSetting::setValue('bing_site_verification', $validated['bing_site_verification'] ?? '', 'seo');
        SiteSetting::setValue('ga4_measurement_id', $validated['ga4_measurement_id'] ?? '', 'seo');

        file_put_contents(public_path('robots.txt'), $validated['robots_txt']);
        $analytics->recordAudit(auth()->id(), 'seo.settings_updated', null, null, request());
        session()->flash('status', 'Global SEO settings & robots.txt saved.');
    }

    public function createRedirect(AnalyticsService $analytics): void
    {
        $this->source_path = '/'.ltrim(trim($this->source_path), '/');
        $this->destination_path = trim($this->destination_path);
        if (! str_starts_with($this->destination_path, 'http')) {
            $this->destination_path = '/'.ltrim($this->destination_path, '/');
        }

        $validated = $this->validate([
            'source_path' => ['required', 'string', 'max:255', Rule::unique('seo_redirects', 'source_path')],
            'destination_path' => ['required', 'string', 'max:255', 'different:source_path'],
            'redirect_type' => ['required', 'in:301,302'],
        ]);

        $redirect = SeoRedirect::query()->create(array_merge($validated, ['status' => 'active']));
        Cache::forget('seo_redirects_map');
        $analytics->recordAudit(auth()->id(), 'seo.redirect_created', SeoRedirect::class, $redirect->id, request());

        $this->reset(['source_path', 'destination_path']);
        $this->redirect_type = 301;
        session()->flash('status', 'SEO redirect rule added.');
    }

    public function toggleRedirect(int $id): void
    {
        $r = SeoRedirect::query()->findOrFail($id);
        $r->update(['status' => $r->status === 'active' ? 'inactive' : 'active']);
        Cache::forget('seo_redirects_map');
    }

    public function deleteRedirect(int $id): void
    {
        SeoRedirect::query()->findOrFail($id)->delete();
        Cache::forget('seo_redirects_map');
        session()->flash('status', 'Redirect deleted.');
    }

    public function render()
    {
        return view('livewire.admin.seo-manager', [
            'redirects' => SeoRedirect::query()->latest('id')->paginate(15),
        ]);
    }
}
