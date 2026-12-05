<?php
declare(strict_types=1);

/** HTML-escape. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Escape text but keep the simple formatting tags editors may use:
 * <em>, <strong> and <br> (attributes are never allowed). Existing
 * entities such as &amp; are left as they are.
 */
function rich(?string $value): string
{
    $s = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    return (string) preg_replace('#&lt;(/?)(em|strong|br)\s*/?&gt;#i', '<$1$2>', $s);
}

/** Turn editor text into paragraphs: a blank line starts a new <p>. */
function paras(?string $text, string $class = ''): string
{
    $attr = $class !== '' ? ' class="' . e($class) . '"' : '';
    $out  = '';
    foreach (preg_split('/\R\s*\R/u', trim((string) $text)) ?: [] as $p) {
        $p = trim($p);
        if ($p !== '') {
            $out .= '<p' . $attr . '>' . nl2br(rich($p), false) . "</p>\n";
        }
    }
    return $out;
}

/** Build a site URL relative to the install folder. */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

/**
 * Link to a page by slug. Pages built as their own folder (e.g. /wellness/index.php) get a
 * trailing slash; every other page goes through page.php, so all links work without any
 * server rewrite rules (.htaccess).
 */
function page_url(string $slug): string
{
    return is_file(ROOT_PATH . '/' . $slug . '/index.php') ? url($slug . '/') : url('page.php?slug=' . rawurlencode($slug));
}

/** Full address of the website, e.g. https://example.com (no trailing slash). */
function site_origin(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host) ? strtolower($host) : 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host;
}

/** Turn a site link (from url(), img() …) into a full address for Google, sitemaps and sharing. */
function abs_url(string $link): string
{
    return preg_match('#^https?://#i', $link) ? $link : site_origin() . '/' . ltrim($link, '/');
}

/**
 * The preferred address of the current page (for <link rel="canonical">): the path only,
 * keeping just the ?p= / ?slug= parameter that picks a package or page.
 */
function canonical_url(): string
{
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $path = (string) preg_replace('#/index\.php$#', '/', $path);
    $keep = array_intersect_key($_GET, ['p' => 1, 'slug' => 1]);
    $keep = array_filter($keep, 'is_string');
    return abs_url($path) . ($keep ? '?' . http_build_query($keep) : '');
}

/** Asset URL with cache-busting version based on file mtime. */
function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string) filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Image URL — accepts a bare filename (assets/images) or absolute URL. */
function img(string $src): string
{
    if (preg_match('#^(https?:)?//#', $src)) {
        return $src;
    }
    return url('assets/images/' . ltrim($src, '/'));
}

/** Current request slug, used to mark the active nav item. */
function current_slug(): string
{
    return $GLOBALS['page_slug'] ?? 'home';
}

/** CSRF token for forms. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** Send a JSON response and stop. */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Render a partial with variables in scope. */
function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require ROOT_PATH . '/partials/' . $name . '.php';
}

/** True when someone is signed in to the admin in this browser. */
function is_admin_session(): bool
{
    // Same 2-hour idle limit as the admin itself (ADMIN_IDLE_TIMEOUT).
    return !empty($_SESSION['admin_id']) && time() - (int) ($_SESSION['admin_seen'] ?? 0) <= 7200;
}

function maintenance_on(): bool
{
    return setting('maintenance_enabled') === '1';
}

/**
 * Show the maintenance page (HTTP 503) to visitors while maintenance mode is on.
 * Signed-in admins pass through so they can keep checking the site.
 */
function maintenance_gate(): void
{
    if (!maintenance_on() || is_admin_session()) {
        return;
    }
    http_response_code(503);
    header('Retry-After: 3600');
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
    partial('maintenance');
    exit;
}

/** Inline SVG arrow used on buttons. */
function arrow_icon(): string
{
    return '<svg class="btn__arrow" width="16" height="12" viewBox="0 0 16 12" aria-hidden="true"><path d="M0 6h14.5M9.5 1l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.3"/></svg>';
}

/** Text with one item per line → list of non-empty trimmed lines. */
function text_lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text) ?: []), 'strlen'));
}

/** Text with one item per line and " | " between parts → list of part arrays (padded to $parts). */
function text_items(?string $text, int $parts = 2): array
{
    return array_map(fn($l) => array_pad(array_map('trim', explode('|', $l)), $parts, ''), text_lines($text));
}

/** Replace long dashes (— em dash, – en dash) with a short dash "-". */
function short_dashes(string $text): string
{
    return strtr($text, ['—' => '-', '–' => '-']);
}
