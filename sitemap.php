<?php
declare(strict_types=1);

/**
 * /sitemap.php — the sitemap for Google (submit it in Google Search Console).
 * Built live on every visit, so new or hidden Wellness Packages and Journey Packages
 * appear or disappear automatically — nothing to update by hand.
 * "Coming soon" pages are left out until they are built.
 */
require __DIR__ . '/includes/bootstrap.php';

/** Date for <lastmod> from a database row, or '' when unknown. */
function sitemap_date(array $row): string
{
    $when = (string) ($row['updated_at'] ?? $row['created_at'] ?? '');
    $time = $when !== '' ? strtotime($when) : false;
    return $time ? date('Y-m-d', $time) : '';
}

$entries = [
    [url(),                  '', 'weekly',  '1.0'],
    [page_url('wellness'),   '', 'weekly',  '0.9'],
    [page_url('journeys'),   '', 'weekly',  '0.9'],
];
foreach (get_wellness_programmes() as $p) {
    if (!empty($p['slug']) && ($p['is_active'] ?? 1)) {
        $entries[] = [package_url((string) $p['slug']), sitemap_date($p), 'monthly', '0.8'];
    }
}
foreach (get_journey_routes() as $j) {
    if (!empty($j['slug'])) {
        $entries[] = [journey_url((string) $j['slug']), sitemap_date($j), 'monthly', '0.8'];
    }
}

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
$seen = [];
foreach ($entries as [$link, $lastmod, $freq, $priority]) {
    $loc = abs_url($link);
    if (isset($seen[$loc])) {
        continue;
    }
    $seen[$loc] = true;
    echo "  <url>\n";
    echo '    <loc>', htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8'), "</loc>\n";
    if ($lastmod !== '') {
        echo "    <lastmod>$lastmod</lastmod>\n";
    }
    echo "    <changefreq>$freq</changefreq>\n";
    echo "    <priority>$priority</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
