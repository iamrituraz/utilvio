<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

class Brand
{
    public static function name(?array $siteSettings = null): string
    {
        $configured = trim((string) ($siteSettings['site_name'] ?? config('brand.name', 'Every Days Tool')));
        if ($configured === '' || self::isLegacyName($configured)) {
            return (string) config('brand.name', 'Every Days Tool');
        }

        return $configured;
    }

    public static function tagline(?array $siteSettings = null): string
    {
        $tagline = trim((string) ($siteSettings['site_tagline'] ?? config('brand.tagline', 'Every Tool You Need, Every Day.')));
        if ($tagline === '' || str_contains($tagline, 'ToolForge') || str_contains($tagline, 'ToolNest')) {
            return (string) config('brand.tagline', 'Every Tool You Need, Every Day.');
        }

        return self::normalize($tagline);
    }

    public static function email(?array $siteSettings = null): string
    {
        $email = trim((string) ($siteSettings['contact_email'] ?? config('brand.contact_email', 'support@everydaystool.com')));
        foreach ((array) config('brand.legacy_domains', []) as $legacyDomain) {
            if ($email === '' || stripos($email, $legacyDomain) !== false) {
                return (string) config('brand.contact_email', 'support@everydaystool.com');
            }
        }

        return $email;
    }

    public static function canonicalDomain(): string
    {
        return rtrim((string) config('brand.canonical_domain', 'https://everydaystool.com'), '/');
    }

    public static function canonicalUrl(?string $url = null): string
    {
        $target = trim((string) ($url ?: URL::current()));
        if ($target === '') {
            return self::canonicalDomain().'/';
        }

        $parsed = parse_url($target);
        $path = $parsed['path'] ?? '/';
        $path = '/'.ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $canonical = self::canonicalDomain().$path;

        // Preserve legitimate numeric page query only (e.g. ?page=2); strip UTM/noise
        if (! empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            if (isset($query['page']) && is_numeric($query['page']) && (int) $query['page'] > 1) {
                $canonical .= '?page='.(int) $query['page'];
            }
        }

        return $canonical;
    }

    public static function assetUrl(string $relativePath): string
    {
        $path = '/'.ltrim($relativePath, '/');
        if (str_starts_with(URL::current(), 'http://127.0.0.1') || str_starts_with(URL::current(), 'http://localhost')) {
            return asset(ltrim($path, '/'));
        }

        return self::canonicalDomain().$path;
    }

    public static function normalize(?string $value): string
    {
        $text = (string) $value;
        if ($text === '') {
            return '';
        }

        $brand = (string) config('brand.name', 'Every Days Tool');
        $domain = (string) parse_url(self::canonicalDomain(), PHP_URL_HOST) ?: 'everydaystool.com';

        foreach ((array) config('brand.legacy_domains', []) as $legacyDomain) {
            $text = str_ireplace($legacyDomain, $domain, $text);
        }

        foreach ((array) config('brand.legacy_names', []) as $legacyName) {
            $text = str_ireplace($legacyName, $brand, $text);
        }

        return $text;
    }

    protected static function isLegacyName(string $name): bool
    {
        foreach ((array) config('brand.legacy_names', []) as $legacyName) {
            if (strcasecmp($name, $legacyName) === 0) {
                return true;
            }
        }

        return false;
    }
}
