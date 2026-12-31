<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/dispatch.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     Once `eleanor/isabel.php` finishes resolving redirects, route manifests,
 *     Story Crossroads cookies, and OpenGraph social cards (Steps 1–9),
 *     `dispatch.php` routes the request cleanly to one of our three human-first
 *     `v0.2` templates:
 *       1. `views/library-v2.php`  (Bookshelf, Imprints, Arcs, Backup, Settings)
 *       2. `views/overview-v2.php` (Book Overview, Chapters, Story Map, Artwork)
 *       3. `views/reader-v2.php`   (Dedicated Kindle-Calm Book Window)
 * =============================================================================
 */

require_once __DIR__ . '/helpers.php';

$actualFilePathV2 = (string)($pageConfig['filePath'] ?? '');
$isSeriesSpecialV2 = in_array(
    $actualFilePathV2,
    ['__SERIES_LANDING__', '__TOC__', '__STORY_MAP__', '__ILLUSTRATIONS__'],
    true
) || str_starts_with($actualFilePathV2, '__ERA_TOC__|') || str_starts_with($actualFilePathV2, '__CHAP_TOC__|');

$isReaderBookWindowV2 = (!$isNotFound && $hasValidBookSeries && $actualFilePathV2 !== '' && !$isSeriesSpecialV2);
$compiledChapterV2 = null;
$activeChapterThemeV2 = '';

if ($isReaderBookWindowV2) {
    $compiledChapterV2 = rsBooksV2CompileChapter(
        (string)($prefetchedMdContent ?? ''),
        $activeSegmentIdSet ?? ['__root__' => true],
        $cdnBaseUrl,
        $basePath
    );
    $activeChapterThemeV2 = trim((string)($compiledChapterV2['frontmatter']['theme'] ?? ($toc_manifest['series_theme'] ?? '')));
    if ($activeChapterThemeV2 === 'light' || $activeChapterThemeV2 === 'dark' || $activeChapterThemeV2 === 'oceanview') {
        $activeChapterThemeV2 = '';
    }
}

require __DIR__ . '/layout/header-v2.php';

if ($isReaderBookWindowV2) {
    require __DIR__ . '/views/reader-v2.php';
} elseif (!$isNotFound && $hasValidBookSeries) {
    require __DIR__ . '/views/overview-v2.php';
} else {
    require __DIR__ . '/views/library-v2.php';
}

require __DIR__ . '/layout/footer-v2.php';
