<?php

use Illuminate\Support\HtmlString;

if (! function_exists('jm_icon')) {
    /** The original _Icon partial (inline SVG). */
    function jm_icon(?string $name): HtmlString
    {
        static $cache = [];

        return $cache[$name] ??= new HtmlString(view('partials.icon', ['name' => $name])->render());
    }
}

if (! function_exists('jm_robot')) {
    /** The original _Robot partial: Jay-Jay's animated SVG. */
    function jm_robot(): HtmlString
    {
        static $svg;

        return $svg ??= new HtmlString(view('partials.robot')->render());
    }
}

if (! function_exists('jm_asset')) {
    /** A public file URL with a version stamp, like ASP.NET's asp-append-version. */
    function jm_asset(string $path): string
    {
        $file = public_path(ltrim($path, '/'));

        return is_file($file) ? $path.'?v='.substr(md5((string) filemtime($file)), 0, 10) : $path;
    }
}

if (! function_exists('jm_web_link')) {
    /** True for an absolute http(s) link without embedded credentials; blocks javascript:, data: and similar. */
    function jm_web_link(?string $url): bool
    {
        $p = parse_url(trim((string) $url));

        return is_array($p) && in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) && ! empty($p['host']) && ! isset($p['user']);
    }
}
