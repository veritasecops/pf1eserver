<?php
// Keep application routes root-relative internally. Apache preserves REQUEST_URI
// when rewriting /pathkeeper/... to public/index.php.
const PATHKEEPER_MOUNT = '/pathkeeper';

function sitePrefix(): string {
    $path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
    return $path === PATHKEEPER_MOUNT || str_starts_with($path, PATHKEEPER_MOUNT.'/')
        ? PATHKEEPER_MOUNT : '';
}

function routePath(): string {
    $path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
    $route = substr($path, strlen(sitePrefix()));
    return $route === '' ? '/' : rawurldecode($route);
}

function siteUrl(string $path): string {
    $prefix = sitePrefix();
    if ($prefix === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')
        || $path === $prefix || str_starts_with($path, $prefix.'/')) {
        return $path;
    }
    return $prefix.$path;
}

// Only rewrite URL attributes in opening tags. Notes, input values, embedded
// catalogs, external URLs, fragments and query-only links must remain intact.
function mountedHtml(string $html): string {
    if (sitePrefix() === '') return $html;
    return preg_replace_callback('~<[a-zA-Z][^<>]*>~', static function ($tag) {
        return preg_replace_callback(
            '~(\s(?:href|src|action|data-endpoint|data-origin-path|data-invitation-path)=")(/(?!/)[^"]*)~',
            static fn($attr) => $attr[1].siteUrl($attr[2]),
            $tag[0]
        );
    }, $html);
}
