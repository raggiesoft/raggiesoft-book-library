<?php
/**
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR NEW DEVELOPERS (100-LEVEL JAVASCRIPT / WEB INTRO)
 * =============================================================================
 * File: includes/components/headers/app-header.php
 * App:  RaggieSoft Book Reader (`https://books.raggiesoft.com`)
 *
 * WHAT IS THIS FILE?
 *   This component renders the persistent **Co-Branded Top Application Header Bar**
 *   (`<header id="stardust-header" class="rs-book-app-header">`) displayed at the
 *   top of all platform discovery screens (`/`, `/library`, `/arcs`, `/illustrations`,
 *   `/stats`, `/bookmarks`, `/settings`, `/about`, `/accessibility`).
 *   (Note: When reading an actual novel chapter inside `sophia/oliver.php`,
 *   `eleanor/isabel.php` omits this top bar so 100% of vertical screen height
 *   is dedicated to the book prose and `sophia/sidebar.php`!)
 *
 * WHAT FEEDS INTO IT?
 *   - `$requestUri`: Active path from `eleanor/isabel.php` (used to highlight
 *     the current nav link with `.is-active` and `aria-current="page"`).
 *   - `$cdnBaseUrl`: CDN base URL (`https://assets.raggiesoft.com`) for loading
 *     the Ocean View Archives keyhole-compass SVG imprint crest.
 *
 * KEY CSS & ACCESSIBILITY CONCEPTS DEMONSTRATED HERE:
 *   1. **CSS Specificity (`#stardust-header.rs-book-app-header`)**:
 *      Combining an ID selector (`#stardust-header`) with a class selector
 *      (`.rs-book-app-header`) guarantees our header styles win over generic
 *      `#stardust-header` rules in external stylesheets.
 *   2. **Atomic Scoped CSS Custom Properties (`--rs-hdr-*`)**:
 *      Instead of scattering color overrides across 10 child selectors, we define
 *      11 `--rs-hdr-*` variables on the `<header>` root and switch all 11 together
 *      for `theme-light`, `theme-sepia`, `theme-dark`, `theme-dark-sepia`, `theme-auto`,
 *      and `theme-sepia-system`—guaranteeing >= 7:1 WCAG AAA text contrast in every mode!
 *   3. **Responsive Desktop/Mobile Navigation Swap (`768px` Breakpoint)**:
 *      - Below `768px` (phones): hides `.rs-book-header-nav` links in the top bar
 *        so `bottom-nav.php` handles thumb-friendly bottom navigation.
 *      - At `768px` and above (tablets/desktops): shows `.rs-book-header-nav` and
 *        hides `.ios-tab-bar`.
 * =============================================================================
 */

global $requestUri, $cdnBaseUrl;
// Normalize the active path so `/`, `/index.php`, and `/isabel.php` all highlight the "Home" link
$headerActivePath = rtrim((string)($requestUri ?? strtok($_SERVER['REQUEST_URI'] ?? '/', '?')), '/');
if ($headerActivePath === '' || $headerActivePath === '/index.php' || $headerActivePath === '/isabel.php') {
    $headerActivePath = '/';
}
$headerAssetsUrl = !empty($cdnBaseUrl) ? rtrim($cdnBaseUrl, '/') : 'https://assets.raggiesoft.com';
?>
<style>
    /* =========================================================================
       PERSISTENT CO-BRANDED APPLICATION HEADER BAR (#stardust-header.rs-book-app-header)
       =========================================================================
       Default palette below is Ocean View Midnight (Dark Mode), overridden cleanly
       below for Dark-Sepia, Crisp Light, and Warm Sepia reading modes.
       `backdrop-filter: saturate(180%) blur(14px)` creates a frosted-glass bar as
       content scrolls underneath `position: sticky; top: 0;`.
       ========================================================================= */
    #stardust-header.rs-book-app-header {
        --rs-hdr-bg: rgba(9, 34, 42, 0.96);
        --rs-hdr-border: rgba(227, 178, 124, 0.35);
        --rs-hdr-title: #f8fafc;
        --rs-hdr-subtitle: #E3B27C;
        --rs-hdr-crest-bg: transparent;
        --rs-hdr-link: #f1f5f9;
        --rs-hdr-hover-bg: rgba(227, 178, 124, 0.2);
        --rs-hdr-hover-fg: #ffffff;
        --rs-hdr-active-bg: #E3B27C;
        --rs-hdr-active-fg: #09222a;
        --rs-hdr-focus-ring: #E3B27C;

        position: sticky;
        top: 0;
        z-index: 40;
        display: block !important;
        width: 100%;
        height: auto !important;
        min-height: 60px;
        background: var(--rs-hdr-bg) !important;
        border-bottom: 1px solid var(--rs-hdr-border) !important;
        /* `env(safe-area-inset-top)` adds extra top clearance on notched / Dynamic Island devices */
        padding: max(0.55rem, calc(env(safe-area-inset-top, 0px) + 0.4rem)) 1rem 0.55rem !important;
        backdrop-filter: saturate(180%) blur(14px);
        -webkit-backdrop-filter: saturate(180%) blur(14px);
        flex-shrink: 0;
    }

    /* Extra top clearance when running as a full-screen installed iOS Home Screen PWA (`black-translucent` status bar) */
    html[data-os="ios"].is-pwa-standalone #stardust-header.rs-book-app-header {
        padding-top: max(3.25rem, calc(env(safe-area-inset-top, 0px) + 0.5rem)) !important;
    }
    html[data-os="ios"].is-pwa-standalone #rs-books-desktop-shell-wrap .rs-shell-menubar-row,
    html[data-os="ios"].is-pwa-standalone #rs-books-desktop-shell-wrap .rs-shell-ribbon-tabbar,
    html[data-os="ios"].is-pwa-standalone #rs-books-desktop-shell-wrap .rs-shell-focus-strip {
        padding-top: max(1.65rem, calc(env(safe-area-inset-top, 0px) + 0.25rem)) !important;
    }
    #stardust-header.rs-book-app-header .rs-mobile-header-toggle {
        color: var(--rs-hdr-title) !important;
        border-color: var(--rs-hdr-border) !important;
    }

    /* Theme Variant 1: Dark Sepia (`theme-dark-sepia` and `theme-sepia-system` under OS Dark Mode) */
    body.theme-dark-sepia #stardust-header.rs-book-app-header {
        --rs-hdr-bg: rgba(31, 27, 22, 0.96);
        --rs-hdr-border: #4a4135;
        --rs-hdr-title: #f4ecd8;
        --rs-hdr-subtitle: #E3B27C;
        --rs-hdr-crest-bg: transparent;
        --rs-hdr-link: #e0d5c1;
        --rs-hdr-hover-bg: rgba(227, 178, 124, 0.2);
        --rs-hdr-hover-fg: #ffffff;
        --rs-hdr-active-bg: #E3B27C;
        --rs-hdr-active-fg: #1f1b16;
        --rs-hdr-focus-ring: #E3B27C;
    }
    @media (prefers-color-scheme: dark) {
        body.theme-sepia-system #stardust-header.rs-book-app-header {
            --rs-hdr-bg: rgba(31, 27, 22, 0.96);
            --rs-hdr-border: #4a4135;
            --rs-hdr-title: #f4ecd8;
            --rs-hdr-subtitle: #E3B27C;
            --rs-hdr-crest-bg: transparent;
            --rs-hdr-link: #e0d5c1;
            --rs-hdr-hover-bg: rgba(227, 178, 124, 0.2);
            --rs-hdr-hover-fg: #ffffff;
            --rs-hdr-active-bg: #E3B27C;
            --rs-hdr-active-fg: #1f1b16;
            --rs-hdr-focus-ring: #E3B27C;
        }
    }

    /* Theme Variant 2: Crisp Light (`theme-light` and `theme-auto` under OS Light Mode) */
    body.theme-light #stardust-header.rs-book-app-header {
        --rs-hdr-bg: rgba(255, 255, 255, 0.96);
        --rs-hdr-border: #cbd5e1;
        --rs-hdr-title: #0f172a;
        --rs-hdr-subtitle: #0F4C5C;
        --rs-hdr-crest-bg: #092c36;
        --rs-hdr-link: #1e293b;
        --rs-hdr-hover-bg: #e2e8f0;
        --rs-hdr-hover-fg: #0f172a;
        --rs-hdr-active-bg: #0F4C5C;
        --rs-hdr-active-fg: #ffffff;
        --rs-hdr-focus-ring: #0F4C5C;
    }
    @media (prefers-color-scheme: light) {
        body.theme-auto #stardust-header.rs-book-app-header,
        body:not(.theme-dark):not(.theme-dark-sepia):not(.theme-sepia):not(.theme-sepia-system):not(.theme-night) #stardust-header.rs-book-app-header {
            --rs-hdr-bg: rgba(255, 255, 255, 0.96);
            --rs-hdr-border: #cbd5e1;
            --rs-hdr-title: #0f172a;
            --rs-hdr-subtitle: #0F4C5C;
            --rs-hdr-crest-bg: #092c36;
            --rs-hdr-link: #1e293b;
            --rs-hdr-hover-bg: #e2e8f0;
            --rs-hdr-hover-fg: #0f172a;
            --rs-hdr-active-bg: #0F4C5C;
            --rs-hdr-active-fg: #ffffff;
            --rs-hdr-focus-ring: #0F4C5C;
        }
    }

    /* Theme Variant 3: Classic Warm Sepia & Adaptive Sepia under OS Light Mode */
    body.theme-sepia #stardust-header.rs-book-app-header {
        --rs-hdr-bg: rgba(244, 236, 216, 0.96);
        --rs-hdr-border: #c8b798;
        --rs-hdr-title: #2c2013;
        --rs-hdr-subtitle: #0F4C5C;
        --rs-hdr-crest-bg: #092c36;
        --rs-hdr-link: #3e2f1d;
        --rs-hdr-hover-bg: #e4d5b7;
        --rs-hdr-hover-fg: #1f160d;
        --rs-hdr-active-bg: #0F4C5C;
        --rs-hdr-active-fg: #ffffff;
        --rs-hdr-focus-ring: #0F4C5C;
    }
    @media (prefers-color-scheme: light) {
        body.theme-sepia-system #stardust-header.rs-book-app-header {
            --rs-hdr-bg: rgba(244, 236, 216, 0.96);
            --rs-hdr-border: #c8b798;
            --rs-hdr-title: #2c2013;
            --rs-hdr-subtitle: #0F4C5C;
            --rs-hdr-crest-bg: #092c36;
            --rs-hdr-link: #3e2f1d;
            --rs-hdr-hover-bg: #e4d5b7;
            --rs-hdr-hover-fg: #1f160d;
            --rs-hdr-active-bg: #0F4C5C;
            --rs-hdr-active-fg: #ffffff;
            --rs-hdr-focus-ring: #0F4C5C;
        }
    }

    /* Inner Flexbox container centering brand lockup (left) and nav links (right) up to 1200px */
    .rs-book-app-header-inner {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .rs-book-brand-link {
        display: inline-flex;
        align-items: center;
        gap: 0.7rem;
        text-decoration: none !important;
        padding: 0.2rem 0.35rem;
        border-radius: 10px;
        min-width: 0;
        transition: transform 0.15s ease;
    }
    .rs-book-brand-link:hover {
        text-decoration: none !important;
    }
    /* `:focus-visible` shows a crisp 2px outline ONLY when navigating via keyboard (`Tab`), not mouse clicks */
    .rs-book-brand-link:focus-visible,
    .rs-book-header-link:focus-visible {
        outline: 2px solid var(--rs-hdr-focus-ring);
        outline-offset: 2px;
    }
    .rs-book-brand-icon-wrap {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        overflow: hidden;
        flex-shrink: 0;
        border: 1.5px solid rgba(227, 178, 124, 0.65);
        background: #0b142a;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
        transition: transform 0.15s ease, border-color 0.15s ease;
    }
    .rs-book-brand-link:hover .rs-book-brand-icon-wrap {
        transform: scale(1.05);
        border-color: #f6d5a8;
    }
    .rs-book-brand-icon-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .rs-book-brand-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    #stardust-header.rs-book-app-header .rs-book-brand-title {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        font-size: 0.98rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        color: var(--rs-hdr-title) !important;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #stardust-header.rs-book-app-header .rs-book-brand-subtitle {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--rs-hdr-subtitle) !important;
        margin-top: 0.1rem;
        white-space: nowrap;
    }
    #stardust-header.rs-book-app-header .rs-book-brand-subtitle img {
        width: 16px;
        height: 16px;
        object-fit: contain;
        flex-shrink: 0;
        background: var(--rs-hdr-crest-bg);
        border-radius: 50%;
        padding: 1px;
    }
    .rs-book-header-nav {
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    #stardust-header.rs-book-app-header .rs-book-header-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.42rem 0.78rem;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--rs-hdr-link) !important;
        text-decoration: none !important;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    #stardust-header.rs-book-app-header .rs-book-header-link:hover {
        background: var(--rs-hdr-hover-bg) !important;
        color: var(--rs-hdr-hover-fg) !important;
        text-decoration: none !important;
    }
    #stardust-header.rs-book-app-header .rs-book-header-link.is-active {
        background: var(--rs-hdr-active-bg) !important;
        color: var(--rs-hdr-active-fg) !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
    }

    /* Windows High Contrast / Forced Colors Mode (`Canvas`, `CanvasText`, `Highlight`, `HighlightText` are OS system color keywords) */
    @media (forced-colors: active) {
        #stardust-header.rs-book-app-header {
            background: Canvas !important;
            border-bottom: 1px solid CanvasText !important;
        }
        #stardust-header.rs-book-app-header .rs-book-header-link.is-active {
            background: Highlight !important;
            color: HighlightText !important;
            outline: 2px solid CanvasText;
        }
    }

    /* Responsive Breakpoint Handoff (`767px` vs `768px`):
       Phones use `bottom-nav.php` + compact `#header-navigation-panel` drawer; Tablets & Desktops use `.rs-book-header-nav`! */
    @media (max-width: 767.98px) {
        #stardust-header.rs-book-app-header {
            min-height: 52px;
            padding: max(0.38rem, calc(env(safe-area-inset-top, 0px) + 0.28rem)) 0.85rem 0.38rem !important;
        }
        .rs-book-app-header-inner {
            flex-wrap: wrap;
            gap: 0.45rem;
        }
        .rs-book-brand-icon-wrap {
            width: 34px;
            height: 34px;
            border-radius: 9px;
        }
        #stardust-header.rs-book-app-header .rs-book-brand-title {
            font-size: 0.92rem;
        }
        #stardust-header.rs-book-app-header .rs-book-brand-subtitle {
            display: none;
        }
        .rs-book-header-nav {
            display: none;
        }
        /* Offline-safe drawer collapse/expand rules matching `raggiesoft-network.css` */
        #stardust-header.rs-book-app-header .rs-mobile-header-toggle .rs-icon-close {
            display: none;
        }
        #stardust-header.rs-book-app-header .rs-mobile-header-toggle[aria-expanded="true"] .rs-icon-bars {
            display: none;
        }
        #stardust-header.rs-book-app-header .rs-mobile-header-toggle[aria-expanded="true"] .rs-icon-close {
            display: block;
        }
        #header-navigation-panel[data-rs-collapsible="true"]:not(.is-open) {
            display: none !important;
        }
        #header-navigation-panel[data-rs-collapsible="true"].is-open {
            display: flex !important;
            flex-direction: column;
            width: 100%;
            flex: 0 0 100%;
            margin-top: 0.45rem;
            padding-top: 0.65rem;
            border-top: 1px solid var(--rs-hdr-border);
        }
        .rs-book-mobile-quicklinks {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.4rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .rs-book-mobile-quicklinks a {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            min-height: 38px;
            padding: 0.4rem 0.6rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--rs-hdr-link) !important;
            background: var(--rs-hdr-hover-bg);
            text-decoration: none !important;
        }
    }
    @media (min-width: 768px) {
        #stardust-header.rs-book-app-header {
            display: none !important;
        }
        .rs-book-mobile-drawer {
            display: none !important;
        }
        .ios-tab-bar {
            display: none !important;
        }
    }
    @media (max-width: 767.98px) {
        #rs-books-desktop-shell-wrap {
            display: none !important;
        }
    }
    html[data-rs-shell-focus="true"] #stardust-sidebar {
        display: none !important;
    }
</style>

<!-- Desktop & Tablet Switchable UI Shell (`>= 768px`: Classic Toolbar, Compact Bar, Category Tabs, & Reading Focus) -->
<div id="rs-books-desktop-shell-wrap">
    <rs-ui-shell
        id="rs-books-ui-shell"
        app-slug="book-reader"
        app-name="RaggieSoft Book Reader"
        family="consumer"
        brand-href="/"
        brand-logo="/icons/icon-192.png?v=4"
        brand-icon="book-open"
        allow-focus="true"
    >
        <script type="application/json" data-rs-shell-config>
        {
          "commands": [
            { "id": "nav-home",          "menu": "Library",   "label": "Home",                    "shortLabel": "Home",          "icon": "home",             "href": "/",                 "ribbonTab": "Home",                 "ribbonGroup": "Browse",     "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "checked": <?= $headerActivePath === '/' ? 'true' : 'false' ?> },
            { "id": "nav-library",       "menu": "Library",   "label": "All Books",               "shortLabel": "Library",       "icon": "book-open",        "href": "/library",          "ribbonTab": "Home",                 "ribbonGroup": "Browse",     "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "primary": <?= ($headerActivePath === '/library' || $headerActivePath === '/catalog') ? 'true' : 'false' ?>, "checked": <?= ($headerActivePath === '/library' || $headerActivePath === '/catalog') ? 'true' : 'false' ?> },
            { "id": "nav-crossroads",    "menu": "Library",   "label": "Story Crossroads Shelf",  "shortLabel": "Crossroads",    "icon": "signpost",         "href": "/story-crossroads", "ribbonTab": "Home",                 "ribbonGroup": "Browse",     "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "checked": <?= $headerActivePath === '/story-crossroads' ? 'true' : 'false' ?> },
            { "id": "nav-perspectives",  "menu": "Library",   "label": "Parallel Perspectives Shelf", "shortLabel": "Perspectives", "icon": "book-open",     "href": "/parallel-perspectives", "ribbonTab": "Home",            "ribbonGroup": "Browse",     "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "checked": <?= $headerActivePath === '/parallel-perspectives' ? 'true' : 'false' ?> },
            { "id": "nav-great-beyond",  "menu": "Library",   "label": "The Great Beyond Shelf",  "shortLabel": "Great Beyond",  "icon": "wizard-compass",   "href": "/great-beyond",     "ribbonTab": "Home",                 "ribbonGroup": "Browse",     "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": false, "checked": <?= $headerActivePath === '/great-beyond' ? 'true' : 'false' ?> },
            { "id": "nav-arcs",          "menu": "Library",   "label": "Story Arcs",              "shortLabel": "Story Arcs",    "icon": "signpost",         "href": "/arcs",          "ribbonTab": "Story Routes",         "ribbonGroup": "Playlists",  "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "dividerBefore": true, "checked": <?= ($headerActivePath === '/arcs' || $headerActivePath === '/story-arcs') ? 'true' : 'false' ?> },
            { "id": "nav-illustrations", "menu": "Library",   "label": "Table of Illustrations",  "shortLabel": "Illustrations", "icon": "dialog-window",    "href": "/illustrations", "ribbonTab": "Reading & Appearance", "ribbonGroup": "Artwork",    "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": false, "checked": <?= ($headerActivePath === '/illustrations' || $headerActivePath === '/table-of-illustrations') ? 'true' : 'false' ?> },
            { "id": "nav-stats",         "menu": "Library",   "label": "Library Totals",          "shortLabel": "Totals",        "icon": "check-shield",     "href": "/stats",         "ribbonTab": "Home",                 "ribbonGroup": "Insights",   "classicToolbar": true,  "classicShowLabel": false, "compactStrip": false, "checked": <?= ($headerActivePath === '/stats' || $headerActivePath === '/word-counts' || $headerActivePath === '/library-stats') ? 'true' : 'false' ?> },
            { "id": "nav-settings",      "menu": "View",      "label": "Text Size & Color Theme", "shortLabel": "Appearance",    "icon": "font-aa",          "href": "/settings",      "ribbonTab": "Reading & Appearance", "ribbonGroup": "Comfort",    "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "compactRight": true, "checked": <?= $headerActivePath === '/settings' ? 'true' : 'false' ?> },
            { "id": "nav-bookmarks",     "menu": "Reading",   "label": "Bookmarks & Notes",       "shortLabel": "Bookmarks",     "icon": "bookmark",         "href": "/bookmarks",     "ribbonTab": "Reading & Appearance", "ribbonGroup": "Saved",      "classicToolbar": true,  "classicShowLabel": true,  "compactStrip": true,  "compactRight": true, "dividerBefore": true, "checked": <?= $headerActivePath === '/bookmarks' ? 'true' : 'false' ?> },
            { "id": "nav-music",         "menu": "Companion", "label": "Open RaggieSoft Engine Room", "shortLabel": "Music",         "icon": "audio-waveform",   "href": "https://music.raggiesoft.com",     "external": true, "ribbonTab": "Story Routes", "ribbonGroup": "Companion Apps", "classicToolbar": false, "compactStrip": false },
            { "id": "nav-backstage",     "menu": "Companion", "label": "Open RaggieSoft Backstage","shortLabel": "Backstage",    "icon": "wizard-compass",   "href": "https://backstage.raggiesoft.com", "external": true, "ribbonTab": "Story Routes", "ribbonGroup": "Companion Apps", "classicToolbar": false, "compactStrip": false },
            { "id": "nav-a11y",          "menu": "Help",      "label": "Reading Comfort Guide",   "shortLabel": "Comfort Guide", "icon": "a11y-vpat",        "href": "/accessibility", "ribbonTab": "Help",                 "ribbonGroup": "About",      "classicToolbar": false, "compactStrip": false },
            { "id": "nav-about",         "menu": "Help",      "label": "About Ocean View Archives","shortLabel": "About",        "icon": "help",             "href": "/about",         "ribbonTab": "Help",                 "ribbonGroup": "About",      "classicToolbar": true,  "classicShowLabel": false, "compactStrip": false, "separatorBefore": true }
          ]
        }
        </script>
    </rs-ui-shell>
</div>

<!-- Semantic `<header>` landmark with Co-Branded App + Imprint Lockup and Global `<nav>` -->
<header id="stardust-header" class="rs-book-app-header" aria-label="RaggieSoft Book Reader Application Header">
    <div class="rs-book-app-header-inner">
        <!-- Left Side: App Icon + "RaggieSoft Book Reader / by Ocean View Archives" -->
        <a href="/" class="rs-book-brand-link" title="RaggieSoft Book Reader — Ocean View Archives Home">
            <div class="rs-book-brand-icon-wrap">
                <img src="/icons/icon-192.png?v=4" alt="RaggieSoft Book Reader App Icon">
            </div>
            <div class="rs-book-brand-text">
                <span class="rs-book-brand-title">RaggieSoft Book Reader</span>
                <span class="rs-book-brand-subtitle">
                    <!-- Decorative crest next to text: `alt=""` + `aria-hidden="true"` prevents redundant screen-reader speech -->
                    <img src="<?= htmlspecialchars($headerAssetsUrl) ?>/raggiesoft-books/images/logos/oceanview-archives.svg" alt="" aria-hidden="true">
                    <span>by Ocean View Archives</span>
                </span>
            </div>
        </a>

        <!-- Right Side: Desktop & Tablet SPA Navigation Bar -->
        <nav class="rs-book-header-nav" aria-label="Book Reader Global Navigation">
            <a href="/" class="rs-book-header-link <?= $headerActivePath === '/' ? 'is-active' : '' ?>" <?= $headerActivePath === '/' ? 'aria-current="page"' : '' ?>>
                <i class="ph-fill ph-house"></i>
                <span>Home</span>
            </a>
            <a href="/library" class="rs-book-header-link <?= ($headerActivePath === '/library' || $headerActivePath === '/catalog' || $headerActivePath === '/story-crossroads' || $headerActivePath === '/parallel-perspectives' || $headerActivePath === '/great-beyond') ? 'is-active' : '' ?>" <?= ($headerActivePath === '/library' || $headerActivePath === '/catalog') ? 'aria-current="page"' : '' ?>>
                <i class="ph-fill ph-books"></i>
                <span>Library</span>
            </a>
            <a href="/story-crossroads" class="rs-book-header-link <?= $headerActivePath === '/story-crossroads' ? 'is-active' : '' ?>" <?= $headerActivePath === '/story-crossroads' ? 'aria-current="page"' : '' ?> title="Browse Interactive Story Crossroads Editions">
                <i class="ph-fill ph-signpost"></i>
                <span>Crossroads</span>
            </a>
            <a href="/parallel-perspectives" class="rs-book-header-link <?= $headerActivePath === '/parallel-perspectives' ? 'is-active' : '' ?>" <?= $headerActivePath === '/parallel-perspectives' ? 'aria-current="page"' : '' ?> title="Browse Parallel Perspectives Multi-Viewpoint Editions">
                <i class="ph-fill ph-arrows-split"></i>
                <span>Perspectives</span>
            </a>
            <a href="/arcs" class="rs-book-header-link <?= ($headerActivePath === '/arcs' || $headerActivePath === '/story-arcs') ? 'is-active' : '' ?>" <?= ($headerActivePath === '/arcs' || $headerActivePath === '/story-arcs') ? 'aria-current="page"' : '' ?> title="Follow Curated Story Arc Reading Playlists">
                <i class="ph-fill ph-playlist"></i>
                <span>Story Arcs</span>
            </a>
            <a href="/illustrations" class="rs-book-header-link <?= ($headerActivePath === '/illustrations' || $headerActivePath === '/table-of-illustrations') ? 'is-active' : '' ?>" <?= ($headerActivePath === '/illustrations' || $headerActivePath === '/table-of-illustrations') ? 'aria-current="page"' : '' ?>>
                <i class="ph-fill ph-images"></i>
                <span>Illustrations</span>
            </a>
            <a href="/stats" class="rs-book-header-link <?= ($headerActivePath === '/stats' || $headerActivePath === '/word-counts' || $headerActivePath === '/library-stats') ? 'is-active' : '' ?>" <?= ($headerActivePath === '/stats' || $headerActivePath === '/word-counts' || $headerActivePath === '/library-stats') ? 'aria-current="page"' : '' ?> title="Live Library Word Counts &amp; Publishing Scale Benchmarks">
                <i class="ph-fill ph-chart-bar"></i>
                <span>Stats</span>
            </a>
            <a href="/bookmarks" class="rs-book-header-link <?= $headerActivePath === '/bookmarks' ? 'is-active' : '' ?>" <?= $headerActivePath === '/bookmarks' ? 'aria-current="page"' : '' ?>>
                <i class="ph-fill ph-bookmark"></i>
                <span>Bookmarks</span>
            </a>
            <a href="/settings" class="rs-book-header-link <?= $headerActivePath === '/settings' ? 'is-active' : '' ?>" <?= $headerActivePath === '/settings' ? 'aria-current="page"' : '' ?>>
                <i class="ph-fill ph-gear"></i>
                <span>Settings</span>
            </a>
        </nav>

        <!-- Compact 44x44px Mobile Drawer Toggle (Reveals Secondary Library Sections + RaggieSoft Ecosystem Switcher) -->
        <button
            type="button"
            class="rs-mobile-header-toggle"
            data-rs-mobile-toggle
            data-open-label="Open menu"
            data-close-label="Close menu"
            aria-expanded="false"
            aria-controls="header-navigation-panel"
            aria-label="Open menu"
        >
            <svg class="rs-icon-bars" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" aria-hidden="true" focusable="false">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
            <svg class="rs-icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" aria-hidden="true" focusable="false">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <div id="header-navigation-panel" data-rs-collapsible="true" class="rs-book-mobile-drawer">
            <ul class="rs-book-mobile-quicklinks" aria-label="Book Reader More Sections">
                <li><a href="/story-crossroads"><i class="ph-fill ph-signpost" aria-hidden="true"></i><span>Story Crossroads</span></a></li>
                <li><a href="/parallel-perspectives"><i class="ph-fill ph-arrows-split" aria-hidden="true"></i><span>Parallel Perspectives</span></a></li>
                <li><a href="/great-beyond"><i class="ph-fill ph-compass" aria-hidden="true"></i><span>The Great Beyond</span></a></li>
                <li><a href="/arcs"><i class="ph-fill ph-playlist" aria-hidden="true"></i><span>Story Arcs</span></a></li>
                <li><a href="/illustrations"><i class="ph-fill ph-images" aria-hidden="true"></i><span>Illustrations</span></a></li>
                <li><a href="/stats"><i class="ph-fill ph-chart-bar" aria-hidden="true"></i><span>Library Totals</span></a></li>
                <li><a href="/accessibility"><i class="ph-fill ph-eyeglasses" aria-hidden="true"></i><span>Comfort Guide</span></a></li>
                <li><a href="/about"><i class="ph-fill ph-info" aria-hidden="true"></i><span>About</span></a></li>
                <li><a href="https://music.raggiesoft.com"><i class="ph-fill ph-headphones" aria-hidden="true"></i><span>Listening Room</span></a></li>
            </ul>
        </div>
    </div>
</header>
