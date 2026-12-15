<?php
/*
 * =============================================================================
 * READ-ALONG TEACHING GUIDE: sophia/settings.php
 * =============================================================================
 * WHAT PAGE THIS FILE RENDERS:
 *     Renders `/settings` on `books.raggiesoft.com` — mounting the unified
 *     RaggieSoft Settings control center (`<rs-settings-panel default-tab="books">`)
 *     directly inside RaggieSoft Book Reader so readers (especially inside an
 *     installed Home Screen / Desktop PWA!) can adjust Book Reader typography,
 *     language, brightness, top bar layout, Listening Room audio, and Backstage
 *     preferences without EVER being kicked out to an external web browser!
 *
 * HOW AUTOMATIC SYNC & LOCAL OFFLINE BOOKS WORK TOGETHER:
 *     1. `<rs-settings-panel>` (from `raggiesoft-settings.js`) synchronizes all
 *        reading, language, layout, music, and Backstage preferences across
 *        `*.raggiesoft.com` automatically via the first-party `.raggiesoft.com`
 *        cookie (`rs_prefs_v1`) + `localStorage['reader-settings']`!
 *     2. Right beneath the unified preferences panel, this page keeps Book
 *        Reader's device-local **Reading Backup & Transfer** card (bookmarks,
 *        reading spots, Story Crossroads choices, highlights, and journal) and
 *        **Offline Reading & Bookshelf Visibility** manager (`ova-offline-books-v1`).
 * =============================================================================
 */

global $cdnBaseUrl, $siteName, $requestUri;
?>

<style>
  @media (display-mode: standalone),
         (display-mode: window-controls-overlay),
         (display-mode: minimal-ui),
         (display-mode: fullscreen) {
    .rs-browser-only-portal-link {
      display: none !important;
    }
  }
</style>

<div class="stardust-mobile-scroll" id="stardust-main-content" tabindex="-1" style="flex: 1; background: var(--rs-bg); padding-bottom: 6rem; outline: none;">
    <div style="max-width: 1080px; margin: 0 auto; padding: calc(1.5rem + env(safe-area-inset-top, 0px)) 1.5rem 1rem;">

        <!-- SMART "BACK TO READING" NAVIGATION BAR (+ Browser-Only Portal Shortcut) -->
        <div id="rs-settings-back-bar" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.25rem;">
            <a href="/" id="rs-settings-back-btn" class="rs-btn" style="display: inline-flex; align-items: center; gap: 0.6rem; padding: 0.6rem 1.1rem; border-radius: 999px; background: var(--rs-surface); border: 1px solid var(--rs-border); color: var(--rs-text); text-decoration: none; font-weight: 600; font-size: 0.95rem; box-shadow: 0 2px 6px rgba(0,0,0,0.06);">
                <i class="ph-bold ph-arrow-left" style="color: var(--rs-primary); font-size: 1.1rem;"></i>
                <span id="rs-settings-back-label">Back to Reading</span>
            </a>

            <a href="https://settings.raggiesoft.com/#books" class="rs-btn rs-browser-only-portal-link" data-no-spa="true" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1rem; border-radius: 999px; background: var(--rs-surface); border: 1px solid var(--rs-border); color: var(--rs-text); text-decoration: none; font-weight: 600; font-size: 0.88rem;">
                <i class="ph ph-sliders-horizontal" aria-hidden="true"></i>
                <span>settings.raggiesoft.com</span>
            </a>
        </div>

        <!-- PAGE HEADER -->
        <div style="margin-bottom: 1.5rem;">
            <p style="font-size: 0.95rem; color: var(--rs-primary); margin: 0 0 0.25rem 0; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;">
                RaggieSoft Preferences
            </p>
            <h1 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 2.25rem; font-weight: 800; color: var(--rs-heading); letter-spacing: -0.5px; margin: 0; line-height: 1.15;">
                Reading &amp; Network Settings
            </h1>
        </div>

        <!-- UNIFIED IN-APP RAGGIESOFT SETTINGS PANEL (Stays 100% Inside Standalone PWA!) -->
        <div style="margin-bottom: 2rem;">
            <rs-settings-panel default-tab="books"></rs-settings-panel>
        </div>

        <!-- CARD 1B: ZERO-ACCOUNT PORTABLE READING BACKUP (`raggiesoft-reading-backup.json`) -->
        <div style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 14px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 2rem;">
            <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--rs-heading); margin-top: 0; margin-bottom: 0.65rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="ph ph-arrows-left-right"></i> Reading Progress, Notes &amp; Story Crossroads Backup
            </h2>
            <p style="font-size: 0.92rem; line-height: 1.6; color: var(--rs-text-muted); margin-top: 0; margin-bottom: 1.25rem;">
                Your bookmarks, exact chapter reading positions, Story Crossroads choices, and highlights stay privately on your device with no account required. Save a portable Reading Backup file anytime to carry your reading history to another phone, tablet, Mac, or PC.
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center;">
                <button type="button" id="rs-export-backup-btn" class="rs-btn rs-btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 700;">
                    <i class="ph ph-download-simple" aria-hidden="true"></i>
                    <span>Save Reading Backup</span>
                </button>
                <button type="button" id="rs-import-backup-btn" class="rs-btn" style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <i class="ph ph-upload-simple" aria-hidden="true"></i>
                    <span>Restore Reading Backup</span>
                </button>
                <button type="button" data-rs-open-highlights="true" class="rs-btn" style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <i class="ph ph-highlighter-circle" aria-hidden="true"></i>
                    <span>My Notes &amp; Highlights</span>
                </button>
                <button type="button" data-rs-open-journal="true" class="rs-btn" style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <i class="ph ph-notebook" aria-hidden="true"></i>
                    <span>My Reading Journal</span>
                </button>
                <input type="file" id="rs-import-backup-input" accept=".json,application/json" style="display: none;">
            </div>
            <div id="rs-backup-status" aria-live="polite" style="display: none; margin-top: 0.85rem; padding: 0.65rem 0.9rem; border-radius: 8px; background: var(--rs-bg); border: 1px solid var(--rs-border); font-size: 0.88rem; font-weight: 600; color: var(--rs-primary);"></div>
        </div>

        <!-- CARD 1C: OFFLINE SAVED BOOKS & BOOKSHELF MANAGER -->
        <div style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 14px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 2rem;">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 0.5rem; margin-bottom: 0.65rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--rs-heading); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="ph ph-cloud-arrow-down"></i> Offline Reading &amp; Bookshelf Visibility
                </h2>
                <span id="rs-offline-storage-summary" style="font-size: 0.8rem; font-weight: 700; color: var(--rs-primary);"></span>
            </div>
            <p style="font-size: 0.92rem; line-height: 1.6; color: var(--rs-text-muted); margin-top: 0; margin-bottom: 1.15rem;">
                Save complete novels (including chapters, Story Crossroads routes, and scene illustrations) to read offline on flights or commutes, or hide titles from your personal bookshelf.
            </p>
            <div id="rs-settings-offline-updates-banner" class="rs-offline-updates-banner" role="region" aria-label="Offline book updates available" hidden style="margin-bottom: 1rem;"></div>
            <div id="library-management-list" style="display: flex; flex-direction: column; gap: 0.65rem;"></div>
        </div>

        <!-- CARD 2: LEGAL, ACCESSIBILITY, LICENSING & FICTITIOUS DISCLAIMER -->
        <div style="background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 14px; padding: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 2rem;">
            <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--rs-heading); margin-top: 0; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="ph ph-scales"></i> Legal &amp; Policies
            </h2>

            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <a href="/accessibility" class="rs-btn" style="text-align: left; display: flex; align-items: center; gap: 0.5rem; background: var(--rs-bg); border: 1px solid var(--rs-border); color: var(--rs-text); justify-content: flex-start;">
                    <i class="ph ph-wheelchair"></i> Accessibility Statement
                </a>
                <a href="https://raggiesoft.com/about/terms" target="_blank" rel="noopener" class="rs-btn" style="text-align: left; display: flex; align-items: center; gap: 0.5rem; background: var(--rs-bg); border: 1px solid var(--rs-border); color: var(--rs-text); justify-content: flex-start;">
                    <i class="ph ph-scroll"></i> Terms of Service <i class="ph ph-arrow-square-out" style="margin-left: auto; color: var(--rs-text-muted);"></i>
                </a>
                <a href="https://raggiesoft.com/about/privacy" target="_blank" rel="noopener" class="rs-btn" style="text-align: left; display: flex; align-items: center; gap: 0.5rem; background: var(--rs-bg); border: 1px solid var(--rs-border); color: var(--rs-text); justify-content: flex-start;">
                    <i class="ph ph-shield-check"></i> Privacy Policy <i class="ph ph-arrow-square-out" style="margin-left: auto; color: var(--rs-text-muted);"></i>
                </a>
                <a href="https://raggiesoft.com/about/ai-disclaimer" target="_blank" rel="noopener" class="rs-btn" style="text-align: left; display: flex; align-items: center; gap: 0.5rem; background: var(--rs-bg); border: 1px solid var(--rs-border); color: var(--rs-text); justify-content: flex-start;">
                    <i class="ph ph-robot"></i> AI Disclaimer <i class="ph ph-arrow-square-out" style="margin-left: auto; color: var(--rs-text-muted);"></i>
                </a>
                <a href="https://launcher.raggiesoft.com/cleanup" target="_blank" rel="noopener" class="rs-btn" style="text-align: left; display: flex; align-items: center; gap: 0.5rem; background: var(--rs-bg); border: 1px solid var(--rs-border); color: var(--rs-text); justify-content: flex-start;">
                    <i class="ph ph-broom"></i> Shared-Computer Account Cleanup Tool <i class="ph ph-arrow-square-out" style="margin-left: auto; color: var(--rs-text-muted);"></i>
                </a>

                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--rs-border);">
                    <h4 style="margin: 0 0 0.5rem 0; font-size: 1rem; color: var(--rs-primary);">Copyright &amp; Licensing (Stardust Engine v0.1.0)</h4>
                    <p style="font-size: 0.9rem; color: var(--rs-text-muted); margin-bottom: 0.5rem;">
                        <strong>Book Content:</strong> Licensed under <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener" style="color: inherit; font-weight: bold;">CC BY-SA 4.0</a>.
                    </p>
                    <p style="font-size: 0.9rem; color: var(--rs-text-muted); margin-bottom: 0.5rem;">
                        <strong>Reader Software:</strong> Released under the <a href="https://opensource.org/licenses/MIT" target="_blank" rel="noopener" style="color: inherit; font-weight: bold;">MIT License</a>.
                    </p>
                    <p style="font-size: 0.9rem; color: var(--rs-text-muted); margin-bottom: 0.75rem;">
                        <strong>Copyright:</strong> &copy; <?php echo date('Y'); ?> Michael P. Ragsdale / RaggieSoft. All rights reserved.
                    </p>
                    <p style="font-size: 0.82rem; color: var(--rs-text-muted); line-height: 1.5; margin-bottom: 0;">
                        <strong>Work of Fiction Disclaimer:</strong> All novels, stories, characters, bands, universities (including Commonwealth Polytechnic Institute / CPI), corporations (including OmniCorp and Apex Records), and events in the Ocean View Archives and across the RaggieSoft network are works of fiction. Any resemblance to actual persons, living or dead, businesses, institutions, or events is purely coincidental.
                    </p>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/components/bottom-nav.php'; ?>

<script>
(function() {
    /**
     * Hydrate the "Back to Reading" pill button using `localStorage['rs-last-read']`
     * so standalone PWA readers return straight to their active chapter!
     */
    const backBtn = document.getElementById('rs-settings-back-btn');
    const backLabel = document.getElementById('rs-settings-back-label');
    const nonBookRoutes = [
        '/', '/library', '/catalog', '/settings', '/bookmarks',
        '/about', '/accessibility', '/welcome', '/setup',
        '/knox', '/aethel-saga', '/search'
    ];
    const lastReadPath = localStorage.getItem('rs-last-read');
    const lastReadTitle = localStorage.getItem('rs-last-read-title');
    const hasValidLastRead = Boolean(lastReadPath && !nonBookRoutes.includes(lastReadPath));

    if (backBtn) {
        if (hasValidLastRead) {
            backBtn.setAttribute('href', lastReadPath);
            if (backLabel) {
                backLabel.textContent = lastReadTitle
                    ? 'Back to Reading (' + lastReadTitle + ')'
                    : 'Back to Reading';
            }
        } else {
            backBtn.setAttribute('href', '/');
            if (backLabel) backLabel.textContent = 'Back';
            backBtn.addEventListener('click', (e) => {
                if (window.history.length > 1 && document.referrer && document.referrer.includes(window.location.host)) {
                    e.preventDefault();
                    window.history.back();
                }
            });
        }
    }
})();
</script>
