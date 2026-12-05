<?php
declare(strict_types=1);

/*
 * Google sitemap — /sitemap.xml
 * The server has no rewrite rules, so the website writes a real sitemap.xml file in its
 * root folder and keeps it current by itself:
 *   • whenever something is saved or deleted in the admin (Wellness / Journey Packages …)
 *   • when the home page is visited and the file is missing or more than a day old
 *     (covers changes made directly in phpMyAdmin)
 * Lists the home, Wellness and Journeys pages and every visible package.
 * "Coming soon" pages are left out until they are built.
 */

const SITEMAP_FILE = ROOT_PATH . '/sitemap.xml';

/** The sitemap as XML text. */
function sitemap_xml(): string
{
    $date = function (array $row): string {
        $when = (string) ($row['updated_at'] ?? $row['created_at'] ?? '');
        $time = $when !== '' ? strtotime($when) : false;
        return $time ? date('Y-m-d', $time) : '';
    };

    $entries = [
        [url(),                '', 'weekly', '1.0'],
        [page_url('wellness'), '', 'weekly', '0.9'],
        [page_url('journeys'), '', 'weekly', '0.9'],
    ];
    foreach (get_wellness_programmes() as $p) {
        if (!empty($p['slug']) && ($p['is_active'] ?? 1)) {
            $entries[] = [package_url((string) $p['slug']), $date($p), 'monthly', '0.8'];
        }
    }
    foreach (get_journey_routes() as $j) {
        if (!empty($j['slug'])) {
            $entries[] = [journey_url((string) $j['slug']), $date($j), 'monthly', '0.8'];
        }
    }

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $seen = [];
    foreach ($entries as [$link, $lastmod, $freq, $priority]) {
        $loc = abs_url($link);
        if (isset($seen[$loc])) {
            continue;
        }
        $seen[$loc] = true;
        $xml .= "  <url>\n    <loc>" . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
        if ($lastmod !== '') {
            $xml .= "    <lastmod>$lastmod</lastmod>\n";
        }
        $xml .= "    <changefreq>$freq</changefreq>\n    <priority>$priority</priority>\n  </url>\n";
    }
    return $xml . "</urlset>\n";
}

/** Write sitemap.xml. Never breaks the page if the folder isn't writable. */
function sitemap_save(): bool
{
    if (empty($_SERVER['HTTP_HOST'])) {
        return false;   // needs a real web request to know the website address
    }
    try {
        $tmp = SITEMAP_FILE . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, sitemap_xml()) === false) {
            return false;
        }
        if (!@rename($tmp, SITEMAP_FILE)) {
            @unlink($tmp);
            return false;
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Re-create sitemap.xml when it is missing or more than a day old. */
function sitemap_refresh_if_old(): void
{
    $age = is_file(SITEMAP_FILE) ? time() - (int) filemtime(SITEMAP_FILE) : PHP_INT_MAX;
    if ($age > 86400) {
        sitemap_save();
    }
}
