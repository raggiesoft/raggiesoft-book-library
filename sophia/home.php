<?php
/*
 * =============================================================================
 * READ-ALONG TEACHING GUIDE: sophia/home.php
 * =============================================================================
 * WHAT PAGE THIS FILE RENDERS:
 *     This template renders `https://books.raggiesoft.com/` — the front-door
 *     Home Page for **Ocean View Archives** and the **RaggieSoft Book Reader**!
 *
 * HOW IT CONNECTS TO `eleanor/isabel.php` & `paige.php`:
 *     1. When a visitor navigates to `/`, `eleanor/isabel.php` sets `$isHome = true`,
 *        injects `$cdnBaseUrl`, `$siteName`, and `$requestUri`, renders the
 *        global `<head>` + top application header bar (`header.php` + `app-header.php`),
 *        and `require_once`s this file (`sophia/home.php`).
 *     2. Here in PHP, we load TWO static JSON manifests compiled by `paige.php`:
 *          - `catalog.json`: Gives us the live `$books` array (for `$volumeCount`
 *            and for matching cover art in the client-side "Resume Reading" card).
 *          - `library-stats.json`: Gives us live story words, curated lore words,
 *            combined page estimates, and 90,000-word novel equivalents.
 *
 * WHAT THE READER SEES & INTERACTS WITH:
 *     1. Co-Branded Hero Banner pairing the RaggieSoft Book Reader App Icon with
 *        the Ocean View Archives Imprint Crest.
 *     2. Conditional **Active Reading Session Card** (`#rs-home-jump-back-outer`):
 *        hidden by default (`display: none`) for first-time visitors, and revealed
 *        automatically by JavaScript whenever `localStorage['rs-last-read']` holds
 *        a chapter in progress!
 *     3. Full Library Gateway Card (`/library`, `/illustrations`, `/stats`,
 *        `/bookmarks`, `/settings`) + Live Corpus Telemetry Strip.
 *     4. Featured Showcase Grid (*The Eleventh Child*, *The Rachel Narrative*,
 *        *The Uncharted Waystation*, *Library-Wide Table of Illustrations*,
 *        *The Stardust Engine*, *Escape Velocity: Ad Astra*, and *Contemporary
 *        Fiction Library*).
 *     5. 3-Pillar Reader Feature Overview (Dyslexia-friendly typography, Offline PWA
 *        caching, and Engine Room Records companion scores) + Editorial Callout.
 *
 * 100-LEVEL JSON-LD & STORAGE CONCEPTS TO NOTICE HERE:
 *     - Right below `?>`, `<script type="application/ld+json">` embeds Schema.org
 *       structured data for search engines. Unlike executable `<script>` blocks,
 *       JSON-LD MUST be 100% strict JSON (which forbids `//` or `/*` comments!),
 *       so comments explaining JSON-LD always go right outside the `<script>` tag.
 *     - At the bottom of the file, notice how `sessionStorage` and `localStorage`
 *       work together when `'rs-launch-behavior'` is set to `'resume'`:
 *       `localStorage` persists forever across restarts, whereas `sessionStorage`
 *       clears when the tab closes—preventing an infinite redirect loop if the
 *       reader intentionally clicks the "Home" button later during the same session!
 * =============================================================================
 */

// Import shared routing state provided by `eleanor/isabel.php`.
global $cdnBaseUrl, $siteName, $requestUri;

// Step 1: Load the master `catalog.json` (preferring local NVMe workspace disk, falling back to CDN).
$localCatalogPath = dirname(__DIR__, 4) . '/raggiesoft-assets/raggiesoft-books/books/catalog.json';
$catalogUrl = $cdnBaseUrl . '/raggiesoft-books/books/catalog.json';
$catalogData = is_file($localCatalogPath)
    ? @file_get_contents($localCatalogPath)
    : @file_get_contents($catalogUrl);
$books = [];

if ($catalogData) {
    $books = json_decode($catalogData, true) ?? [];
}
$volumeCount = count($books);

// Step 2: Load `data/library-stats.json` (compiled by `paige.php`) for live word/page counts on the homepage.
$localStatsPath = dirname(__DIR__) . '/data/library-stats.json';
$cdnStatsUrl = $cdnBaseUrl . '/raggiesoft-books/json/library-stats.json';
$rawStatsJson = is_file($localStatsPath)
    ? @file_get_contents($localStatsPath)
    : @file_get_contents($cdnStatsUrl);
$libraryStats = $rawStatsJson ? (json_decode($rawStatsJson, true) ?? []) : [];
$homeTotals = $libraryStats['totals'] ?? $libraryStats;
$homeStoryWords = (int)($homeTotals['total_story_words'] ?? ($homeTotals['story_word_count'] ?? 0));
$homeLoreWords = (int)($homeTotals['total_curated_lore_words'] ?? ($homeTotals['lore_word_count'] ?? 0));
$homeCombinedWords = (int)($homeTotals['total_combined_words'] ?? ($homeTotals['combined_word_count'] ?? ($homeStoryWords + $homeLoreWords)));
$homeTotalPages = (int)($homeTotals['total_combined_pages'] ?? ($homeTotals['estimated_total_pages'] ?? ($homeCombinedWords > 0 ? ceil($homeCombinedWords / 275) : 0)));
$homeNovelEquivs = (float)($homeTotals['total_novel_equivalents'] ?? ($homeTotals['standard_90k_novel_equivalents_story'] ?? ($homeStoryWords > 0 ? round($homeStoryWords / 90000, 1) : 0)));
$homeTotalIllustrations = (int)($homeTotals['total_illustrations'] ?? 457);
?>

<!--
  STRUCTURED DATA (`application/ld+json`):
  Provides machine-readable Schema.org `Publisher` and `CollectionPage` metadata to search
  engines. Kept comment-free inside the tag because strict JSON syntax does not allow comments.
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
      "name": "Ocean View Archives — Literary Imprint & Book Reader Hub",
      "url": "https://books.raggiesoft.com",
      "description": "Directory of literary works, prominently featuring The Eleventh Child: The Story of Jordan, The Rachel Narrative, The Uncharted Waystation, and the Library-Wide Table of Illustrations."
    }
  ]
}
</script>

<style>
    /* =========================================================================
       OCEAN VIEW ARCHIVES HOME PAGE STYLES
       ========================================================================= */
    .ova-imprint-hero {
        background: linear-gradient(145deg, #092c36 0%, #0F4C5C 60%, #0a3642 100%);
        color: #ffffff;
        border-bottom: 4px solid #E3B27C;
        padding: calc(2rem + env(safe-area-inset-top, 0px)) 1.5rem 2.35rem;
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
        gap: 1.15rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }

    .ova-cobrand-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.4rem;
    }

    .ova-app-icon-hero {
        width: 96px;
        height: 96px;
        border-radius: 22px;
        object-fit: cover;
        border: 2px solid #E3B27C;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45), 0 0 20px rgba(227, 178, 124, 0.22);
        background: #0b142a;
    }

    .ova-crest-img {
        width: 96px;
        height: 96px;
        object-fit: contain;
        filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.4));
    }

    .ova-cobrand-caption {
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #f6d5a8;
        opacity: 0.92;
    }

    .ova-cobrand-plus {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 999px;
        background: rgba(9, 44, 54, 0.78);
        border: 1px solid rgba(227, 178, 124, 0.55);
        color: #E3B27C;
        font-weight: 800;
        font-size: 0.95rem;
        margin-bottom: 1.2rem;
    }

    /* Welcoming Hero Active Reading Session Card:
       Sits natively inside the Hero banner so returning readers immediately see
       their active book and "Resume Reading" button above the fold with zero layout clipping. */
    #rs-home-jump-back-outer {
        width: 100%;
        max-width: 860px;
        margin: 0 auto 1.35rem;
    }

    #rs-home-jump-back {
        background: rgba(9, 30, 38, 0.84);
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
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .ova-home-body-container {
        width: 100%;
        max-width: 1140px;
        margin: 0 auto;
        padding: 2.25rem 1.5rem 1rem;
        flex-shrink: 0;
    }

    .ova-imprint-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #f6d5a8;
        background: rgba(9, 44, 54, 0.72);
        border: 1px solid rgba(227, 178, 124, 0.55);
        padding: 0.3rem 0.85rem;
        border-radius: 999px;
        margin-bottom: 0.75rem;
    }

    .ova-imprint-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: clamp(2rem, 4.5vw, 3.2rem);
        font-weight: 800;
        color: #F4CFA0;
        letter-spacing: 0.03em;
        margin: 0 0 0.65rem 0;
        line-height: 1.15;
    }

    .ova-imprint-lead {
        font-size: 1.05rem;
        line-height: 1.65;
        color: #f1f5f9;
        max-width: 68ch;
        margin: 0 0 1.5rem 0;
    }

    .ova-hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        justify-content: center;
        align-items: center;
    }

    .ova-btn-bronze {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #E3B27C;
        color: #09222a !important;
        font-weight: 800;
        font-size: 0.98rem;
        padding: 0.78rem 1.45rem;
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
        background: rgba(9, 34, 42, 0.78);
        color: #f8fafc !important;
        font-weight: 600;
        font-size: 0.95rem;
        padding: 0.78rem 1.3rem;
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

    /* Prominent Library Gateway Card */
    .ova-library-gateway {
        background: var(--rs-surface);
        border: 2px solid var(--rs-border);
        border-left: 6px solid #E3B27C;
        border-radius: 14px;
        padding: 1.5rem;
        margin-bottom: 2.5rem;
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
    }

    .ova-library-gateway-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        align-items: center;
    }

    .ova-gateway-primary-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.72rem 1.3rem;
        border-radius: 9px;
        font-weight: 800;
        font-size: 0.95rem;
        text-decoration: none;
        background: var(--rs-primary);
        color: var(--rs-on-primary, #ffffff) !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
    }

    .ova-gateway-secondary-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.68rem 1.05rem;
        border-radius: 9px;
        font-weight: 700;
        font-size: 0.88rem;
        text-decoration: none;
        background: var(--rs-bg);
        color: var(--rs-heading) !important;
        border: 1px solid var(--rs-border);
    }

    /* Universe Cards Grid */
    .ova-universes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2.75rem;
    }

    .ova-universe-card {
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .ova-universe-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.12);
    }

    .ova-universe-media {
        width: 100%;
        aspect-ratio: 16 / 9;
        background: #0f172a;
        overflow: hidden;
        position: relative;
        border-bottom: 1px solid var(--rs-border);
    }

    .ova-universe-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .ova-universe-body {
        padding: 1.35rem;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .ova-universe-tag {
        display: inline-block;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--rs-primary);
        margin-bottom: 0.35rem;
    }

    .ova-universe-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 1.3rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0 0 0.55rem 0;
        line-height: 1.25;
    }

    .ova-universe-desc {
        font-size: 0.92rem;
        line-height: 1.6;
        color: var(--rs-text);
        opacity: 0.9;
        margin: 0 0 1.25rem 0;
    }

    .ova-universe-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        width: 100%;
        padding: 0.65rem 1rem;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.9rem;
        text-decoration: none;
        background: var(--rs-primary);
        color: var(--rs-on-primary, #ffffff) !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }

    .ova-universe-sublink {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        width: 100%;
        margin-top: 0.5rem;
        padding: 0.52rem 0.9rem;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.82rem;
        text-decoration: none;
        background: var(--rs-bg);
        color: var(--rs-heading) !important;
        border: 1px solid var(--rs-border);
        transition: border-color 0.15s ease, color 0.15s ease;
    }

    .ova-universe-sublink:hover,
    .ova-universe-sublink:focus-visible {
        border-color: var(--rs-primary);
        color: var(--rs-primary) !important;
    }

    /* 3-Pillar Reader Architecture Features */
    .ova-features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2.5rem;
    }

    .ova-feature-card {
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-radius: 12px;
        padding: 1.25rem;
    }

    .ova-feature-title {
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--rs-heading);
        margin: 0 0 0.45rem 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .ova-feature-desc {
        font-size: 0.88rem;
        line-height: 1.6;
        color: var(--rs-text);
        opacity: 0.9;
        margin: 0;
    }

    /* Automated Typesetting Callout */
    .ova-pipeline-banner {
        background: var(--rs-surface);
        border: 1px solid var(--rs-border);
        border-left: 4px solid var(--rs-primary);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2.5rem;
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        align-items: center;
        justify-content: space-between;
    }
</style>

<!-- 
  MAIN CONTAINER
  Uses mobile scrolling rules, appending padding to avoid collision 
  with the sticky bottom navigation menu.
-->
<div class="stardust-mobile-scroll" id="stardust-main-content" style="flex: 1; background: var(--rs-bg); padding-bottom: 6rem;">

    <!-- 
      OCEAN VIEW ARCHIVES + RAGGIESOFT BOOK READER CO-BRANDED HERO
      Showcases both the RaggieSoft Book Reader App Icon and the Ocean View Archives Imprint Crest.
    -->
    <section class="ova-imprint-hero" aria-label="Ocean View Archives and RaggieSoft Book Reader Introduction">
        <div class="ova-imprint-hero-inner">
            <div class="ova-cobrand-lockup" role="group" aria-label="RaggieSoft Book Reader App and Ocean View Archives Imprint">
                <div class="ova-cobrand-item">
                    <img src="/icons/icon-512.png?v=20261207"
                         alt="RaggieSoft Book Reader App Icon"
                         class="ova-app-icon-hero">
                    <span class="ova-cobrand-caption">Book Reader App</span>
                </div>
                <span class="ova-cobrand-plus" aria-hidden="true">&times;</span>
                <div class="ova-cobrand-item">
                    <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/logos/oceanview-archives.svg"
                         alt="Ocean View Archives Imprint Crest"
                         class="ova-crest-img">
                    <span class="ova-cobrand-caption">Publishing Imprint</span>
                </div>
            </div>

            <div class="ova-imprint-badge">
                <i class="ph-fill ph-book-open-text"></i> RaggieSoft Book Reader &bull; Official Literary Imprint of RaggieSoft Media
            </div>

            <h1 class="ova-imprint-title">Ocean View Archives</h1>

            <p class="ova-imprint-lead">
                A grounded, unshakeable literary sanctuary built to preserve and bind the history of the pack. Read serialized contemporary novels, sci-fi directives, and fantasy sagas inside the distraction-free <strong>RaggieSoft Book Reader</strong>&mdash;complete with offline caching, dyslexia-friendly typography, and companion soundtracks.
            </p>

            <!-- 
              WELCOMING CONTINUE READING CARD (EMBEDDED INSIDE HERO)
              Hidden by default; appears right inside the welcoming Hero banner if the reader
              has an active 'rs-last-read' book in localStorage.
            -->
            <div id="rs-home-jump-back-outer" style="display: none;">
                <div id="rs-home-jump-back">
                    <div style="display: flex; gap: 1rem; align-items: center; min-width: 220px; flex: 1;">
                        <div style="width: 58px; height: 87px; flex-shrink: 0; border-radius: 7px; overflow: hidden; border: 1px solid rgba(227, 178, 124, 0.55); box-shadow: 0 4px 12px rgba(0,0,0,0.35);">
                            <img id="rs-jump-cover" src="" alt="Cover" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div>
                            <span style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #f6d5a8; margin-bottom: 0.2rem;">
                                <img src="/icons/icon-192.png?v=20261207" alt="" aria-hidden="true" style="width: 16px; height: 16px; border-radius: 4px;">
                                <span>Welcome Back &bull; Active Reading Session</span>
                            </span>
                            <h2 id="rs-jump-series" style="font-size: 1.2rem; margin: 0 0 0.15rem 0; font-weight: 800; color: #ffffff;">Loading...</h2>
                            <p id="rs-jump-part" style="font-size: 0.86rem; color: #cbd5e1; margin: 0;">Pick up right where you left off</p>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center;">
                        <a id="rs-jump-btn" href="#" class="ova-btn-bronze">
                            <i class="ph-fill ph-book-open"></i> Resume Reading
                        </a>
                        <a href="/library" class="ova-btn-ghost">
                            <i class="ph-fill ph-books"></i> Full Library
                        </a>
                    </div>
                </div>
            </div>

            <div class="ova-hero-actions">
                <a href="/aubrie" class="ova-btn-bronze">
                    <i class="ph-fill ph-star"></i> Featured: The Eleventh Child
                </a>
                <a href="/rachel" class="ova-btn-bronze">
                    <i class="ph-fill ph-star"></i> Featured: The Rachel Narrative
                </a>
                <a href="/waystation" class="ova-btn-bronze">
                    <i class="ph-fill ph-compass"></i> Featured: The Uncharted Waystation
                </a>
                <a href="/story-crossroads" class="ova-btn-bronze">
                    <i class="ph-fill ph-signpost"></i> Story Crossroads Library
                </a>
                <a href="/great-beyond" class="ova-btn-bronze">
                    <i class="ph-fill ph-train"></i> The Great Beyond Library
                </a>
                <a href="/illustrations" class="ova-btn-ghost">
                    <i class="ph-fill ph-images"></i> Library-Wide Table of Illustrations
                </a>
                <a href="/stats" class="ova-btn-ghost">
                    <i class="ph-fill ph-chart-bar"></i> Live Word Count &amp; Scale (<?= $homeCombinedWords > 0 ? number_format($homeCombinedWords / 1000000, 2) . 'M Words' : 'Stats' ?>)
                </a>
                <a href="/library" class="ova-btn-ghost">
                    <i class="ph-fill ph-books"></i> Browse the Full Library<?= $volumeCount > 0 ? ' (' . $volumeCount . ' Volumes)' : '' ?>
                </a>
            </div>
        </div>
    </section>

    <!-- 
      HOME PAGE CONTENT CONTAINER
    -->
    <div class="ova-home-body-container">

        <!-- 
          PROMINENT FULL LIBRARY GATEWAY BANNER
          Gives visitors a clear, immediate path into the full catalog, bookmarks, and typography settings.
        -->
        <section class="ova-library-gateway" aria-labelledby="ova-library-gateway-heading">
            <div style="flex: 1; min-width: 260px;">
                <span class="ova-universe-tag">Complete Archive Catalog</span>
                <h2 id="ova-library-gateway-heading" style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.5rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.35rem 0;">
                    Enter the Ocean View Library
                </h2>
                <p style="font-size: 0.94rem; line-height: 1.55; color: var(--rs-text); opacity: 0.9; margin: 0;">
                    Browse all <?= $volumeCount > 0 ? $volumeCount : '14' ?> standalone volumes, explore the Library-Wide Table of Illustrations across all novels, or organize your personal reading shelves.
                </p>
            </div>
            <div class="ova-library-gateway-actions">
                <a href="/library" class="ova-gateway-primary-btn">
                    <i class="ph-fill ph-books"></i> Open the Library
                </a>
                <a href="/story-crossroads" class="ova-gateway-secondary-btn">
                    <i class="ph-fill ph-signpost"></i> Story Crossroads Shelf
                </a>
                <a href="/great-beyond" class="ova-gateway-secondary-btn">
                    <i class="ph-fill ph-compass"></i> The Great Beyond Shelf
                </a>
                <a href="/illustrations" class="ova-gateway-secondary-btn">
                    <i class="ph-fill ph-images"></i> All-Novel Illustrations
                </a>
                <a href="/stats" class="ova-gateway-secondary-btn">
                    <i class="ph-fill ph-chart-bar"></i> Word Count &amp; Scale Stats
                </a>
                <a href="/bookmarks" class="ova-gateway-secondary-btn">
                    <i class="ph-fill ph-bookmark"></i> Bookmarks
                </a>
                <button type="button" data-rs-open-highlights="true" class="ova-gateway-secondary-btn" style="cursor: pointer; font-family: inherit;">
                    <i class="ph-fill ph-highlighter-circle"></i> Notes &amp; Highlights
                </button>
                <button type="button" data-rs-open-journal="true" class="ova-gateway-secondary-btn" style="cursor: pointer; font-family: inherit;">
                    <i class="ph-fill ph-notebook"></i> Reading Journal
                </button>
                <a href="/settings" class="ova-gateway-secondary-btn">
                    <i class="ph-fill ph-text-aa"></i> Reader Settings
                </a>
            </div>
        </section>

        <!--
          COMPANION RAGGIESOFT EXPERIENCES SWITCHER
          Lets readers switch in one tap from the Book Reader home screen to
          The Listening Room (music.raggiesoft.com) or RaggieSoft Backstage (backstage.raggiesoft.com).
        -->
        <section style="margin-bottom: 2.25rem;" aria-labelledby="ova-companion-apps-heading">
            <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.9rem;">
                <h2 id="ova-companion-apps-heading" style="font-size: 1.25rem; font-weight: 800; color: var(--rs-heading); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="ph-fill ph-compass" style="color: var(--rs-primary);"></i> Switch to Companion RaggieSoft Experiences
                </h2>
                <span style="font-size: 0.84rem; color: var(--rs-text-muted);">Music, sing-along lyrics &amp; behind-the-scenes bonus stories</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.15rem;">
                <!-- Companion 1: The Listening Room -->
                <article style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 16px; padding: 1.25rem 1.35rem; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/engine-room-records/images/pwa-icons/icon-192.png?v=20261207"
                             alt="The Listening Room App Icon"
                             width="64"
                             height="64"
                             loading="lazy"
                             style="width: 64px; height: 64px; border-radius: 15px; object-fit: cover; flex-shrink: 0; box-shadow: 0 6px 16px rgba(0, 0, 0, 0.22);">
                        <div>
                            <span style="display: block; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary); margin-bottom: 0.15rem;">
                                Engine Room Records &bull; Music &amp; Lyrics
                            </span>
                            <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.3rem 0;">
                                The Listening Room
                            </h3>
                            <p style="font-size: 0.88rem; line-height: 1.5; color: var(--rs-text); opacity: 0.9; margin: 0;">
                                Stream or save offline Rock Operas, concept albums, radio blocks, and synchronized sing-along lyrics connected to these novels.
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; align-items: center;">
                        <a href="https://music.raggiesoft.com" class="ova-gateway-primary-btn" style="padding: 0.52rem 0.95rem; font-size: 0.86rem;">
                            <i class="ph-fill ph-headphones"></i> Open The Listening Room
                        </a>
                        <a href="https://music.raggiesoft.com/radio" class="ova-gateway-secondary-btn" style="padding: 0.48rem 0.8rem; font-size: 0.82rem;">
                            <i class="ph-fill ph-broadcast"></i> Radio
                        </a>
                        <a href="https://music.raggiesoft.com/playlists" class="ova-gateway-secondary-btn" style="padding: 0.48rem 0.8rem; font-size: 0.82rem;">
                            <i class="ph-fill ph-playlist"></i> Story Playlists
                        </a>
                    </div>
                </article>

                <!-- Companion 2: RaggieSoft Backstage -->
                <article style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 16px; padding: 1.25rem 1.35rem; display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-backstage/images/pwa-icons/icon-192.png?v=20261207"
                             alt="RaggieSoft Backstage App Icon"
                             width="64"
                             height="64"
                             loading="lazy"
                             style="width: 64px; height: 64px; border-radius: 15px; object-fit: cover; flex-shrink: 0; box-shadow: 0 6px 16px rgba(0, 0, 0, 0.22);">
                        <div>
                            <span style="display: block; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary); margin-bottom: 0.15rem;">
                                RaggieSoft Media &bull; Behind the Scenes
                            </span>
                            <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.3rem 0;">
                                RaggieSoft Backstage
                            </h3>
                            <p style="font-size: 0.88rem; line-height: 1.5; color: var(--rs-text); opacity: 0.9; margin: 0;">
                                Explore illustrated bonus scenes, character correspondence dossiers, campus guides, and multi-book Story Arc reading playlists.
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.55rem; align-items: center;">
                        <a href="https://backstage.raggiesoft.com" class="ova-gateway-primary-btn" style="padding: 0.52rem 0.95rem; font-size: 0.86rem;">
                            <i class="ph-fill ph-film-slate"></i> Open Backstage
                        </a>
                        <a href="https://backstage.raggiesoft.com/arcs" class="ova-gateway-secondary-btn" style="padding: 0.48rem 0.8rem; font-size: 0.82rem;">
                            <i class="ph-fill ph-path"></i> Story Arcs
                        </a>
                        <a href="https://backstage.raggiesoft.com/books/rachel" class="ova-gateway-secondary-btn" style="padding: 0.48rem 0.8rem; font-size: 0.82rem;">
                            <i class="ph-fill ph-folder-open"></i> Bonus Dossiers
                        </a>
                    </div>
                </article>
            </div>
        </section>

        <?php if ($homeCombinedWords > 0): ?>
        <!-- 
          LIVE ARCHIVE WORD COUNT & CONTEMPORARY PUBLISHING SCALE TELEMETRY BANNER
          Automatically updated whenever Paige (paige.php) builds the library.
        -->
        <section style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 14px; padding: 1.25rem 1.4rem; margin-bottom: 2.5rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;" aria-label="Live Archive Word Count and Publishing Scale Telemetry">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.35rem; flex: 1;">
                <div>
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">Story Manuscripts</div>
                    <div style="font-size: 1.35rem; font-weight: 800; color: var(--rs-heading); font-variant-numeric: tabular-nums;"><?= number_format($homeStoryWords) ?> <span style="font-size: 0.78rem; font-weight: 600; color: var(--rs-text-muted);">words</span></div>
                </div>
                <div style="width: 1px; height: 32px; background: var(--rs-border);"></div>
                <div>
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">Curated Lore &amp; Liner Notes</div>
                    <div style="font-size: 1.35rem; font-weight: 800; color: var(--rs-heading); font-variant-numeric: tabular-nums;"><?= number_format($homeLoreWords) ?> <span style="font-size: 0.78rem; font-weight: 600; color: var(--rs-text-muted);">words</span></div>
                </div>
                <div style="width: 1px; height: 32px; background: var(--rs-border);"></div>
                <div>
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">Combined Corpus</div>
                    <div style="font-size: 1.35rem; font-weight: 800; color: var(--rs-heading); font-variant-numeric: tabular-nums;"><?= number_format($homeCombinedWords) ?> <span style="font-size: 0.78rem; font-weight: 600; color: var(--rs-text-muted);">words (~<?= number_format($homeTotalPages) ?> pages)</span></div>
                </div>
                <div style="width: 1px; height: 32px; background: var(--rs-border);"></div>
                <div>
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">Contemporary Scale</div>
                    <div style="font-size: 1.05rem; font-weight: 800; color: var(--rs-heading);">&asymp; <?= number_format($homeNovelEquivs, 1) ?>&times; <span style="font-size: 0.82rem; font-weight: 600; color: var(--rs-text-muted);">standard 90k novels</span></div>
                </div>
            </div>
            <div>
                <a href="/stats" class="ova-gateway-secondary-btn" style="white-space: nowrap;">
                    <i class="ph-fill ph-chart-bar" style="color: var(--rs-primary);"></i> Explore Full Word Count Ledger &rarr;
                </a>
            </div>
        </section>
        <?php endif; ?>

        <!-- 
          FLAGSHIP FEATURED SHOWCASE & LITERARY UNIVERSES
          Co-features The Eleventh Child (/aubrie) and The Rachel Narrative (/rachel) with shared top billing,
          alongside the Library-Wide Table of Illustrations (/illustrations) across all illustrated novels.
        -->
        <section id="imprint-universes" aria-labelledby="ova-collections-heading">
            <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.1rem;">
                <h2 id="ova-collections-heading" style="font-size: 1.35rem; font-weight: 800; color: var(--rs-heading); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="ph-fill ph-compass" style="color: var(--rs-primary);"></i> Featured Showcase &amp; Collections
                </h2>
                <a href="/library" style="font-size: 0.9rem; font-weight: 700; color: var(--rs-primary); text-decoration: none;">
                    View All Volumes in the Library &rarr;
                </a>
            </div>

            <div class="ova-universes-grid">
                <!-- 1. Co-Flagship Novel: The Eleventh Child -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/covers/og/aubrie.jpg"
                             alt="The Eleventh Child: The Story of Jordan — Co-Flagship Novel &amp; Reader Tech Demo"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">Co-Flagship Novel &bull; 72 Illustrations</span>
                            <h3 class="ova-universe-title">The Eleventh Child</h3>
                            <p class="ova-universe-desc">
                                The Story of Jordan. Follow eighteen-year-old non-speaking freshman Jordan Shawn Kelly as he escapes a lifetime of erasure and builds an unbreakable found family at CPI. Showcases interactive tablet speech synthesis, live system status logs, and synchronized music cues.
                            </p>
                        </div>
                        <div>
                            <a href="/aubrie" class="ova-universe-link">
                                <i class="ph-fill ph-book-open-text"></i> Read The Eleventh Child
                            </a>
                            <a href="/aubrie/illustrations" class="ova-universe-sublink">
                                <i class="ph-fill ph-images"></i> Book Illustrations (72 Plates)
                            </a>
                        </div>
                    </div>
                </article>

                <!-- 2. Co-Flagship Novel: The Rachel Narrative -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/covers/og/rachel.jpg"
                             alt="The Rachel Narrative — Co-Flagship Novel of Sibling Devotion &amp; Sanctuary"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">Co-Flagship Novel &bull; 128 Illustrations</span>
                            <h3 class="ova-universe-title">The Rachel Narrative</h3>
                            <p class="ova-universe-desc">
                                Thirty years of unshakeable sibling devotion. From a living room sofa in 1995 and the blue minivan sanctuary of Ocean View to the Ironstone halls of Commonwealth Polytechnic Institute, follow Rachel and Michael (&ldquo;Bug and Bear&rdquo;) as they choose each other above all else.
                            </p>
                        </div>
                        <div>
                            <a href="/rachel" class="ova-universe-link">
                                <i class="ph-fill ph-book-open-text"></i> Read The Rachel Narrative
                            </a>
                            <a href="/rachel/illustrations" class="ova-universe-sublink">
                                <i class="ph-fill ph-images"></i> Book Illustrations (128 Plates)
                            </a>
                        </div>
                    </div>
                </article>

                <!-- 3. Featured Story Crossroads Novel: The Uncharted Waystation -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/covers/og/waystation.jpg"
                             alt="The Uncharted Waystation — Interactive Story Crossroads Novel of Sibling Loyalty &amp; Twin-Moon Sanctuary"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">Featured Story Crossroads &bull; 68 Illustrations</span>
                            <h3 class="ova-universe-title">The Uncharted Waystation</h3>
                            <p class="ova-universe-desc">
                                From Tidewater Virginia and tiny Studio 205 to the twin-moon borderlands of Vaeloria, follow twenty-four-year-old Nolan Lennox, his tall nineteen-year-old sister Gwen, and his devoted girlfriend Mallory Walsh across nineteen interactive Story Crossroads&mdash;paired with <a href="https://waystation.raggiesoft.com" data-no-spa="true" style="color: var(--rs-primary); font-weight: 700;">waystation.raggiesoft.com</a>.
                            </p>
                        </div>
                        <div>
                            <a href="/waystation" class="ova-universe-link">
                                <i class="ph-fill ph-compass"></i> Read The Uncharted Waystation
                            </a>
                            <a href="/waystation/illustrations" class="ova-universe-sublink">
                                <i class="ph-fill ph-images"></i> Book Illustrations (68 Plates)
                            </a>
                        </div>
                    </div>
                </article>

                <!-- 4. Library-Wide Table of Illustrations (All Novels) -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/scenes/rachel/b021/feb_2016_saacurc_kincaid_student_center_school_colors_clothespins.jpg"
                             alt="Library-Wide Table of Illustrations — Visual Index Across All Ocean View Archives Novels"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">All-Novel Visual Index &bull; <?= number_format($homeTotalIllustrations) ?> Plates</span>
                            <h3 class="ova-universe-title">Library-Wide Table of Illustrations</h3>
                            <p class="ova-universe-desc">
                                Explore every high-resolution 16:9 chapter plate and inline archival illustration across <strong>all</strong> illustrated Ocean View Archives and Story Crossroads novels&mdash;including <em>The Rachel Narrative</em>, <em>The Eleventh Child</em>, <em>The Uncharted Waystation</em>, and <em>The Stardust Engine</em>&mdash;with book filter pills, instant search, and lightbox inspection.
                            </p>
                        </div>
                        <div>
                            <a href="/illustrations" class="ova-universe-link">
                                <i class="ph-fill ph-images"></i> Browse All <?= number_format($homeTotalIllustrations) ?> Library Illustrations
                            </a>
                        </div>
                    </div>
                </article>

                <!-- 5. The Stardust Engine: The Story of the Iron Five -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/covers/og/stardust-engine.jpg"
                             alt="The Stardust Engine: The Story of the Iron Five — Companion Band Novel"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">Companion Rock-Opera Novel &bull; Ryan's POV</span>
                            <h3 class="ova-universe-title">The Stardust Engine</h3>
                            <p class="ova-universe-desc">
                                The thirty-year story of the Iron Five (Ryan, Cassidy, and Holly O'Connell &amp; twins Evan and Tyler Wright) told from Ryan's perspective&mdash;including the 6-part May 21, 2016 <em>Live at the Crucible</em> homecoming concert synchronized with <a href="https://stardust.raggiesoft.com" data-no-spa="true" style="color: var(--rs-primary); font-weight: 700;">stardust.raggiesoft.com</a>.
                            </p>
                        </div>
                        <div>
                            <a href="/stardust-engine" class="ova-universe-link">
                                <i class="ph-fill ph-rocket-launch"></i> Read The Stardust Engine
                            </a>
                            <a href="/stardust-engine/illustrations" class="ova-universe-sublink">
                                <i class="ph-fill ph-images"></i> Book Illustrations (25 Plates)
                            </a>
                        </div>
                    </div>
                </article>

                <!-- 5. Escape Velocity: Ad Astra (Caelum-IV Chronicles — Stardate 49601) -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/covers/og/ad-astra.jpg"
                             alt="Escape Velocity: Ad Astra — Caelum-IV Planetary Survey &amp; Chronicles (Stardate 49601)"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">Caelum-IV Sanctuary &bull; Stardate 49601.0</span>
                            <h3 class="ova-universe-title">Escape Velocity: Ad Astra</h3>
                            <p class="ova-universe-desc">
                                Stepping out of the open cargo hatch of the <em>U.S.S. Aethelgard</em> during Movement IV of <em>&ldquo;Escape Velocity (Ad Astra),&rdquo;</em> Cassidy, Ryan, Holly, and the Wright twins explore the tidally locked, purple-ocean moon <strong>Caelum-IV</strong> (<a href="https://nebulae.raggiesoft.com" data-no-spa="true" style="color: var(--rs-primary); font-weight: 700;">nebulae.raggiesoft.com</a>).
                            </p>
                        </div>
                        <div>
                            <a href="/ad-astra" class="ova-universe-link">
                                <i class="ph-fill ph-planet"></i> Read Escape Velocity: Ad Astra
                            </a>
                            <a href="/ad-astra/illustrations" class="ova-universe-sublink">
                                <i class="ph-fill ph-images"></i> Book Illustrations (13 Plates)
                            </a>
                        </div>
                    </div>
                </article>

                <!-- 6. Contemporary Fiction Library -->
                <article class="ova-universe-card">
                    <div class="ova-universe-media">
                        <img src="<?= htmlspecialchars($cdnBaseUrl) ?>/raggiesoft-books/images/og/contemporary_v2.jpg"
                             alt="Contemporary Fiction Collection"
                             loading="lazy">
                    </div>
                    <div class="ova-universe-body">
                        <div>
                            <span class="ova-universe-tag">Coastal Virginia &amp; CPI Sanctuary</span>
                            <h3 class="ova-universe-title">Contemporary Fiction Library</h3>
                            <p class="ova-universe-desc">
                                Standalone, grounded narratives set across Virginia. Explore stories of fierce sibling loyalty, authentic disability &amp; neurodivergent representation, and found families building perimeters against an unforgiving world.
                            </p>
                        </div>
                        <a href="/library" class="ova-universe-link">
                            <i class="ph-fill ph-books"></i> Browse the Full Library
                        </a>
                    </div>
                </article>
            </div>
        </section>

        <!-- 
          INSIDE THE STARDUST ENGINE BOOK READER PWA
          Explains the accessibility, offline PWA, and musical companion features of the platform.
        -->
        <section aria-labelledby="ova-reader-features-heading">
            <h2 id="ova-reader-features-heading" style="font-size: 1.35rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.65rem;">
                <img src="/icons/icon-192.png?v=4" alt="RaggieSoft Book Reader App Icon" style="width: 36px; height: 36px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.25);">
                <span>RaggieSoft Book Reader &mdash; Built for Accessible, Distraction-Free Reading</span>
            </h2>
            <div class="ova-features-grid">
                <div class="ova-feature-card">
                    <h3 class="ova-feature-title">
                        <i class="ph-fill ph-text-aa" style="color: var(--rs-primary);"></i> Accessible &amp; Dyslexia-Friendly Typography
                    </h3>
                    <p class="ova-feature-desc">
                        Switch effortlessly between <em>Atkinson Hyperlegible</em>, <em>OpenDyslexic</em>, <em>Lora</em>, and <em>Georgia</em> with customizable font scaling, line spacing, and high-contrast Light, Dark, and Sepia themes.
                    </p>
                </div>
                <div class="ova-feature-card">
                    <h3 class="ova-feature-title">
                        <i class="ph-fill ph-cloud-arrow-down" style="color: var(--rs-primary);"></i> Read Anywhere, Online or Offline
                    </h3>
                    <p class="ova-feature-desc">
                        Install <strong>Book Reader</strong> to your home screen or desktop for a full-screen reading experience. Your active chapter and reading position are saved privately on your device with no account required.
                    </p>
                </div>
                <div class="ova-feature-card">
                    <h3 class="ova-feature-title">
                        <i class="ph-fill ph-headphones" style="color: var(--rs-primary);"></i> Engine Room Companion Scores
                    </h3>
                    <p class="ova-feature-desc">
                        Every universe connects directly to its original rock-opera and synth soundtrack in <a href="https://music.raggiesoft.com" data-no-spa="true" style="color: var(--rs-primary); font-weight: 700;">The Listening Room</a>&mdash;from <em>The Stardust Engine</em> to <em>Firelight</em>.
                    </p>
                </div>
            </div>
        </section>

        <!-- 
          EDITORIAL CARE & TYPESETTING
          Explains how manuscripts are curated and presented across the Ocean View Archives.
        -->
        <section class="ova-pipeline-banner" aria-labelledby="ova-typesetting-heading">
            <div style="flex: 1; min-width: 260px;">
                <h2 id="ova-typesetting-heading" style="font-size: 1.1rem; font-weight: 800; color: var(--rs-heading); margin: 0 0 0.4rem 0; display: flex; align-items: center; gap: 0.45rem;">
                    <i class="ph-fill ph-feather" style="color: var(--rs-primary);"></i> Curated &amp; Typeset by the Ocean View Archives Editorial Team
                </h2>
                <p style="font-size: 0.92rem; line-height: 1.6; color: var(--rs-text); opacity: 0.9; margin: 0;">
                    Every novel and short story in the Ocean View Archives is carefully edited, typeset, and organized into chapters, character guides, and illustrated galleries so you can explore each universe at your own pace.
                </p>
            </div>
            <div>
                <a href="/library" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.6rem 1.1rem; border-radius: 8px; border: 1px solid var(--rs-border); background: var(--rs-bg); color: var(--rs-heading); font-weight: 700; font-size: 0.88rem; text-decoration: none;">
                    <i class="ph-fill ph-books"></i> Explore All Books
                </a>
            </div>
        </section>

        <div style="margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--rs-border); font-size: 0.8rem; color: var(--rs-text-muted); line-height: 1.5; text-align: center;">
            <strong>Work of Fiction Disclaimer:</strong> All novels, characters, bands, universities (including Commonwealth Polytechnic Institute / CPI), corporations (including OmniCorp, Axiom, Apex Records, Prairie Coachworks, and Sainte-Claire), transit agencies (Blue Ridge Transit), and events depicted in the Ocean View Archives are works of fiction. Any resemblance to actual persons, living or dead, businesses, institutions, or events is purely coincidental.
        </div>

    </div>
</div>

<!-- Render persistent mobile/tablet bottom tab navigation bar -->
<?php include __DIR__ . "/../includes/components/bottom-nav.php"; ?>

<!-- 
  CLIENT-SIDE "RESUME READING" & LAUNCH-BEHAVIOR CONTROLLER:
  100-Level JavaScript Walkthrough:
  1. `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` tells PHP's `json_encode()`
     to hex-escape `<`, `>`, `&`, `'`, and `"` so no book string could ever accidentally close
     the surrounding `</script>` tag!
  2. Checks `'rs-launch-behavior'` (configured in `sophia/settings.php`): if set to `'resume'`,
     automatically redirects (`window.location.replace(lastRead)`) on initial launch—while
     setting `sessionStorage.setItem('rs-prevent-auto-redirect', 'true')` so clicking "Home"
     later in the same browser session stays on `/` instead of bouncing right back out!
  3. Extracts the book's `<seriesSlug>` from the first URL segment of `lastRead` (e.g.,
     `"/rachel/..."` -> `"rachel"`), looks up its title and 2:3 cover in `catalog`, and reveals
     `#rs-home-jump-back-outer` inside the Hero Banner!
-->
<script>
(function() {
    // Bridge PHP `$books` catalog array safely into JavaScript
    const catalog = <?php echo json_encode($books, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]'; ?>;
    const lastRead = localStorage.getItem('rs-last-read');
    const launchBehavior = localStorage.getItem('rs-launch-behavior') || 'home';

    // Optional one-time launch redirect when user selected "Resume Last Read Book" in Settings
    if (launchBehavior === 'resume' && lastRead && window.location.pathname === '/' && !sessionStorage.getItem('rs-prevent-auto-redirect')) {
        sessionStorage.setItem('rs-prevent-auto-redirect', 'true');
        window.location.replace(lastRead);
    }

    // Populate and unhide the "Welcome Back • Active Reading Session" card if `rs-last-read` exists
    if (lastRead) {
        // Split URL path on `'/'` and discard empty strings (`"/aubrie/era-1/..."` -> `["aubrie", "era-1", ...]`)
        const parts = lastRead.split('?')[0].split('/').filter(p => p.length > 0);
        if (parts.length >= 1) {
            const seriesSlug = parts[0];
            const seriesData = catalog.find(b => b.slug === seriesSlug);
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
                            jumpBtn.innerHTML = '<i class="ph-fill ph-book-open"></i> Continue &bull; ' + pct + '%';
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
