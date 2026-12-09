<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SeoRedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->is('admin*') || $request->is('api*') || $request->is('livewire*')) {
            return $next($request);
        }

        // Normalize duplicate trailing slashes on non-root GET URLs
        $rawUri = $request->getRequestUri();
        $uriPath = (string) parse_url($rawUri, PHP_URL_PATH);
        if ($uriPath !== '/' && str_ends_with($uriPath, '/')) {
            $cleanPath = '/'.trim($uriPath, '/');
            $query = parse_url($rawUri, PHP_URL_QUERY);
            $target = $query ? "{$cleanPath}?{$query}" : $cleanPath;

            return redirect($target, 301);
        }

        $path = '/'.ltrim($request->path(), '/');
        if ($path === '//') {
            $path = '/';
        }

        try {
            $redirects = Cache::remember('seo_redirects_map', 300, function () {
                if (! Schema::hasTable('seo_redirects')) {
                    return [];
                }

                return SeoRedirect::query()
                    ->where('status', 'active')
                    ->get(['source_path', 'destination_path', 'redirect_type'])
                    ->keyBy('source_path')
                    ->toArray();
            });
        } catch (\Throwable) {
            $redirects = [];
        }

        if (isset($redirects[$path])) {
            $rule = $redirects[$path];
            $dest = $rule['destination_path'];
            if ($dest !== $path) {
                $status = in_array((int) $rule['redirect_type'], [301, 302], true) ? (int) $rule['redirect_type'] : 301;

                return redirect($dest, $status);
            }
        }

        return $next($request);
    }
}
