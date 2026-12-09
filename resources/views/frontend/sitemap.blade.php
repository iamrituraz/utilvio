{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('home')) }}</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('tools.index')) }}</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('categories.index')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.calculators')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.ai')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.developer')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.business')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.creator')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.seo')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('landing.india')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('blog.index')) }}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('pages.about')) }}</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('pages.contact')) }}</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('pages.privacy')) }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('pages.terms')) }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('pages.disclaimer')) }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('pages.cookies')) }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    @foreach($categories as $category)
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('categories.show', $category->slug)) }}</loc><lastmod>{{ $category->updated_at->toAtomString() }}</lastmod><priority>0.8</priority></url>
    @endforeach
    @foreach($tools as $tool)
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('tools.show', $tool->slug)) }}</loc><lastmod>{{ $tool->updated_at->toAtomString() }}</lastmod><priority>0.9</priority></url>
    @endforeach
    @foreach($posts as $post)
    <url><loc>{{ \App\Support\Brand::canonicalUrl(route('blog.show', $post->slug)) }}</loc><lastmod>{{ $post->updated_at->toAtomString() }}</lastmod><priority>0.7</priority></url>
    @endforeach
</urlset>
