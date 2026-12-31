<?php
/*
 * =============================================================================
 * READ-ALONG TEACHING GUIDE: sophia/home.php
 * =============================================================================
 * WHAT PAGE THIS FILE RENDERS:
 *     This template renders `https://books.raggiesoft.com/` — the editorial
 *     front-door Home Hub for **RaggieSoft Book Reader** and **Ocean View Archives**.
 *
 * HOW IT CONNECTS TO `eleanor/isabel.php` & `paige.php`:
 *     1. When a visitor navigates to `/`, `eleanor/isabel.php` sets `$isHome = true`,
 *        injects `$cdnBaseUrl`, `$siteName`, and `$requestUri`, renders the
 *        global `<head>` + top application header bar (`header.php` + `app-header.php`),
 *        and includes this file (`sophia/home.php`).
 *     2. Here in PHP, we load four pre-compiled JSON files directly from local
 *        disk in under one millisecond (falling back to `$cdnBaseUrl` if needed):
 *          - `catalog.json`: Master novel catalog with authentic `2:3` vertical
 *            book jacket paths (`/covers/2x3/<slug>.jpg`), short descriptions,
 *            and reading-time estimates.
 *          - `story-arcs.json`: Curated `16:9` multi-stop Story Arc reading
 *            playlists that weave novel chapters with Backstage bonus scenes.
 *          - `library-stats.json`: Used only for total volume and illustration
 *            counts (raw word-count ledgers live on `/stats`).
 *          - `updates/dist/feed.json`: Latest dispatches from Hallie Sutton and
 *            Jonah Holbrook's Cloudbrook Hollow desk (`updates.raggiesoft.com`).
 *
 * WHY THIS HOME PAGE FOLLOWS FIVE CALM EDITORIAL SHELVES:
 *     Modeled after `https://raggiesoft.com` (and aligned in lockstep with
 *     RaggieSoft Engine Room and RaggieSoft Backstage), this home page avoids tall
 *     walls of duplicate buttons or raw telemetry tables:
 *       1. Welcoming Editorial Masthead + Returning-Reader Resume Card (`2:3` cover)
 *          + Three Focused Primary Actions.
 *       2. Twin Marquee Doors:
 *          - Ocean View Archives Library (`2:3` standalone novels)
 *          - Story Crossroads & The Great Beyond (interactive & companion shelves)
 *       3. Featured Novels Shelf (`2:3` Vertical Book Jackets):
 *          Six flagship novels rendered in authentic `2:3` book proportions.
 *       4. Curated Story Arc Playlists & Table of Illustrations (`16:9` Widescreen):
 *          Widescreen multi-chapter playlists paired with the visual art index.
 *       5. Cloudbrook Hollow Studio Dispatches, Companion Apps (RaggieSoft Engine Room
 *          & RaggieSoft Backstage), Reading Comfort Pillars, and Fiction Notice.
 * =============================================================================
 */

global $cdnBaseUrl, $siteName, $requestUri;

// Step 1: Load the master `catalog.json` (preferring local workspace disk, falling back to CDN).
$localCatalogPath = dirname(__DIR__, 4) . '/raggiesoft-assets/raggiesoft-books/books/catalog.json';
$catalogUrl = $cdnBaseUrl . '/raggiesoft-books/books/catalog.json';
$catalogData = is_file($localCatalogPath)
    ? @file_get_contents($localCatalogPath)
    : @file_get_contents($catalogUrl);
$books = [];

if ($catalogData) {
    $decodedBooks = json_decode($catalogData, true);
    if (is_array($decodedBooks)) {
        $books = array_values(array_filter($decodedBooks, static fn(array $b): bool => empty($b['hide'])));
    }
}
$volumeCount = count($books);

// Index books by slug (`"rachel" => [...]`) and count imprint shelves.
$booksBySlug = [];
$crossroadsCount = 0;
$perspectivesCount = 0;
$greatBeyondCount = 0;
foreach ($books as $bItem) {
    $bSlug = (string)($bItem['slug'] ?? '');
    if ($bSlug !== '') {
        $booksBySlug[$bSlug] = $bItem;
    }
    if (!empty($bItem['is_perspectives'])) {
        $perspectivesCount++;
    }
    if (($bItem['library'] ?? '') === 'great-beyond') {
        $greatBeyondCount++;
    } elseif (!empty($bItem['is_crossroads']) || ($bItem['library'] ?? '') === 'story-crossroads') {
        $crossroadsCount++;
    }
}

// Curated 6-novel `2:3` Book Jacket Shelf spanning flagship contemporary, interactive, sci-fi, and fantasy editions.
$featuredSlugs = ['aubrie', 'rachel', 'waystation', 'katie', 'stardust-engine', 'pieralta'];
$featuredBooks = [];
foreach ($featuredSlugs as $fSlug) {
    if (isset($booksBySlug[$fSlug])) {
        $featuredBooks[] = $booksBySlug[$fSlug];
    }
}
if (count($featuredBooks) < 6) {
    foreach ($books as $fallbackBook) {
        if (count($featuredBooks) >= 6) {
            break;
        }
        $fbSlug = (string)($fallbackBook['slug'] ?? '');
        if ($fbSlug !== '' && !in_array($fbSlug, array_column($featuredBooks, 'slug'), true)) {
            $featuredBooks[] = $fallbackBook;
        }
    }
}

// Step 2: Load `story-arcs.json` for the 16:9 Story Arc Playlists shelf.
$localArcsPath = dirname(__DIR__, 4) . '/raggiesoft-assets/raggiesoft-books/json/story-arcs.json';
$serverArcsPath = '/var/www/assets.raggiesoft.com/raggiesoft-books/json/story-arcs.json';
$rawArcsJson = is_file($localArcsPath)
    ? @file_get_contents($localArcsPath)
    : (is_file($serverArcsPath) ? @file_get_contents($serverArcsPath) : @file_get_contents($cdnBaseUrl . '/raggiesoft-books/json/story-arcs.json'));
$decodedArcs = $rawArcsJson ? (json_decode($rawArcsJson, true) ?? []) : [];
$allStoryArcs = is_array($decodedArcs['arcs'] ?? null) ? $decodedArcs['arcs'] : [];
$storyArcCount = count($allStoryArcs);
$featuredArcs = array_slice($allStoryArcs, 0, 3);

// Step 3: Load `data/library-stats.json` strictly for the illustration count badge (raw numbers live on `/stats`).
$localStatsPath = dirname(__DIR__) . '/data/library-stats.json';
$rawStatsJson = is_file($localStatsPath)
    ? @file_get_contents($localStatsPath)
    : @file_get_contents($cdnBaseUrl . '/raggiesoft-books/json/library-stats.json');
$libraryStats = $rawStatsJson ? (json_decode($rawStatsJson, true) ?? []) : [];
$homeTotals = $libraryStats['totals'] ?? $libraryStats;
$homeTotalIllustrations = (int)($homeTotals['total_illustrations'] ?? 457);

// Step 4: Load the 3 latest Cloudbrook Hollow Studio Dispatches from local disk (`< 1ms`, zero network wait).
$cloudbrookUpdates = [];
$feedCandidates = [
    dirname(__DIR__, 2) . '/updates/dist/feed.json',
    '/var/www/updates.raggiesoft.com/feed.json',
];
foreach ($feedCandidates as $feedPath) {
    if (is_file($feedPath) && is_readable($feedPath)) {
        $rawFeed = @file_get_contents($feedPath);
        $decodedFeed = $rawFeed ? json_decode($rawFeed, true) : null;
        if (is_array($decodedFeed) && !empty($decodedFeed['items']) && is_array($decodedFeed['items'])) {
            foreach (array_slice($decodedFeed['items'], 0, 3) as $item) {
                $rawDate = (string)($item['date_published'] ?? '');
                $niceDate = '';
                if ($rawDate !== '') {
                    try {
                        $dt = new DateTimeImmutable($rawDate);
                        $niceDate = $dt->setTimezone(new DateTimeZone('America/New_York'))->format('M j, Y');
                    } catch (Exception $e) {
                        $niceDate = substr($rawDate, 0, 10);
                    }
                }
                $cloudbrookUpdates[] = [
                    'title'   => (string)($item['title'] ?? 'Studio Dispatch'),
                    'summary' => (string)($item['summary'] ?? ''),
                    'url'     => (string)($item['url'] ?? 'https://updates.raggiesoft.com'),
                    'date'    => $niceDate,
                ];
            }
            break;
        }
    }
}
?>

<!--
  STRUCTURED DATA (`application/ld+json`):
  Kept comment-free inside the tag because strict JSON syntax does not allow comments.
-->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Publisher",
      "name": "Ocean View Archives",
      "url": "https://books.raggiesoft.com",
      "parentOrganization": {
        "@type": "Organization",
        "name": "RaggieSoft Media",
        "url": "https://corporate.raggiesoft.com"
      },
      "description": "The official literary and archival imprint of RaggieSoft Media, preserving original contemporary fiction, interactive Story Crossroads novels, sci-fi, and fantasy universes inside RaggieSoft Book Reader."
    },
    {
      "@type": "CollectionPage",
      "name": "RaggieSoft Book Reader — Ocean View Archives Home",
      "url": "https://books.raggiesoft.com",
      "description": "Read original contemporary novels, interactive Story Crossroads editions, and curated Story Arc playlists with customizable typography and companion music."
    }
  ]
}
</script>

<style>
    /* =========================================================================
       RAGGIESOFT BOOK READER EDITORIAL HOME HUB STYLES
       ========================================================================= */
    .ova-imprint-hero {
        background: linear-gradient(145deg, #092c36 0%, #0F4C5C 60%, #0a3642 100%);
        color: #ffffff;
        border-bottom: 4px solid #E3B27C;
        padding: calc(1.9rem + env(safe-area-inset-top, 0px)) 1.5rem 2.2rem;
        position: relative;
        flex-shrink: 0;
    }

    .ova-imprint-hero-inner {
        max-width: 1140px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .ova-cobrand-lockup {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 1.05rem;
        margin-bottom: 0.9rem;
        flex-wrap: wrap;
    }

    .ova-cobrand-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
    }

    .ova-app-icon-hero {
        width: 84px;
        height: 84px;
        border-radius: 20px;
        object-fit: cover;
        border: 2px solid #E3B27C;
        box-shadow: 0 10px 26px rgba(0, 0, 0, 0.42);
        background: #0b142a;
    }

    .ova-crest-img {
        width: 84px;
        height: 84px;
        object-fit: contain;
        filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.4));
    }

    .ova-cobrand-caption {
        font-size: 0.66rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #f6d5a8;
    }

    .ova-cobrand-plus {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: rgba(9, 44, 54, 0.78);
        border: 1px solid rgba(227, 178, 124, 0.55);
        color: #E3B27C;
        font-weight: 800;
        font-size: 0.9rem;
        margin-bottom: 1.1rem;
    }

    #rs-home-jump-back-outer {
        width: 100%;
        max-width: 840px;
        margin: 0 auto 1.3rem;
    }

    #rs-home-jump-back {
        background: rgba(9, 30, 38, 0.86);
        border: 1.5px solid rgba(227, 178, 124, 0.72);
        border-radius: 16px;
        padding: 1rem 1.25rem;
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.32);
        align-items: center;
        justify-content: space-between;
        text-align: left;
    }

    .ova-imprint-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #f6d5a8;
        background: rgba(9, 44, 54, 0.72);
        border: 1px solid rgba(227, 178, 124, 0.55);
        padding: 0.28rem 0.85rem;
        border-radius: 999px;
        margin-bottom: 0.7rem;
    }

    .ova-imprint-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: clamp(2rem, 4.4vw, 3.05rem);
        font-weight: 800;
        color: #F4CFA0;
        letter-spacing: 0.02em;
        margin: 0 0 0.6rem 0;
        line-height: 1.15;
    }

    .ova-imprint-lead {
        font-size: 1.03rem;
        line-height: 1.65;
        color: #f1f5f9;
        max-width: 66ch;
        margin: 0 0 1.4rem 0;
    }

    .ova-hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        justify-content: center;
        align-items: center;
    }

    .ova-btn-bronze {
        display: inline-flex;
        align-items: center;
        gap: 0.48rem;
        min-height: 44px;
        background: #E3B27C;
        color: #09222a !important;
        font-weight: 800;
        font-size: 0.96rem;
        padding: 0.72rem 1.35rem;
        border-radius: 10px;
        text-decoration: none;
        border: 1px solid #f6d5a8;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
        transition: transform 0.15s ease, background-color 0.2s ease;
    }

    .ova-btn-bronze:hover,
    .ova-btn-bronze:focus-visible {
        background: #f0c694;
        transform: translateY(-1px);
    }

    .ova-btn-ghost {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        min-height: 44px;
        background: rgba(9, 34, 42, 0.78);
        color: #f8fafc !important;
        font-weight: 700;
        font-size: 0.94rem;
        padding: 0.72rem 1.25rem;
        border-radius: 10px;
        text-decoration: none;
        border: 1px solid rgba(227, 178, 124, 0.55);
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .ova-btn-ghost:hover,
    .ova-btn-ghost:focus-visible {
        background: rgba(15, 76, 92, 0.95);
        border-color: #f6d5a8;
    }

    .ova-home-body-container {
        width: 100%;
        max-width: 1160px;
        margin: 0 auto;
        padding: 2.15rem 1.5rem 1rem;
        flex-shrink: 0;
    }

    /* Section Headers */
    .ova-shelf-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin-bottom: 1.15rem;
    }

    .ova-shelf-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0;
        line-height: 1.2;
    }

    .ova-shelf-sub {
        font-size: 0.88rem;
        color: var(--rs-text-muted);
        margin: 0.2rem 0 0 0;
    }

    .ova-shelf-more {
        font-size: 0.88rem;
        font-weight: 800;
        color: var(--rs-primary);
        text-decoration: none;
    }

    .ova-shelf-more:hover,
    .ova-shelf-more:focus-visible {
        text-decoration: underline;
    }

    /* Twin Marquee Doors (Modeled on raggiesoft.com Hub) */
    .ova-doors-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2.6rem;
    }

    .ova-door-card {
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-top: 4px solid var(--rs-primary);
        border-radius: 16px;
        padding: 1.4rem 1.45rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 1.1rem;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.05);
    }

    .ova-door-card.is-crossroads {
        border-top-color: #d97706;
    }

    .ova-door-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        color: var(--rs-primary);
        margin-bottom: 0.35rem;
    }

    .ova-door-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 1.32rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0 0 0.4rem 0;
    }

    .ova-door-desc {
        font-size: 0.92rem;
        line-height: 1.58;
        color: var(--rs-text);
        opacity: 0.92;
        margin: 0;
    }

    .ova-door-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        align-items: center;
    }

    .ova-gateway-primary-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        min-height: 40px;
        padding: 0.55rem 1.05rem;
        border-radius: 9px;
        font-weight: 800;
        font-size: 0.88rem;
        text-decoration: none;
        background: var(--rs-primary);
        color: var(--rs-on-primary, #ffffff) !important;
    }

    .ova-gateway-secondary-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        min-height: 40px;
        padding: 0.52rem 0.95rem;
        border-radius: 9px;
        font-weight: 700;
        font-size: 0.85rem;
        text-decoration: none;
        background: var(--rs-bg);
        color: var(--rs-heading) !important;
        border: 1px solid var(--rs-border);
    }

    /* Authentic 2:3 Vertical Novel Book Jacket Shelf */
    .ova-bookshelf-2x3 {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 1.15rem;
        margin-bottom: 2.75rem;
    }

    @media (max-width: 1080px) {
        .ova-bookshelf-2x3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 620px) {
        .ova-bookshelf-2x3 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem;
        }
    }

    .ova-jacket-card {
        display: flex;
        flex-direction: column;
        text-decoration: none !important;
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-radius: 14px;
        padding: 0.65rem;
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .ova-jacket-card:hover,
    .ova-jacket-card:focus-visible {
        transform: translateY(-3px);
        border-color: var(--rs-primary);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
    }

    .ova-jacket-cover-wrap {
        width: 100%;
        aspect-ratio: 2 / 3;
        border-radius: 9px;
        overflow: hidden;
        background: #0b142a;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        position: relative;
    }

    .ova-jacket-cover-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .ova-jacket-badge {
        display: inline-block;
        font-size: 0.66rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--rs-primary);
        margin: 0.6rem 0 0.18rem;
    }

    .ova-jacket-title {
        font-size: 0.94rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0 0 0.25rem;
        line-height: 1.28;
    }

    .ova-jacket-desc {
        font-size: 0.78rem;
        line-height: 1.45;
        color: var(--rs-text-muted);
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* 16:9 Widescreen Story Arcs & Table of Illustrations Grid */
    .ova-widescreen-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
        gap: 1.15rem;
        margin-bottom: 2.75rem;
    }

    .ova-wide-card {
        display: flex;
        flex-direction: column;
        text-decoration: none !important;
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-radius: 14px;
        overflow: hidden;
        transition: transform 0.18s ease, border-color 0.18s ease;
    }

    .ova-wide-card:hover,
    .ova-wide-card:focus-visible {
        transform: translateY(-2px);
        border-color: var(--rs-primary);
    }

    .ova-wide-media {
        width: 100%;
        aspect-ratio: 16 / 9;
        background: #0f172a;
        overflow: hidden;
    }

    .ova-wide-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .ova-wide-body {
        padding: 1rem 1.1rem 1.15rem;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        flex: 1;
    }

    .ova-wide-kicker {
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--rs-primary);
    }

    .ova-wide-title {
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0;
        line-height: 1.3;
    }

    .ova-wide-meta {
        font-size: 0.8rem;
        color: var(--rs-text-muted);
        margin: 0.15rem 0 0;
    }

    /* Cloudbrook Hollow Dispatches & 3-Pillar Features */
    .ova-updates-grid,
    .ova-features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
        gap: 1.15rem;
        margin-bottom: 2.5rem;
    }

    .ova-feature-card {
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-radius: 14px;
        padding: 1.2rem 1.25rem;
    }

    .ova-feature-title {
        font-size: 1rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0 0 0.4rem 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .ova-feature-desc {
        font-size: 0.87rem;
        line-height: 1.58;
        color: var(--rs-text);
        opacity: 0.9;
        margin: 0;
    }

    @media (prefers-reduced-motion: reduce) {
        .ova-btn-bronze,
        .ova-jacket-card,
        .ova-wide-card {
            transition: none !important;
            transform: none !important;
        }
    }
</style>

<div class="stardust-mobile-scroll" id="stardust-main-content" style="flex: 1; background: var(--rs-bg); padding-bottom: 6rem;">

    <!-- 1. WELCOMING EDITORIAL MASTHEAD + RETURNING-READER RESUME CARD -->
    <section class="ova-imprint-hero" aria-label="RaggieSoft Book Reader and Ocean View Archives Welcome">
        <div class="ova-imprint-hero-inner">
            <div class="ova-cobrand-lockup" role="group" aria-label="RaggieSoft Book Reader and Ocean View Archives">
                <div class="ova-cobrand-item">
                    <img src="/icons/icon-512.png?v=20261207"
                         alt="RaggieSoft Book Reader App Icon"
                         class="ova-app-icon-hero">
                    <span class="ova-cobrand-caption">Book Reader</span>
                </div>
                <span class="ova-cobrand-plus" aria-hidden="true">&times;</span>
                <div class="ova-cobrand-item">
                    <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/logos/oceanview-archives.svg"
                         alt="Ocean View Archives Imprint Crest"
                         class="ova-crest-img">
                    <span class="ova-cobrand-caption">Literary Imprint</span>
                </div>
            </div>

            <div class="ova-imprint-badge">
                <i class="ph-fill ph-book-open-text" aria-hidden="true"></i> RaggieSoft Book Reader &bull; Ocean View Archives
            </div>

            <h1 class="ova-imprint-title">Ocean View Archives</h1>

            <p class="ova-imprint-lead">
                Read serialized contemporary novels, interactive <strong>Story Crossroads</strong> books, and sci-fi &amp; fantasy sagas inside <strong>RaggieSoft Book Reader</strong>&mdash;complete with offline saving, comfortable reading fonts, and companion soundtracks.
            </p>

            <!-- Conditional Returning-Reader Card (2:3 Vertical Book Cover, revealed automatically when `rs-last-read` exists) -->
            <div id="rs-home-jump-back-outer" style="display: none;">
                <div id="rs-home-jump-back">
                    <div style="display: flex; gap: 1rem; align-items: center; min-width: 220px; flex: 1;">
                        <div style="width: 58px; height: 87px; flex-shrink: 0; border-radius: 7px; overflow: hidden; border: 1px solid rgba(227, 178, 124, 0.55); box-shadow: 0 4px 12px rgba(0,0,0,0.35);">
                            <img id="rs-jump-cover" src="" alt="Active Book Cover" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div>
                            <span style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #f6d5a8; margin-bottom: 0.2rem;">
                                <img src="/icons/icon-192.png?v=20261207" alt="" aria-hidden="true" style="width: 16px; height: 16px; border-radius: 4px;">
                                <span>Welcome Back &bull; Continue Reading</span>
                            </span>
                            <h2 id="rs-jump-series" style="font-size: 1.18rem; margin: 0 0 0.15rem 0; font-weight: 800; color: #ffffff;">Loading...</h2>
                            <p id="rs-jump-part" style="font-size: 0.86rem; color: #cbd5e1; margin: 0;">Pick up right where you left off</p>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center;">
                        <a id="rs-jump-btn" href="#" class="ova-btn-bronze">
                            <i class="ph-fill ph-book-open" aria-hidden="true"></i> Resume Reading
                        </a>
                        <a href="/library" class="ova-btn-ghost">
                            <i class="ph-fill ph-books" aria-hidden="true"></i> All Books
                        </a>
                    </div>
                </div>
            </div>

            <!-- Strictly Three Focused Primary Actions -->
            <div class="ova-hero-actions">
                <a href="/library" class="ova-btn-bronze">
                    <i class="ph-fill ph-books" aria-hidden="true"></i> Browse Full Library<?= $volumeCount > 0 ? ' (' . $volumeCount . ' Books)' : '' ?>
                </a>
                <a href="/story-crossroads" class="ova-btn-ghost">
                    <i class="ph-fill ph-signpost" aria-hidden="true"></i> Story Crossroads<?= $crossroadsCount > 0 ? ' (' . $crossroadsCount . ')' : '' ?>
                </a>
                <a href="/arcs" class="ova-btn-ghost">
                    <i class="ph-fill ph-playlist" aria-hidden="true"></i> Story Arc Playlists<?= $storyArcCount > 0 ? ' (' . $storyArcCount . ')' : '' ?>
                </a>
            </div>
        </div>
    </section>

    <div class="ova-home-body-container">

        <!-- 2. TWIN MARQUEE DOORS (INSPIRED BY RAGGIESOFT.COM HUB) -->
        <section class="ova-doors-grid" aria-label="Primary Library Shelves">
            <article class="ova-door-card">
                <div>
                    <span class="ova-door-kicker">
                        <i class="ph-fill ph-book-open-text" aria-hidden="true"></i> Ocean View Archives &bull; Complete Library
                    </span>
                    <h2 class="ova-door-title">Standalone Novels &amp; Personal Shelves</h2>
                    <p class="ova-door-desc">
                        Explore grounded contemporary Virginia fiction, sci-fi directives, and fantasy sagas. Save chapters for offline travel, organize custom shelves, and pick up your bookmarks across devices.
                    </p>
                </div>
                <div class="ova-door-actions">
                    <a href="/library" class="ova-gateway-primary-btn">
                        <i class="ph-fill ph-books" aria-hidden="true"></i> Open Full Library
                    </a>
                    <a href="/bookmarks" class="ova-gateway-secondary-btn">
                        <i class="ph-fill ph-bookmark" aria-hidden="true"></i> Bookmarks &amp; Notes
                    </a>
                    <a href="/settings" class="ova-gateway-secondary-btn">
                        <i class="ph-fill ph-text-aa" aria-hidden="true"></i> Fonts &amp; Themes
                    </a>
                </div>
            </article>

            <article class="ova-door-card is-crossroads">
                <div>
                    <span class="ova-door-kicker" style="color: #d97706;">
                        <i class="ph-fill ph-signpost" aria-hidden="true"></i> Interactive &amp; Multi-Viewpoint Shelves
                    </span>
                    <h2 class="ova-door-title">Story Crossroads, Parallel Perspectives &amp; The Great Beyond</h2>
                    <p class="ova-door-desc">
                        Choose coequal routes in <strong>Story Crossroads</strong>, jump across major character separations in <strong>Parallel Perspectives</strong> attached mini-novels, or visit The Timekeeper's stop-motion <strong>Great Beyond Library</strong>.
                    </p>
                </div>
                <div class="ova-door-actions">
                    <a href="/story-crossroads" class="ova-gateway-primary-btn" style="background: #b45309;">
                        <i class="ph-fill ph-signpost" aria-hidden="true"></i> Story Crossroads<?= $crossroadsCount > 0 ? ' (' . $crossroadsCount . ')' : '' ?>
                    </a>
                    <a href="/parallel-perspectives" class="ova-gateway-secondary-btn">
                        <i class="ph-fill ph-arrows-split" aria-hidden="true"></i> Parallel Perspectives<?= $perspectivesCount > 0 ? ' (' . $perspectivesCount . ')' : '' ?>
                    </a>
                    <a href="/great-beyond" class="ova-gateway-secondary-btn">
                        <i class="ph-fill ph-train" aria-hidden="true"></i> The Great Beyond<?= $greatBeyondCount > 0 ? ' (' . $greatBeyondCount . ')' : '' ?>
                    </a>
                </div>
            </article>
        </section>

        <!-- 3. TACTILE 2:3 VERTICAL BOOK JACKET SHELF -->
        <?php if (!empty($featuredBooks)): ?>
        <section aria-labelledby="ova-featured-books-heading">
            <div class="ova-shelf-header">
                <div>
                    <h2 id="ova-featured-books-heading" class="ova-shelf-title">Featured Novels</h2>
                    <p class="ova-shelf-sub">Featured novels across contemporary fiction, Story Crossroads, and spaceflight</p>
                </div>
                <a href="/library" class="ova-shelf-more">
                    Browse All <?= $volumeCount ?> Volumes &rarr;
                </a>
            </div>

            <div class="ova-bookshelf-2x3">
                <?php foreach ($featuredBooks as $fBook):
                    $fSlug = (string)($fBook['slug'] ?? '');
                    $fTitle = (string)($fBook['title'] ?? $fSlug);
                    $fImage = (string)($fBook['image'] ?? ('/raggiesoft-books/images/covers/2x3/' . $fSlug . '.jpg'));
                    $fCoverUrl = str_starts_with($fImage, 'http') ? $fImage : ($cdnBaseUrl . $fImage);
                    $fShortDesc = (string)($fBook['short_description'] ?? ($fBook['description'] ?? ''));
                    $fIsCrossroads = !empty($fBook['is_crossroads']) || (($fBook['library'] ?? '') === 'story-crossroads');
                ?>
                <a href="/<?= htmlspecialchars($fSlug) ?>" class="ova-jacket-card">
                    <div class="ova-jacket-cover-wrap">
                        <img src="<?= htmlspecialchars($fCoverUrl) ?>"
                             alt="<?= htmlspecialchars($fTitle) ?> book cover"
                             width="320"
                             height="480"
                             loading="lazy"
                             decoding="async">
                    </div>
                    <span class="ova-jacket-badge">
                        <?= $fIsCrossroads ? 'Story Crossroads' : 'Ocean View Novel' ?>
                    </span>
                    <h3 class="ova-jacket-title"><?= htmlspecialchars($fTitle) ?></h3>
                    <?php if ($fShortDesc !== ''): ?>
                    <p class="ova-jacket-desc"><?= htmlspecialchars($fShortDesc) ?></p>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- 4. 16:9 STORY ARC PLAYLISTS & LIBRARY-WIDE TABLE OF ILLUSTRATIONS -->
        <section aria-labelledby="ova-arcs-and-art-heading">
            <div class="ova-shelf-header">
                <div>
                    <h2 id="ova-arcs-and-art-heading" class="ova-shelf-title">Story Arc Playlists &amp; Scene Illustrations</h2>
                    <p class="ova-shelf-sub">Curated reading playlists and illustrated chapter galleries across the library</p>
                </div>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="/arcs" class="ova-shelf-more">All <?= $storyArcCount > 0 ? $storyArcCount . ' ' : '' ?>Story Arcs &rarr;</a>
                    <a href="/illustrations" class="ova-shelf-more">All <?= number_format($homeTotalIllustrations) ?> Illustrations &rarr;</a>
                </div>
            </div>

            <div class="ova-widescreen-grid">
                <?php foreach ($featuredArcs as $arc):
                    $arcTitle = (string)($arc['title'] ?? 'Story Arc');
                    $arcSeries = (string)($arc['series_title'] ?? 'Ocean View Archives');
                    $arcStartUrl = (string)($arc['start_url'] ?? '/arcs');
                    $arcImgRaw = (string)($arc['image'] ?? '/raggiesoft-books/images/og/oceanview-archives.jpg');
                    $arcImgUrl = str_starts_with($arcImgRaw, 'http') ? $arcImgRaw : ($cdnBaseUrl . $arcImgRaw);
                    $arcParts = (int)($arc['part_count'] ?? 0);
                    $arcBonus = (int)($arc['backstage_count'] ?? 0);
                ?>
                <a href="<?= htmlspecialchars($arcStartUrl) ?>" class="ova-wide-card">
                    <div class="ova-wide-media">
                        <img src="<?= htmlspecialchars($arcImgUrl) ?>"
                             alt="<?= htmlspecialchars($arcTitle) ?> illustration"
                             width="640"
                             height="360"
                             loading="lazy"
                             decoding="async">
                    </div>
                    <div class="ova-wide-body">
                        <span class="ova-wide-kicker"><?= htmlspecialchars($arcSeries) ?> &bull; Story Arc</span>
                        <h3 class="ova-wide-title"><?= htmlspecialchars($arcTitle) ?></h3>
                        <p class="ova-wide-meta">
                            <?= $arcParts ?> Chapters<?= $arcBonus > 0 ? ' + ' . $arcBonus . ' Backstage Bonus' : '' ?>
                        </p>
                    </div>
                </a>
                <?php endforeach; ?>

                <!-- Dedicated 16:9 Card for the Library-Wide Table of Illustrations -->
                <a href="/illustrations" class="ova-wide-card">
                    <div class="ova-wide-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/scenes/rachel/b021/feb_2016_saacurc_kincaid_student_center_school_colors_clothespins.jpg"
                             alt="Library-Wide Table of Illustrations across Ocean View Archives novels"
                             width="640"
                             height="360"
                             loading="lazy"
                             decoding="async">
                    </div>
                    <div class="ova-wide-body">
                        <span class="ova-wide-kicker">Visual Art Gallery &bull; Scene Artwork</span>
                        <h3 class="ova-wide-title">Library-Wide Table of Illustrations</h3>
                        <p class="ova-wide-meta">Browse and inspect all <?= number_format($homeTotalIllustrations) ?> illustrated chapter plates</p>
                    </div>
                </a>
            </div>
        </section>

        <!-- 5. COMPANION RAGGIESOFT APPS (RAGGIESOFT ENGINE ROOM & RAGGIESOFT BACKSTAGE) -->
        <section style="margin-bottom: 2.6rem;" aria-labelledby="ova-companion-apps-heading">
            <div class="ova-shelf-header">
                <div>
                    <h2 id="ova-companion-apps-heading" class="ova-shelf-title">Companion RaggieSoft Experiences</h2>
                    <p class="ova-shelf-sub">Original concept albums, sing-along lyrics, bonus scenes, and album liner vaults</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.15rem;">
                <!-- Companion 1: RaggieSoft Engine Room -->
                <article style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 16px; padding: 1.25rem 1.35rem; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/engine-room-records/images/pwa-icons/icon-192.png?v=20261207"
                             alt="RaggieSoft Engine Room App Icon"
                             width="60"
                             height="60"
                             loading="lazy"
                             style="width: 60px; height: 60px; border-radius: 14px; object-fit: cover; flex-shrink: 0; box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);">
                        <div>
                            <span style="display: block; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary); margin-bottom: 0.15rem;">
                                Engine Room Records &bull; Albums &amp; Story Cinema™
                            </span>
                            <h3 style="font-size: 1.14rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.28rem 0;">
                                RaggieSoft Engine Room
                            </h3>
                            <p style="font-size: 0.88rem; line-height: 1.5; color: var(--rs-text); opacity: 0.9; margin: 0;">
                                Stream or save offline Rock Operas, concept albums, Story Cinema™ features, and synchronized sing-along lyrics connected to these novels.
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; align-items: center;">
                        <a href="https://music.raggiesoft.com" data-no-spa="true" class="ova-gateway-primary-btn">
                            <i class="ph-fill ph-headphones" aria-hidden="true"></i> Open RaggieSoft Engine Room
                        </a>
                        <a href="https://music.raggiesoft.com/story-cinema" data-no-spa="true" class="ova-gateway-secondary-btn">
                            <i class="ph-fill ph-film-strip" aria-hidden="true"></i> Story Cinema™
                        </a>
                        <a href="https://music.raggiesoft.com/radio" data-no-spa="true" class="ova-gateway-secondary-btn">
                            <i class="ph-fill ph-broadcast" aria-hidden="true"></i> Radio
                        </a>
                    </div>
                </article>

                <!-- Companion 2: RaggieSoft Backstage -->
                <article style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 16px; padding: 1.25rem 1.35rem; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-backstage/images/pwa-icons/icon-192.png?v=20261207"
                             alt="RaggieSoft Backstage App Icon"
                             width="60"
                             height="60"
                             loading="lazy"
                             style="width: 60px; height: 60px; border-radius: 14px; object-fit: cover; flex-shrink: 0; box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);">
                        <div>
                            <span style="display: block; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary); margin-bottom: 0.15rem;">
                                Official Media Companion &bull; Spoiler-Protected
                            </span>
                            <h3 style="font-size: 1.14rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.28rem 0;">
                                RaggieSoft Backstage
                            </h3>
                            <p style="font-size: 0.88rem; line-height: 1.5; color: var(--rs-text); opacity: 0.9; margin: 0;">
                                Browse chapter-organized bonus scenes and correspondence across novels, spoiler-free campus guides, and all 40 album liner vaults.
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; align-items: center;">
                        <a href="https://backstage.raggiesoft.com" data-no-spa="true" class="ova-gateway-primary-btn">
                            <i class="ph-fill ph-film-slate" aria-hidden="true"></i> Open Backstage
                        </a>
                        <a href="https://backstage.raggiesoft.com/books" data-no-spa="true" class="ova-gateway-secondary-btn">
                            <i class="ph-fill ph-books" aria-hidden="true"></i> By Book
                        </a>
                        <a href="https://backstage.raggiesoft.com/music" data-no-spa="true" class="ova-gateway-secondary-btn">
                            <i class="ph-fill ph-vinyl-record" aria-hidden="true"></i> Album Liner Vault
                        </a>
                    </div>
                </article>
            </div>
        </section>

        <!-- 6. LATEST CLOUDBROOK HOLLOW DISPATCHES -->
        <?php if (!empty($cloudbrookUpdates)): ?>
        <section aria-labelledby="ova-updates-heading">
            <div class="ova-shelf-header">
                <div>
                    <h2 id="ova-updates-heading" class="ova-shelf-title">Latest from Cloudbrook Hollow</h2>
                    <p class="ova-shelf-sub">Recent studio notes from Hallie Sutton &amp; Jonah Holbrook</p>
                </div>
                <a href="https://updates.raggiesoft.com" data-no-spa="true" class="ova-shelf-more">
                    All Dispatches &rarr;
                </a>
            </div>

            <div class="ova-updates-grid">
                <?php foreach ($cloudbrookUpdates as $upd): ?>
                <a href="<?= htmlspecialchars($upd['url']) ?>" data-no-spa="true" class="ova-feature-card" style="text-decoration: none; display: block;">
                    <?php if ($upd['date'] !== ''): ?>
                    <span style="display: block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: var(--rs-primary); margin-bottom: 0.25rem;">
                        <?= htmlspecialchars($upd['date']) ?>
                    </span>
                    <?php endif; ?>
                    <h3 style="font-size: 0.98rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.35rem 0; line-height: 1.32;">
                        <?= htmlspecialchars($upd['title']) ?>
                    </h3>
                    <p class="ova-feature-desc"><?= htmlspecialchars($upd['summary']) ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- 7. THREE-PILLAR READING COMFORT OVERVIEW + QUIET LINK TO /STATS -->
        <section aria-labelledby="ova-reader-features-heading">
            <div class="ova-shelf-header">
                <h2 id="ova-reader-features-heading" class="ova-shelf-title">Built for Comfortable, Distraction-Free Reading</h2>
                <a href="/stats" class="ova-shelf-more">
                    <i class="ph-fill ph-chart-bar" aria-hidden="true"></i> By the Numbers &amp; Word Counts &rarr;
                </a>
            </div>
            <div class="ova-features-grid">
                <div class="ova-feature-card">
                    <h3 class="ova-feature-title">
                        <i class="ph-fill ph-text-aa" style="color: var(--rs-primary);" aria-hidden="true"></i> Six Reading Palettes &amp; Accessible Fonts
                    </h3>
                    <p class="ova-feature-desc">
                        Switch effortlessly between <em>Atkinson Hyperlegible</em>, <em>OpenDyslexic</em>, <em>Lora</em>, and <em>Georgia</em> with adjustable text size, line spacing, and Daylight, Warm Sepia, and Night themes.
                    </p>
                </div>
                <div class="ova-feature-card">
                    <h3 class="ova-feature-title">
                        <i class="ph-fill ph-cloud-arrow-down" style="color: var(--rs-primary);" aria-hidden="true"></i> Read Anywhere, Online or Offline
                    </h3>
                    <p class="ova-feature-desc">
                        Save whole books for airplane or commute reading. Your active chapter, Story Crossroads choices, bookmarks, and highlights stay privately on your device with no account required.
                    </p>
                </div>
                <div class="ova-feature-card">
                    <h3 class="ova-feature-title">
                        <i class="ph-fill ph-headphones" style="color: var(--rs-primary);" aria-hidden="true"></i> Synchronized Companion Soundtracks
                    </h3>
                    <p class="ova-feature-desc">
                        Chapters with original <a href="https://music.raggiesoft.com" data-no-spa="true" style="color: var(--rs-primary); font-weight: 700;">Engine Room Records</a> songs include an optional built-in soundtrack bar with sing-along lyrics that never plays automatically.
                    </p>
                </div>
            </div>
        </section>

        <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--rs-border); font-size: 0.8rem; color: var(--rs-text-muted); line-height: 1.5; text-align: center;">
            <strong>Work of Fiction Disclaimer:</strong> All novels, characters, bands, universities (including Commonwealth Polytechnic Institute / CPI), corporations (including OmniCorp, Axiom, Apex Records, Prairie Coachworks, and Sainte-Claire), transit agencies (Blue Ridge Transit), and events depicted in the Ocean View Archives are works of fiction. Any resemblance to actual persons, living or dead, businesses, institutions, or events is purely coincidental.
        </div>

    </div>
</div>

<!-- Render persistent mobile/tablet bottom tab navigation bar -->
<?php include __DIR__ . "/../includes/components/bottom-nav.php"; ?>

<!--
  CLIENT-SIDE "RESUME READING" & LAUNCH-BEHAVIOR CONTROLLER:
  1. Checks saved launch preference: if set to resume automatically, navigates to the
     last active chapter once per browser session.
  2. Populates `#rs-home-jump-back-outer` with the active novel's authentic 2:3 book
     cover and chapter completion percentage whenever a reading session exists.
-->
<script>
(function() {
    const catalog = <?php echo json_encode($books, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]'; ?>;
    const lastRead = localStorage.getItem('rs-last-read');
    const launchBehavior = localStorage.getItem('rs-launch-behavior') || 'home';

    if (launchBehavior === 'resume' && lastRead && window.location.pathname === '/' && !sessionStorage.getItem('rs-prevent-auto-redirect')) {
        sessionStorage.setItem('rs-prevent-auto-redirect', 'true');
        window.location.replace(lastRead);
    }

    if (lastRead) {
        const parts = lastRead.split('?')[0].split('/').filter(function(p) { return p.length > 0; });
        if (parts.length >= 1) {
            const seriesSlug = parts[0];
            const seriesData = catalog.find(function(b) { return b.slug === seriesSlug; });
            if (seriesData) {
                const jumpBackOuter = document.getElementById('rs-home-jump-back-outer');
                if (jumpBackOuter) {
                    jumpBackOuter.style.display = 'block';
                    document.getElementById('rs-jump-series').textContent = seriesData.title;
                    document.getElementById('rs-jump-cover').src = "<?php echo $cdnBaseUrl; ?>" + seriesData.image;
                    const jumpBtn = document.getElementById('rs-jump-btn');
                    jumpBtn.href = lastRead;
                    try {
                        const progressMap = JSON.parse(localStorage.getItem('rs-reading-progress') || '{}');
                        const bookProg = progressMap && progressMap[seriesSlug];
                        const partEl = document.getElementById('rs-jump-part');
                        if (bookProg && typeof bookProg.percentComplete === 'number') {
                            const pct = Math.max(1, Math.min(100, Math.round(bookProg.percentComplete)));
                            if (partEl) {
                                partEl.textContent = (bookProg.title ? (bookProg.title + ' • ') : '') + pct + '% complete';
                            }
                            jumpBtn.innerHTML = '<i class="ph-fill ph-book-open" aria-hidden="true"></i> Continue &bull; ' + pct + '%';
                            if (bookProg.url) {
                                jumpBtn.href = bookProg.url;
                            }
                        }
                    } catch (e) {}
                }
            }
        }
    }
})();
</script>
