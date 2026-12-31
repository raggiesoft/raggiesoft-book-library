<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/layout/footer-v2.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     This template closes `<main id="stardust-main-content">`, renders our
 *     shared overlays (`#bc-lightbox`, `#bc-selection-bar`, and `#bc-line-focus`),
 *     displays the mandatory Fictitious Persons & Entities legal disclaimer on
 *     Library & Overview screens (inside Book Windows, the disclaimer is tucked
 *     cleanly into the Book Info / Contents drawer so the reading canvas stays
 *     100% pure Kindle paper!), and loads our modular `@raggiesoft/book-canvas`
 *     `v0.2` JavaScript modules.
 * =============================================================================
 */

$assetsUrl = rtrim((string)($cdnBaseUrl ?? 'https://assets.raggiesoft.com'), '/');
$isActiveBookPart = !empty($isReaderBookWindowV2);
?>
    </main>

    <!-- Full-Resolution Scene Illustration Lightbox -->
    <div id="bc-lightbox" class="bc-lightbox" role="dialog" aria-modal="true" aria-label="Full-size scene illustration" hidden></div>

    <!-- Floating Text-Selection Toolbar (4 Highlight Colors, Margin Note, Quote Postcard, Read Aloud) -->
    <div id="bc-selection-bar" class="bc-selection-bar" role="toolbar" aria-label="Selected passage options" hidden>
        <button type="button" class="bc-swatch-dot" data-color="amber" aria-label="Highlight in warm amber" title="Highlight in warm amber"></button>
        <button type="button" class="bc-swatch-dot" data-color="sage" aria-label="Highlight in soft sage" title="Highlight in soft sage"></button>
        <button type="button" class="bc-swatch-dot" data-color="ocean" aria-label="Highlight in ocean mist" title="Highlight in ocean mist"></button>
        <button type="button" class="bc-swatch-dot" data-color="rose" aria-label="Highlight in dusty rose" title="Highlight in dusty rose"></button>
        <button type="button" class="bc-btn bc-btn-ghost" data-sel-act="note" style="min-height:28px;padding:0.2rem 0.5rem;font-size:0.78rem;">Note</button>
        <button type="button" class="bc-btn bc-btn-ghost" data-sel-act="quote" style="min-height:28px;padding:0.2rem 0.5rem;font-size:0.78rem;">Quote Card</button>
        <button type="button" class="bc-btn bc-btn-ghost" data-sel-act="speak" style="min-height:28px;padding:0.2rem 0.5rem;font-size:0.78rem;">Read Here</button>
    </div>

    <!-- Guided Reading Strip ("Line Focus Ruler" — `L` Shortcut) -->
    <div id="bc-line-focus" class="bc-line-focus" aria-hidden="true" hidden>
        <div class="bc-line-focus-shade bc-line-focus-top" style="height:35vh;"></div>
        <div class="bc-line-focus-window"></div>
        <div class="bc-line-focus-shade bc-line-focus-bottom" style="flex:1 1 auto;"></div>
    </div>

    <?php if (!$isActiveBookPart): ?>
    <!-- Mandatory Fictitious Persons & Entities Disclaimer + Personal Brand & Licensing Footer -->
    <footer style="padding:1.75rem 1.25rem 2.5rem;border-top:1px solid var(--rs-border);background:var(--rs-bg-alt);color:var(--rs-text-muted);font-size:0.82rem;line-height:1.6;">
        <div style="max-width:1180px;margin:0 auto;">
            <p style="margin:0 0 0.45rem 0;color:var(--rs-heading);font-weight:700;">
                Work of Fiction &amp; Creative Imprint Notice
            </p>
            <p style="margin:0 0 0.5rem 0;">
                All novels, characters, bands, biographies, schools (including CPI, VDU, and Northwood High), organizations, transit agencies (including EMTA, CVTA, and BRT), venues, filings, and events presented in Ocean View Archives, RaggieSoft Story Crossroads, and RaggieSoft Parallel Perspectives are works of fiction. Any resemblance to actual persons, living or dead, or real-world organizations is purely coincidental, and all story venues exist strictly online in fiction.
            </p>
            <p style="margin:0;">
                RaggieSoft, Ocean View Archives, and RaggieSoft Story Crossroads are personal brand names of Michael P. Ragsdale. Application software licensed under MIT; literary works and illustrations licensed under
                <a href="https://creativecommons.org/licenses/by-sa/4.0/" style="color:var(--rs-primary);">CC BY-SA 4.0</a>
                (commercial licensing information at <a href="https://raggiesoft.com/raggiesoft-media/licensing/commercial" style="color:var(--rs-primary);">raggiesoft.com</a>).
            </p>
        </div>
    </footer>
    <?php endif; ?>

    <!-- Ecosystem Network Bar, Switchable UI Shell, PWA Worker & Shared `@raggiesoft/book-canvas` v0.2 Modules -->
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/common/js/raggiesoft-network.js?v=20261231" defer></script>
    <script src="/shell/raggiesoft-ui-shell.js?v=20261231" defer></script>
    <script src="/scripts/pwa.js?v=20261231" defer></script>
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/js/book-storage.js?v=0.2.0" defer></script>
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/js/book-markdown.js?v=0.2.0" defer></script>
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/js/book-paginator.js?v=0.2.0" defer></script>
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/js/book-companion-drawer.js?v=0.2.0" defer></script>
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/js/book-audio-player.js?v=0.2.0" defer></script>
    <script src="<?= rsBooksV2Esc($assetsUrl) ?>/raggiesoft-books/v2/js/book-reader-app.js?v=0.2.0" defer></script>
</body>
</html>
