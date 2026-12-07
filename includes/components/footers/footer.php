<?php
/**
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR NEW DEVELOPERS (100-LEVEL JAVASCRIPT / WEB INTRO)
 * =============================================================================
 * File: includes/components/footers/footer.php
 * App:  RaggieSoft Book Reader (`https://books.raggiesoft.com`)
 *
 * WHAT IS THIS FILE? ("THE BOTTOM SLICE OF THE HTML SANDWICH")
 *   Every page rendered by `eleanor/isabel.php` is assembled like a 3-layer
 *   sandwich:
 *     1. Top slice:    `includes/components/headers/header.php`
 *                      (opens `<!DOCTYPE html>`, `<head>`, `<body>`, `<audio id="stardust-bgm">`,
 *                      and `<div id="stardust-app">`)
 *     2. Middle layer: One of the `sophia/` views (plus `sophia/sidebar.php` & `sophia/oliver.php`)
 *     3. Bottom slice: **THIS FILE (`footer.php`)**, which closes `<div id="stardust-app">`,
 *                      loads the SPA router (`stardust-spa.min.js`), ensures the
 *                      offline Service Worker (`/sw.js?v=21`) is registered, and
 *                      closes `</body></html>`!
 *
 * WHY ARE THESE `<script>` TAGS PLACED *OUTSIDE* `</div> <!-- Close #stardust-app -->`?
 *   Remember how `stardust-spa.js` works: every time a reader clicks a chapter link,
 *   `stardust-spa.js` replaces `<div id="stardust-app">` with the new page's `#stardust-app`.
 *   Placing `<script src=".../stardust-spa.min.js">` AFTER `</div>` means the SPA router
 *   itself loads ONCE on initial page boot and is never torn down or re-downloaded
 *   during soft navigations!
 * =============================================================================
 */
?>
    </div> <!-- Close #stardust-app (opened at the bottom of includes/components/headers/header.php) -->

    <!--
      PERSISTENT READER COMPANION SHELL (MOUNTED OUTSIDE `#stardust-app`):
      Keeping these accessible UI surfaces outside `#stardust-app` ensures they load ONCE,
      work on every route (`/`, `/library`, `/settings`, and story chapters), and survive
      SPA chapter transitions smoothly without losing state!
    -->

    <!-- A. Floating Text-Selection Action Toolbar (Highlights, Margin Notes, Quote Cards & Read Aloud) -->
    <div id="rs-selection-popover" class="rs-selection-popover" role="toolbar" aria-label="Selected passage tools" hidden>
        <div class="rs-selection-swatches" role="group" aria-label="Highlight colors">
            <button type="button" class="rs-swatch-btn rs-swatch-amber" data-rs-hl-color="amber" title="Highlight in Warm Amber" aria-label="Highlight in Warm Amber"></button>
            <button type="button" class="rs-swatch-btn rs-swatch-sage" data-rs-hl-color="sage" title="Highlight in Soft Sage" aria-label="Highlight in Soft Sage"></button>
            <button type="button" class="rs-swatch-btn rs-swatch-ocean" data-rs-hl-color="ocean" title="Highlight in Ocean Mist" aria-label="Highlight in Ocean Mist"></button>
            <button type="button" class="rs-swatch-btn rs-swatch-rose" data-rs-hl-color="rose" title="Highlight in Dusty Rose" aria-label="Highlight in Dusty Rose"></button>
        </div>
        <span class="rs-selection-sep" aria-hidden="true"></span>
        <button type="button" class="rs-selection-action-btn" data-rs-sel-action="lookup" title="Spoiler-safe character, place, or lore refresher up through this chapter">
            <i class="ph ph-compass" aria-hidden="true"></i><span>Who / Where?</span>
        </button>
        <button type="button" class="rs-selection-action-btn" data-rs-sel-action="note" title="Add a personal margin note">
            <i class="ph ph-note-pencil" aria-hidden="true"></i><span>Note</span>
        </button>
        <button type="button" class="rs-selection-action-btn" data-rs-sel-action="quote" title="Create a shareable quote postcard">
            <i class="ph ph-quotes" aria-hidden="true"></i><span>Quote Card</span>
        </button>
        <button type="button" class="rs-selection-action-btn" data-rs-sel-action="speak" title="Read aloud starting from this paragraph">
            <i class="ph ph-speaker-high" aria-hidden="true"></i><span>Read Here</span>
        </button>
    </div>

    <!-- B. Persistent Read-Aloud Narration Bar (Sentence/Paragraph Highlighting + Sleep Timer) -->
    <aside id="rs-read-aloud-bar" class="rs-read-aloud-bar" aria-label="Read Aloud Narration Controls" hidden>
        <div class="rs-read-aloud-inner">
            <div class="rs-read-aloud-transport">
                <button type="button" id="rs-tts-prev" class="rs-btn rs-tts-icon-btn" title="Previous paragraph" aria-label="Previous paragraph">
                    <i class="ph ph-skip-back" aria-hidden="true"></i>
                </button>
                <button type="button" id="rs-tts-play" class="rs-btn rs-btn-primary rs-tts-play-btn" title="Play or pause Read Aloud" aria-label="Play or pause Read Aloud">
                    <i id="rs-tts-play-icon" class="ph-fill ph-play" aria-hidden="true"></i>
                </button>
                <button type="button" id="rs-tts-next" class="rs-btn rs-tts-icon-btn" title="Next paragraph" aria-label="Next paragraph">
                    <i class="ph ph-skip-forward" aria-hidden="true"></i>
                </button>
            </div>
            <div class="rs-read-aloud-status">
                <div class="rs-read-aloud-kicker">
                    <span>Read Aloud</span>
                    <span id="rs-tts-pos" class="rs-read-aloud-pill">Ready</span>
                    <span id="rs-tts-sleep-badge" class="rs-read-aloud-pill" hidden></span>
                </div>
                <div id="rs-tts-preview" class="rs-read-aloud-preview">Choose Play to listen to this chapter aloud.</div>
            </div>
            <div class="rs-read-aloud-options">
                <label class="visually-hidden" for="rs-tts-voice">Voice</label>
                <select id="rs-tts-voice" class="rs-input rs-tts-select" title="Narration voice"></select>
                <label class="visually-hidden" for="rs-tts-rate">Reading pace</label>
                <select id="rs-tts-rate" class="rs-input rs-tts-select" title="Reading pace">
                    <option value="0.85">0.85x Calm</option>
                    <option value="1">1.0x Natural</option>
                    <option value="1.15">1.15x Brisk</option>
                    <option value="1.3">1.3x Fast</option>
                    <option value="1.5">1.5x Rapid</option>
                </select>
                <label class="visually-hidden" for="rs-tts-sleep">Sleep timer</label>
                <select id="rs-tts-sleep" class="rs-input rs-tts-select" title="Sleep timer">
                    <option value="off">Sleep: Off</option>
                    <option value="15">Sleep: 15 min</option>
                    <option value="30">Sleep: 30 min</option>
                    <option value="45">Sleep: 45 min</option>
                    <option value="chapter">End of Chapter</option>
                </select>
                <button type="button" id="rs-tts-close" class="rs-btn rs-tts-icon-btn" title="Stop and close Read Aloud" aria-label="Stop and close Read Aloud">
                    <i class="ph ph-x" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </aside>

    <!-- C. Personal Highlights & Margin Notes Dialog (`#rs-highlights-dialog`) -->
    <dialog id="rs-highlights-dialog" closedby="any" aria-labelledby="rs-highlights-title" class="rs-inbook-search-dialog">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    Personal Marginalia
                </div>
                <h2 id="rs-highlights-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    My Notes &amp; Highlights
                </h2>
            </div>
            <div style="display: flex; align-items: center; gap: 0.45rem;">
                <button type="button" id="rs-highlights-export-md" class="rs-btn" title="Save your notes and highlights as a clean document">
                    <i class="ph ph-download-simple" aria-hidden="true"></i> Export Notes
                </button>
                <button type="button" id="rs-highlights-close" class="rs-btn" aria-label="Close Notes and Highlights">
                    <i class="ph ph-x" aria-hidden="true"></i> Close
                </button>
            </div>
        </div>
        <div class="rs-inbook-search-controls" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.65rem;">
            <div style="display: inline-flex; gap: 0.4rem;" role="group" aria-label="Filter highlights">
                <button type="button" class="rs-btn rs-btn-primary" data-rs-hl-scope="book" id="rs-hl-scope-book">This Book</button>
                <button type="button" class="rs-btn" data-rs-hl-scope="all" id="rs-hl-scope-all">All Books</button>
            </div>
            <input type="search" id="rs-highlights-filter" placeholder="Filter highlights or notes…" aria-label="Filter highlights or notes" style="flex: 1 1 200px; padding: 0.5rem 0.75rem; border-radius: 8px; border: 1px solid var(--rs-border); background: var(--rs-bg); color: var(--rs-text); font-size: 0.9rem;">
        </div>
        <div id="rs-note-composer" style="display: none; padding: 0.9rem 1.25rem; border-bottom: 1px solid var(--rs-border); background: var(--rs-bg-alt);">
            <div id="rs-note-composer-quote" style="font-size: 0.86rem; font-style: italic; color: var(--rs-text-muted); border-left: 3px solid var(--rs-primary); padding-left: 0.65rem; margin-bottom: 0.65rem;"></div>
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.55rem;">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--rs-text-muted);">Color:</span>
                <button type="button" class="rs-swatch-btn rs-swatch-amber" data-rs-composer-color="amber" aria-label="Amber"></button>
                <button type="button" class="rs-swatch-btn rs-swatch-sage" data-rs-composer-color="sage" aria-label="Sage"></button>
                <button type="button" class="rs-swatch-btn rs-swatch-ocean" data-rs-composer-color="ocean" aria-label="Ocean"></button>
                <button type="button" class="rs-swatch-btn rs-swatch-rose" data-rs-composer-color="rose" aria-label="Rose"></button>
            </div>
            <label for="rs-note-composer-input" class="visually-hidden">Personal margin note</label>
            <textarea id="rs-note-composer-input" rows="3" placeholder="Write an optional personal note about this passage…" style="width: 100%; padding: 0.6rem 0.75rem; border-radius: 8px; border: 1px solid var(--rs-border); background: var(--rs-bg); color: var(--rs-text); font-family: inherit; font-size: 0.92rem; resize: vertical;"></textarea>
            <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.55rem;">
                <button type="button" id="rs-note-composer-cancel" class="rs-btn">Cancel</button>
                <button type="button" id="rs-note-composer-save" class="rs-btn rs-btn-primary">Save Highlight &amp; Note</button>
            </div>
        </div>
        <div id="rs-highlights-list" class="rs-inbook-search-results" role="region" aria-live="polite"></div>
    </dialog>

    <!-- D. Spoiler-Shielded "In This Scene" Cast & Place Refresher Dialog (`#rs-scene-cast-dialog`) -->
    <dialog id="rs-scene-cast-dialog" closedby="any" aria-labelledby="rs-scene-cast-title" class="rs-inbook-search-dialog">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    Spoiler-Safe Scene Guide
                </div>
                <h2 id="rs-scene-cast-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    Who &amp; Where in This Scene
                </h2>
            </div>
            <button type="button" id="rs-scene-cast-close" class="rs-btn" aria-label="Close scene guide">
                <i class="ph ph-x" aria-hidden="true"></i> Close
            </button>
        </div>
        <div class="rs-inbook-search-controls" style="font-size: 0.84rem; color: var(--rs-text-muted); display: flex; align-items: center; gap: 0.5rem;">
            <i class="ph-fill ph-shield-check" style="color: var(--rs-primary); font-size: 1.1rem;" aria-hidden="true"></i>
            <span id="rs-scene-cast-shield-note">Spoiler Shield Active — only showing story appearances up through this chapter along your active route.</span>
        </div>
        <div id="rs-scene-cast-body" class="rs-inbook-search-results" role="region" aria-live="polite"></div>
    </dialog>

    <!-- E. Shareable Quote Postcard Studio Dialog (`#rs-quote-studio-dialog`) -->
    <dialog id="rs-quote-studio-dialog" closedby="any" aria-labelledby="rs-quote-studio-title" class="rs-inbook-search-dialog" style="width: min(740px, 95vw);">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    Shareable Literary Excerpt
                </div>
                <h2 id="rs-quote-studio-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    Create Quote Postcard
                </h2>
            </div>
            <button type="button" id="rs-quote-studio-close" class="rs-btn" aria-label="Close Quote Postcard Studio">
                <i class="ph ph-x" aria-hidden="true"></i> Close
            </button>
        </div>
        <div class="rs-inbook-search-results" style="max-height: calc(88vh - 80px); padding: 1rem 1.25rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-bottom: 0.85rem;">
                <div>
                    <label for="rs-quote-aspect" style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.3rem;">Card Shape</label>
                    <select id="rs-quote-aspect" class="rs-input" style="width: 100%; padding: 0.5rem;">
                        <option value="square">Square Postcard (1:1)</option>
                        <option value="wide">Widescreen Card (16:9)</option>
                    </select>
                </div>
                <div>
                    <label for="rs-quote-palette" style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.3rem;">Card Backdrop</label>
                    <select id="rs-quote-palette" class="rs-input" style="width: 100%; padding: 0.5rem;">
                        <option value="chapter">Active Chapter Palette</option>
                        <option value="oceanview">Ocean View Deep Teal</option>
                        <option value="parchment">Warm Archival Parchment</option>
                        <option value="starlight">Midnight Starlight</option>
                    </select>
                </div>
            </div>
            <div style="margin-bottom: 0.85rem;">
                <label for="rs-quote-text-input" style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.3rem;">Passage Text</label>
                <textarea id="rs-quote-text-input" rows="3" maxlength="420" style="width: 100%; padding: 0.6rem 0.75rem; border-radius: 8px; border: 1px solid var(--rs-border); background: var(--rs-surface); color: var(--rs-text); font-family: inherit; font-size: 0.92rem; resize: vertical;"></textarea>
            </div>
            <div style="display: flex; justify-content: center; background: var(--rs-surface); border: 1px solid var(--rs-border); border-radius: 12px; padding: 0.85rem; margin-bottom: 0.9rem;">
                <canvas id="rs-quote-canvas" width="1080" height="1080" style="max-width: 100%; max-height: 340px; height: auto; border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.22);"></canvas>
            </div>
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.6rem;">
                <span id="rs-quote-status" aria-live="polite" style="font-size: 0.84rem; font-weight: 600; color: var(--rs-primary);"></span>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <button type="button" id="rs-quote-copy-text" class="rs-btn">
                        <i class="ph ph-copy" aria-hidden="true"></i> Copy Text
                    </button>
                    <button type="button" id="rs-quote-copy-img" class="rs-btn">
                        <i class="ph ph-image" aria-hidden="true"></i> Copy Image
                    </button>
                    <button type="button" id="rs-quote-download" class="rs-btn rs-btn-primary">
                        <i class="ph ph-download-simple" aria-hidden="true"></i> Save Postcard (.png)
                    </button>
                </div>
            </div>
        </div>
    </dialog>

    <!-- F. Calm Reading Journal & Evening Wind-Down Dialog (`#rs-reading-journal-dialog`) -->
    <dialog id="rs-reading-journal-dialog" closedby="any" aria-labelledby="rs-reading-journal-title" class="rs-inbook-search-dialog">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    Personal Reading Milestones
                </div>
                <h2 id="rs-reading-journal-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    My Reading Journal
                </h2>
            </div>
            <button type="button" id="rs-reading-journal-close" class="rs-btn" aria-label="Close Reading Journal">
                <i class="ph ph-x" aria-hidden="true"></i> Close
            </button>
        </div>
        <div id="rs-reading-journal-body" class="rs-inbook-search-results" style="max-height: calc(85vh - 80px); padding: 1rem 1.25rem;" role="region" aria-live="polite"></div>
    </dialog>

    <!-- G. Guided Reading Strip ("Line Focus Ruler") Overlay (`pointer-events: none` so clicks & selection pass right through!) -->
    <div id="rs-line-focus-overlay" class="rs-line-focus-overlay" aria-hidden="true" hidden>
        <div class="rs-line-focus-shade rs-line-focus-shade-top"></div>
        <div class="rs-line-focus-window"></div>
        <div class="rs-line-focus-shade rs-line-focus-shade-bottom"></div>
    </div>

    <!-- H. Keyboard, Mouse Wheel & Trackpad Controls Cheat-Sheet Dialog (`?` Shortcut) -->
    <dialog id="rs-controls-guide-dialog" closedby="any" aria-labelledby="rs-controls-guide-title" class="rs-inbook-search-dialog" style="width: min(680px, 95vw);">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    Comfort &amp; Navigation Guide
                </div>
                <h2 id="rs-controls-guide-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    Keyboard, Mouse &amp; Trackpad Controls
                </h2>
            </div>
            <button type="button" id="rs-controls-guide-close" class="rs-btn" aria-label="Close Controls Guide">
                <i class="ph ph-x" aria-hidden="true"></i> Close
            </button>
        </div>
        <div class="rs-inbook-search-results" style="max-height: calc(85vh - 80px); padding: 1.1rem 1.25rem;">
            <div class="rs-controls-grid">
                <div class="rs-controls-section">
                    <h3 class="rs-controls-heading"><i class="ph-fill ph-book-open-text" aria-hidden="true"></i> Turning Pages (Book Pages Mode)</h3>
                    <dl class="rs-controls-list">
                        <div><dt><kbd>&rarr;</kbd> <kbd>&darr;</kbd> <kbd>Space</kbd></dt><dd>Next page or spread</dd></div>
                        <div><dt><kbd>&larr;</kbd> <kbd>&uarr;</kbd> <kbd>Shift</kbd>+<kbd>Space</kbd></dt><dd>Previous page or spread</dd></div>
                        <div><dt><kbd>Home</kbd> / <kbd>End</kbd></dt><dd>First or final page of chapter</dd></div>
                        <div><dt>Scroll Wheel</dt><dd>Roll down for next spread, up for previous</dd></div>
                        <div><dt>Trackpad Swipe</dt><dd>Two-finger flick (1 spread per flick; pauses gently at chapter edges)</dd></div>
                        <div><dt>Page Margins</dt><dd>Click or tap outer left or right margin</dd></div>
                        <div><dt>Story Crossroads</dt><dd>Dedicated full-page stop so you never skip a choice</dd></div>
                    </dl>
                </div>
                <div class="rs-controls-section">
                    <h3 class="rs-controls-heading"><i class="ph-fill ph-sliders-horizontal" aria-hidden="true"></i> Comfort, Layout &amp; Tools</h3>
                    <dl class="rs-controls-list">
                        <div><dt><kbd>[</kbd></dt><dd>Hide or show left sidebar for centered spreads</dd></div>
                        <div><dt><kbd>L</kbd></dt><dd>Toggle Guided Line Focus Strip (Off / Single / Wide)</dd></div>
                        <div><dt><kbd>T</kbd></dt><dd>Cycle reading color themes</dd></div>
                        <div><dt><kbd>N</kbd> / <kbd>P</kbd></dt><dd>Next or previous chapter</dd></div>
                        <div><dt><kbd>F</kbd></dt><dd>Enter or exit full screen</dd></div>
                        <div><dt>Page Counter</dt><dd>Click bottom page count to see reading time left</dd></div>
                        <div><dt><kbd>?</kbd></dt><dd>Open or close this controls card</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </dialog>

    <!-- I. Plain-Text Selection "Quick Look" Dialog (Spoiler-Safe Character & Place Refresher) -->
    <dialog id="rs-quick-look-dialog" closedby="any" aria-labelledby="rs-quick-look-title" class="rs-inbook-search-dialog" style="width: min(620px, 95vw);">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    Spoiler-Safe Quick Look
                </div>
                <h2 id="rs-quick-look-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    Story Refresher
                </h2>
            </div>
            <button type="button" id="rs-quick-look-close" class="rs-btn" aria-label="Close Quick Look">
                <i class="ph ph-x" aria-hidden="true"></i> Close
            </button>
        </div>
        <div id="rs-quick-look-body" class="rs-inbook-search-results" style="max-height: calc(82vh - 80px); padding: 1rem 1.25rem;" role="region" aria-live="polite"></div>
    </dialog>

    <!-- J. Saved Story Walkthroughs Dialog (Up to 3 Named Playthrough Slots per Story Crossroads Novel) -->
    <dialog id="rs-walkthroughs-dialog" closedby="any" aria-labelledby="rs-walkthroughs-title" class="rs-inbook-search-dialog" style="width: min(660px, 95vw);">
        <div class="rs-inbook-search-header">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--rs-primary);">
                    RaggieSoft Story Crossroads
                </div>
                <h2 id="rs-walkthroughs-title" style="margin: 0.15rem 0 0 0; font-size: 1.2rem; font-weight: 800; color: var(--rs-heading);">
                    Saved Story Walkthroughs
                </h2>
            </div>
            <button type="button" id="rs-walkthroughs-close" class="rs-btn" aria-label="Close Saved Story Walkthroughs">
                <i class="ph ph-x" aria-hidden="true"></i> Close
            </button>
        </div>
        <div id="rs-walkthroughs-body" class="rs-inbook-search-results" style="max-height: calc(84vh - 80px); padding: 1rem 1.25rem;" role="region" aria-live="polite"></div>
    </dialog>

    <!--
      1. Stardust Engine Vanilla ES2024 SPA Router (`stardust-spa.min.js` compiled from `library/js/src/stardust-spa.js`):
         Intercepts internal `<a href>` clicks, fetches next HTML via `fetch()` + `DOMParser`,
         and swaps `#stardust-app` via `.replaceWith()` while keeping `<audio id="stardust-bgm">` playing!
    -->
    <script src="https://assets.raggiesoft.com/raggiesoft-books/library/js/stardust-spa.min.js?v=20261129b"></script>

    <!--
      2. Progressive Web App (PWA) Service Worker Registration Safety Net:
         - Checks `'serviceWorker' in navigator` so older or restricted browsers never throw errors.
         - Waits for `window` `'load'` so initial page rendering gets 100% network priority.
         - Registers `/sw.js?v=24` at root `scope: '/'` (so it can cache ANY route on `books.raggiesoft.com`)
           with `updateViaCache: 'none'` (forcing the browser to bypass HTTP disk cache when checking for SW updates).
    -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js?v=30', { scope: '/', updateViaCache: 'none' }).catch(err => {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>
</body>
</html>
