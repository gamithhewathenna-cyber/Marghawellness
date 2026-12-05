<?php
declare(strict_types=1);

/**
 * Visit /sitemap.php to re-create /sitemap.xml straight away (it also updates itself
 * automatically — see includes/sitemap.php). Then opens the fresh sitemap.xml.
 */
require __DIR__ . '/includes/bootstrap.php';

if (sitemap_save()) {
    header('Location: ' . url('sitemap.xml'), true, 302);
    exit;
}

// Folder not writable: show the sitemap here instead.
header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');
echo sitemap_xml();
