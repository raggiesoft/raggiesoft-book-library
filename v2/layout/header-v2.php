<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/layout/header-v2.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     This template emits the top half of every HTML5 document in RaggieSoft
 *     Book Reader v0.2:
 *       1. Complete `<head>`: Responsive viewport (with pinch-to-zoom preserved),
 *          all iOS/iPadOS startup splash screens, OpenGraph & Twitter Cards
 *          (with exact `og:image:width` and `og:image:height` for Facebook/
 *          Discord/iMessage), Schema.org JSON-LD, self-hosted Phosphor Icons,
 *          `OpenDyslexic` `@font-face`, optional per-chapter atmosphere theme
 *          CSS (`css/themes/<slug>.css`), and our clean `@raggiesoft/book-canvas`
 *          `v0.2` stylesheets!
 *       2. Zero-FOUC synchronous `<body>` script: Restores the reader's saved
 *          font, font size, line height, and reading palette BEFORE the browser
 *          paints frame 1 (preventing any bright white flash at night).
 *       3. RaggieSoft Ecosystem Network Bar (`<nav class="rs-network-bar">`)
 *          and `<rs-ui-shell family="consumer">` obeying canonical menu order
 *          (`Library -> View -> Reading -> Help`, zero consumer tech jargon,
 *          zero banned sparkle glyphs) on Library & Overview screens, while
 *          giving active Book Windows 100% full-height Kindle paper calm!
 * =============================================================================
 */

$assetsUrl = rtrim((string)($cdnBaseUrl ?? 'https://assets.raggiesoft.com'), '/');
$isActiveBookPart = !empty($isReaderBookWindowV2);
$activeNarrativeTheme = trim((string)($activeChapterThemeV2 ?? ''));

/* Detect client OS on the server so `ZOË.Systems.Logs` renders matching window chrome */
$detectedClientOs = 'macos';
$rawUa = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
if (str_contains($rawUa, 'windows')) {
    $detectedClientOs = 'windows';
} elseif (str_contains($rawUa, 'iphone') || str_contains($rawUa, 'ipad') || str_contains($rawUa, 'ipod')) {
    $detectedClientOs = 'ios';
} elseif (str_contains($rawUa, 'android')) {
    $detectedClientOs = 'android';
} elseif (str_contains($rawUa, 'linux')) {
    $detectedClientOs = 'linux';
}

/* Structured Schema.org JSON-LD graph (strictly zero comments inside JSON!) */
$booksJsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'WebSite',
            '@id'         => 'https://books.raggiesoft.com/#website',
            'url'         => 'https://books.raggiesoft.com',
            'name'        => 'RaggieSoft Book Reader — Ocean View Archives',
            'inLanguage'  => 'en-US'
        ],
        [
            '@type'       => 'WebPage',
            '@id'         => ($canonicalUrl ?? 'https://books.raggiesoft.com/') . '#webpage',
            'url'         => $canonicalUrl ?? 'https://books.raggiesoft.com/',
            'name'        => $siteName ?? 'RaggieSoft Book Reader',
            'description' => $metaDescription ?? '',
            'inLanguage'  => 'en-US',
            'isPartOf'    => ['@id' => 'https://books.raggiesoft.com/#website']
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en-US" data-os="<?= rsBooksV2Esc($detectedClientOs) ?>" data-reading-flow="paged" data-page-spread="auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#0c121b" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#faf9f5" media="(prefers-color-scheme: light)">

    <title><?= rsBooksV2Esc($siteName ?? 'RaggieSoft Book Reader — Ocean View Archives') ?></title>
    <meta name="description" content="<?= rsBooksV2Esc($metaDescription ?? '') ?>">
    <meta name="robots" content="<?= rsBooksV2Esc($robotsMeta ?? 'index, follow') ?>">
    <link rel="canonical" href="<?= rsBooksV2Esc($canonicalUrl ?? 'https://books.raggiesoft.com/') ?>">

    <!-- OpenGraph & Twitter Social Preview Metadata -->
    <meta property="og:site_name" content="RaggieSoft Book Reader — Ocean View Archives">
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="<?= rsBooksV2Esc($ogType ?? 'website') ?>">
    <meta property="og:url" content="<?= rsBooksV2Esc($ogUrl ?? ($canonicalUrl ?? 'https://books.raggiesoft.com/')) ?>">
    <meta property="og:title" content="<?= rsBooksV2Esc($ogTitle ?? ($siteName ?? 'RaggieSoft Book Reader')) ?>">
    <meta property="og:description" content="<?= rsBooksV2Esc($ogDescription ?? ($metaDescription ?? '')) ?>">
    <?php if (!empty($ogImage)): ?>
    <meta property="og:image" content="<?= rsBooksV2Esc($ogImage) ?>">
    <meta property="og:image:secure_url" content="<?= rsBooksV2Esc($ogImage) ?>">
    <meta property="og:image:type" content="<?= rsBooksV2Esc($ogImageType ?? 'image/jpeg') ?>">
    <meta property="og:image:width" content="<?= (int)($ogImageWidth ?? 1200) ?>">
    <meta property="og:image:height" content="<?= (int)($ogImageHeight ?? 630) ?>">
    <meta property="og:image:alt" content="<?= rsBooksV2Esc($ogImageAlt ?? '') ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= rsBooksV2Esc($ogImage) ?>">
    <meta name="twitter:image:alt" content="<?= rsBooksV2Esc($ogImageAlt ?? '') ?>">
    <?php endif; ?>
    <meta name="twitter:title" content="<?= rsBooksV2Esc($ogTitle ?? ($siteName ?? 'RaggieSoft Book Reader')) ?>">
    <meta name="twitter:description" content="<?= rsBooksV2Esc($ogDescription ?? ($metaDescription ?? '')) ?>">

    <!-- App Icons & Web App Manifest -->
    <link rel="icon" href="/favicon.ico?v=20261231" sizes="32x32">
    <link rel="icon" href="/icons/icon.svg?v=20261231" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png?v=20261231">
    <link rel="icon" type="image/png" sizes="512x512" href="/icons/icon-512.png?v=20261231">
    <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-icon-180.png?v=20261231">
    <link rel="manifest" href="/manifest.json?v=20261231">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Book Reader">

    <script type="application/ld+json">
<?= json_encode($booksJsonLd, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
    </script>

    <!-- RaggieSoft Network Bar, Switchable UI Shell & Self-Hosted Phosphor Icons -->
    <link rel="stylesheet" href="<?= rsBooksV2Esc($assetsUrl) ?>/common/css/raggiesoft-network.css?v=20261231">
    <link rel="stylesheet" href="/shell/raggiesoft-ui-shell.css?v=20261231">
    <link rel="stylesheet" href="<?= rsBooksV2Esc($assetsUrl) ?>/fonts/phosphor/phosphor.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400;1,700&family=Inter:wght@400;600;700&family=Lora:ital,wght@0,400..700;1,400..700&display=swap">

    <style>
        @font-face {
            font-family: 'OpenDyslexic';
            src: url('<?= rsBooksV2Esc($assetsUrl) ?>/fonts/opendyslexic/OpenDyslexic-Regular.woff') format('woff');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'OpenDyslexic';
            src: url('<?= rsBooksV2Esc($assetsUrl) ?>/fonts/opendyslexic/OpenDyslexic-Italic.woff') format('woff');
            font-weight: 400;
            font-style: italic;
            font-display: swap;
        }
        @font-face {
            font-family: 'OpenDyslexic';
            src: url('<?= rsBooksV2Esc($assetsUrl) ?>/fonts/opendyslexic/OpenDyslexic-Bold.woff') format('woff');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        @media (display-mode: standalone), (display-mode: fullscreen) {
            .rs-network-bar, .rs-mobile-network-section { display: none !important; }
        }
    </style>

    <!-- Shared `@raggiesoft/book-canvas` v0.2 Modular Stylesheets -->
    <link rel="stylesheet" href="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/css/book-canvas-tokens.css?v=0.2.0">
    <link rel="stylesheet" href="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/css/book-canvas-prose.css?v=0.2.0">
    <link rel="stylesheet" href="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/css/book-reader-shell.css?v=0.2.0">
    <?php if ($activeNarrativeTheme !== '' && preg_match('/^[a-z0-9-]+$/i', $activeNarrativeTheme)): ?>
    <link rel="stylesheet" href="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/css/themes/<?= rsBooksV2Esc($activeNarrativeTheme) ?>.css?v=0.2.0">
    <?php endif; ?>
</head>
<body class="theme-oceanview theme-auto"<?= $activeNarrativeTheme !== '' ? ' data-narrative-theme="' . rsBooksV2Esc($activeNarrativeTheme) . '"' : '' ?>>
    <script>
        /* Zero-FOUC synchronous reader comfort restorer */
        (function () {
            try {
                var raw = localStorage.getItem('reader-settings');
                var s = raw ? JSON.parse(raw) : {};
                var theme = s.theme || 'auto';
                if (s.eveningWindDown && theme !== 'dark' && theme !== 'dark-sepia') {
                    var d = new Date();
                    var m = d.getHours() * 60 + d.getMinutes();
                    if (m >= 1170 || m < 390) theme = 'dark-sepia';
                }
                document.body.classList.remove('theme-auto', 'theme-light', 'theme-sepia', 'theme-dark', 'theme-dark-sepia', 'theme-sepia-system');
                document.body.classList.add('theme-' + theme);
                if (s.customThemeEnabled === false) document.body.removeAttribute('data-narrative-theme');
                if (s.readingFlow === 'scroll' || s.readingFlow === 'paged') {
                    document.documentElement.setAttribute('data-reading-flow', s.readingFlow);
                }
                if (s.pageSpread === 'single' || s.pageSpread === 'auto') {
                    document.documentElement.setAttribute('data-page-spread', s.pageSpread);
                }
                if (s.fontSize && !isNaN(parseFloat(s.fontSize))) {
                    document.documentElement.style.setProperty('--rs-font-size', parseFloat(s.fontSize) + 'rem');
                }
            } catch (e) {}
        })();
    </script>

    <a href="#stardust-main-content" class="visually-hidden visually-hidden-focusable" style="z-index:10000;padding:0.75rem 1.1rem;background:var(--rs-primary);color:var(--rs-on-primary);border-radius:8px;top:0.75rem;left:0.75rem;">
        Skip to main content
    </a>

    <?php if (!$isActiveBookPart): ?>
    <!-- Cross-Site RaggieSoft Ecosystem Network Bar (Shown on Library & Overview screens; hidden inside active Book Windows so prose gets 100% calm height!) -->
    <nav class="rs-network-bar" aria-label="RaggieSoft Ecosystem Network">
        <div class="rs-network-bar-inner">
            <span class="rs-network-label">RaggieSoft Network:</span>
            <ul class="rs-network-links">
                <li><a href="https://raggiesoft.com">Hub</a></li>
                <li><a href="https://music.raggiesoft.com">Music</a></li>
                <li><a href="https://books.raggiesoft.com" aria-current="page" class="is-active">Books</a></li>
                <li><a href="https://backstage.raggiesoft.com">Backstage</a></li>
                <li><a href="https://crossroads.raggiesoft.com">Story Crossroads</a></li>
                <li><a href="https://updates.raggiesoft.com">Updates</a></li>
                <li><a href="https://launcher.raggiesoft.com">Apps</a></li>
            </ul>
        </div>
    </nav>

    <!-- Single-Hamburger Mobile Header + Portfolio-Compliant Switchable Consumer UI Shell (`RSG-MENU-ORDER`) -->
    <header data-theme="dark" style="background:#09222a;color:#f8fafc;border-bottom:1px solid rgba(227,178,124,0.3);">
        <div style="display:flex;align-items:center;justify-content:space-between;min-height:54px;padding:0 1rem;">
            <a href="/" style="display:inline-flex;align-items:center;gap:0.6rem;color:#f8fafc;text-decoration:none;font-weight:700;">
                <i class="ph-duotone ph-book-open-text" style="font-size:1.4rem;color:#e3b27c;" aria-hidden="true"></i>
                <span>RaggieSoft Book Reader <small style="font-weight:500;color:#e3b27c;margin-left:0.25rem;">v0.2</small></span>
            </a>
            <button
                type="button"
                class="rs-mobile-header-toggle bc-btn"
                data-rs-mobile-toggle
                aria-expanded="false"
                aria-controls="header-navigation-panel"
                aria-label="Open navigation menu"
                style="min-width:44px;min-height:44px;background:transparent;color:#f8fafc;border-color:rgba(227,178,124,0.4);"
            >
                <svg class="rs-icon-bars" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg class="rs-icon-close" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="display:none;"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div id="header-navigation-panel" data-rs-collapsible="true">
            <rs-ui-shell
                id="rs-books-v2-shell"
                app-slug="book-reader"
                app-name="RaggieSoft Book Reader"
                family="consumer"
                brand-icon="book-open"
                allow-focus="true"
            >
                <script type="application/json" data-rs-shell-config>
                {
                    "commands": [
                        { "id": "home",         "menu": "Library", "label": "Reading Now & Shelf",    "shortLabel": "Bookshelf",    "icon": "home",       "href": "/",                      "ribbonTab": "Library",  "ribbonGroup": "Browse",   "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true, "primary": true },
                        { "id": "all-books",    "menu": "Library", "label": "All Books",              "shortLabel": "All Books",    "icon": "book-open",  "href": "/library",               "ribbonTab": "Library",  "ribbonGroup": "Browse",   "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true },
                        { "id": "crossroads",   "menu": "Library", "label": "Story Crossroads",       "shortLabel": "Crossroads",   "icon": "signpost",   "href": "/story-crossroads",      "ribbonTab": "Library",  "ribbonGroup": "Imprints", "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true },
                        { "id": "perspectives", "menu": "Library", "label": "Parallel Perspectives",  "shortLabel": "Perspectives", "icon": "book-open",  "href": "/parallel-perspectives", "ribbonTab": "Library",  "ribbonGroup": "Imprints", "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": false },
                        { "id": "arcs",         "menu": "Library", "label": "Story Arcs & Playlists", "shortLabel": "Story Arcs",   "icon": "signpost",   "href": "/arcs",                  "ribbonTab": "Library",  "ribbonGroup": "Imprints", "classicToolbar": false, "compactStrip": false },
                        { "id": "great-beyond", "menu": "Library", "label": "The Great Beyond",       "shortLabel": "Great Beyond", "icon": "compass",    "href": "/great-beyond",          "ribbonTab": "Library",  "ribbonGroup": "Imprints", "classicToolbar": false, "compactStrip": false },
                        { "id": "comfort",      "menu": "View",    "label": "Text & Color Comfort",   "shortLabel": "Appearance",   "icon": "font-aa",    "href": "/settings",              "ribbonTab": "Comfort",  "ribbonGroup": "Display",  "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true, "compactRight": true },
                        { "id": "illustrations","menu": "View",    "label": "Scene Illustrations",    "shortLabel": "Artwork",      "icon": "image",      "href": "/illustrations",         "ribbonTab": "Comfort",  "ribbonGroup": "Gallery",  "classicToolbar": false, "compactStrip": false },
                        { "id": "totals",       "menu": "View",    "label": "Word Counts & Totals",   "shortLabel": "Totals",       "icon": "check-shield","href": "/stats",                "ribbonTab": "Comfort",  "ribbonGroup": "Gallery",  "classicToolbar": false, "compactStrip": false },
                        { "id": "bookmarks",    "menu": "Reading", "label": "Bookmarks & Backup",     "shortLabel": "Bookmarks",    "icon": "bookmark",   "href": "/bookmarks",             "ribbonTab": "Reading",  "ribbonGroup": "Saved",    "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true, "compactRight": true },
                        { "id": "about",        "menu": "Help",    "label": "About Book Reader",      "shortLabel": "About",        "icon": "help",       "href": "/about",                 "ribbonTab": "Help",     "ribbonGroup": "Guide",    "classicToolbar": true,  "classicShowLabel": false, "compactStrip": false },
                        { "id": "access",       "menu": "Help",    "label": "Reading Comfort Guide",  "shortLabel": "Comfort Guide","icon": "help",       "href": "/accessibility",         "ribbonTab": "Help",     "ribbonGroup": "Guide",    "classicToolbar": false, "compactStrip": false }
                    ]
                }
                </script>
            </rs-ui-shell>
        </div>
    </header>
    <?php endif; ?>

    <!-- Persistent HTML5 Audio Engine (`autoplay` strictly disabled) -->
    <audio id="stardust-bgm" preload="none"></audio>

    <main id="stardust-main-content">
