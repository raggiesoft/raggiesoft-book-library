<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/views/reader-v2.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     This is the **Dedicated Paper-Calm Book Window**—where 95%+ of the
 *     screen is pure, calm book paper:
 *       1. **Whisper-Quiet Top Bar**: Tucks gently away when you turn pages
 *          and reappears on top hover, center tap, or `Escape`.
 *       2. **Left Contents / Illustrations / Story Map / Perspectives Drawer (`[`)**:
 *          Tucked out of sight by default so your book pages center cleanly!
 *       3. **Multi-Column Book Book Stage**: `Two-Page Spread` on wide
 *          displays, `Single Centered Page` on narrow windows or by choice, or
 *          `Continuous Scroll`—plus a dedicated full-page final spread for
 *          **Story Crossroads** signposts and **Parallel Perspectives**!
 *       4. **Right Side-by-Side Companion Study Drawer**: Generous split pane
 *          for **Backstage Bonus Dossiers** (`max-width: 100%` fluid artwork!)
 *          and **Pocket Transit Timetables**.
 *       5. **Tactile Chapter Audio & Now Playing Mini-Bar & Teleprompter**.
 * =============================================================================
 */

$seriesTitle = !empty($toc_manifest['series_title'])
    ? (string)$toc_manifest['series_title']
    : ucwords(str_replace('-', ' ', (string)$seriesSlug));
$actualFilePath = (string)($pageConfig['filePath'] ?? '');

/* Build the ordered chapter sequence (either mainline/Crossroads eras OR an attached Parallel Perspectives mini-novel track!) */
$perspectivesList = is_array($toc_manifest['perspectives'] ?? null) ? $toc_manifest['perspectives'] : [];
$activePerspectiveGroup = null;
$activePerspectiveTrack = null;
$orderedParts = rsBooksV2FlattenParts($effectiveTocEras ?? []);

foreach ($perspectivesList as $ppGroup) {
    foreach (($ppGroup['tracks'] ?? []) as $tr) {
        $partFiles = is_array($tr['part_files'] ?? null) ? $tr['part_files'] : [];
        if (in_array($actualFilePath, $partFiles, true)) {
            $activePerspectiveGroup = $ppGroup;
            $activePerspectiveTrack = $tr;
            if (!empty($tr['eras']) && is_array($tr['eras'])) {
                $orderedParts = rsBooksV2FlattenParts($tr['eras']);
            }
            break 2;
        }
    }
}

$currentPartIndex = 0;
$matchedPartMeta = null;
foreach ($orderedParts as $idx => $pItem) {
    if (($pItem['file_path'] ?? '') === $actualFilePath) {
        $currentPartIndex = $idx;
        $matchedPartMeta = $pItem;
        break;
    }
}

$prevPart = $currentPartIndex > 0 ? ($orderedParts[$currentPartIndex - 1] ?? null) : null;
$nextPart = ($currentPartIndex + 1 < count($orderedParts)) ? ($orderedParts[$currentPartIndex + 1] ?? null) : null;
$prevUrl = (string)($prevPart['url'] ?? '');
$nextUrl = (string)($nextPart['url'] ?? '');

/* Check if this chapter triggers a Story Crossroads Signpost OR a Parallel Perspectives Split / Reunion Loop-Back! */
$triggeredCrossroads = null;
foreach (($seriesCrossroadsList ?? []) as $cx) {
    if (($cx['trigger_part'] ?? '') === $actualFilePath) {
        $triggeredCrossroads = $cx;
        break;
    }
}

$separationPerspectiveGroup = null;
$reunionLoopBackGroup = null;
foreach ($perspectivesList as $ppGroup) {
    if (($ppGroup['separation_part'] ?? '') === $actualFilePath) {
        $separationPerspectiveGroup = $ppGroup;
    }
    foreach (($ppGroup['tracks'] ?? []) as $tr) {
        if (($tr['end_part'] ?? '') === $actualFilePath) {
            $reunionLoopBackGroup = $ppGroup;
            /* At the end of an attached mini-novel track, `nextUrl` advances to `reunion_url` */
            if ($nextUrl === '' && !empty($ppGroup['reunion_url'])) {
                $nextUrl = (string)$ppGroup['reunion_url'];
            }
        }
    }
}

/* Compile already-resolved `$compiledChapterV2` prepared in `dispatch.php` */
$fm = $compiledChapterV2['frontmatter'] ?? [];
$heroes = $compiledChapterV2['heroes'] ?? [];
$proseHtml = $compiledChapterV2['html'] ?? '';
$wordCount = (int)($compiledChapterV2['wordCount'] ?? ($matchedPartMeta['word_count'] ?? 2000));

$partTitle = $fm['title'] !== ''
    ? (string)$fm['title']
    : (string)($matchedPartMeta['part_title'] ?? ($pageConfig['title'] ?? 'Chapter'));
$chapterKicker = implode(' • ', array_filter([
    (string)($matchedPartMeta['_era_title'] ?? ''),
    (string)($matchedPartMeta['_chap_title'] ?? '')
]));
$datelineItems = array_values(array_filter([
    $fm['realm_time'] !== '' ? (string)$fm['realm_time'] : (string)$fm['date'],
    $fm['start_time'] !== '' ? trim($fm['start_time'] . ' ' . $fm['timezone']) : '',
    $fm['location'] !== '' ? (string)$fm['location'] : '',
    $fm['pov'] !== '' ? 'POV: ' . $fm['pov'] : ''
]));

/* Merge Backstage & Transit specs from both YAML frontmatter and `toc.json` */
$backstageSlugs = array_values(array_unique(array_filter(array_merge(
    $fm['backstage'] ?? [],
    is_array($matchedPartMeta['backstage'] ?? null) ? $matchedPartMeta['backstage'] : []
))));
$transitSpecs = array_values(array_unique(array_filter($fm['transit'] ?? [])));

$fallbackCover = rsBooksV2AssetUrl(
    (string)($toc_manifest['series_image'] ?? "raggiesoft-books/images/covers/2x3/{$seriesSlug}.jpg"),
    $cdnBaseUrl,
    $basePath
);
$audioTracks = rsBooksV2ResolveAudioTracks($fm['audio'] ?? [], $localServerRoot, $cdnBaseUrl, $fallbackCover);

/* Build optional full-page interactive Decision Spread HTML (Story Crossroads OR Parallel Perspectives) */
ob_start();
if ($triggeredCrossroads !== null):
    $optCount = count($triggeredCrossroads['options'] ?? []);
    $logoFile = $optCount >= 3 ? 'story-crossroads-logo-3way-512.png' : 'story-crossroads-logo-2way-512.png';
    $chosenHere = $activeCrossroadsChoices[(string)($triggeredCrossroads['id'] ?? '')] ?? '';
?>
    <div class="bc-decision-card">
        <div class="bc-decision-header">
            <img src="<?= rsBooksV2Esc(rtrim($cdnBaseUrl, '/') . '/raggiesoft-books/images/logos/' . $logoFile) ?>" alt="" class="bc-decision-emblem" />
            <div>
                <div class="bc-decision-kicker"><?= rsBooksV2Esc($triggeredCrossroads['kicker'] ?? 'RaggieSoft Story Crossroads') ?></div>
                <h2 class="bc-decision-title"><?= rsBooksV2Esc($triggeredCrossroads['title'] ?? 'Choose Your Route') ?></h2>
            </div>
        </div>
        <p class="bc-decision-prompt"><?= rsBooksV2Esc($triggeredCrossroads['prompt'] ?? '') ?></p>
        <div class="bc-decision-options">
            <?php foreach (($triggeredCrossroads['options'] ?? []) as $opt): ?>
                <?php
                $optId = (string)($opt['id'] ?? '');
                $entryUrl = (string)($opt['entry_url'] ?? "/{$seriesSlug}");
                $sep = str_contains($entryUrl, '?') ? '&' : '?';
                $pickHref = "{$entryUrl}{$sep}path=" . rawurlencode($optId);
                ?>
                <a
                    href="<?= rsBooksV2Esc($pickHref) ?>"
                    class="bc-option-card <?= $chosenHere === $optId ? 'is-selected' : '' ?>"
                    onclick="if(window.RaggieSoftBookStorage){RaggieSoftBookStorage.shared.saveCrossroadsChoice(<?= rsBooksV2Esc(json_encode((string)$seriesSlug)) ?>,<?= rsBooksV2Esc(json_encode((string)($triggeredCrossroads['id'] ?? ''))) ?>,<?= rsBooksV2Esc(json_encode($optId)) ?>);}"
                >
                    <div>
                        <span class="bc-option-badge"><?= $chosenHere === $optId ? 'Selected Route' : 'Story Option' ?></span>
                        <h3 class="bc-option-title"><?= rsBooksV2Esc($opt['label'] ?? $optId) ?></h3>
                        <p class="bc-option-summary"><?= rsBooksV2Esc($opt['subtitle'] ?? ($opt['summary'] ?? '')) ?></p>
                    </div>
                    <span class="bc-option-cta">Follow This Route →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php elseif ($separationPerspectiveGroup !== null): ?>
    <div class="bc-decision-card">
        <div class="bc-decision-kicker"><?= rsBooksV2Esc($separationPerspectiveGroup['kicker'] ?? 'RaggieSoft Parallel Perspectives') ?></div>
        <h2 class="bc-decision-title" style="margin-bottom:0.45rem;"><?= rsBooksV2Esc($separationPerspectiveGroup['title'] ?? '') ?></h2>
        <p class="bc-decision-prompt"><?= rsBooksV2Esc($separationPerspectiveGroup['prompt'] ?? '') ?></p>
        <div class="bc-decision-options">
            <?php foreach (($separationPerspectiveGroup['tracks'] ?? []) as $tr): ?>
                <?php $isRec = (($tr['id'] ?? '') === ($separationPerspectiveGroup['recommended_first'] ?? '')); ?>
                <a href="<?= rsBooksV2Esc($tr['entry_url'] ?? '#') ?>" class="bc-option-card <?= $isRec ? 'is-nudged' : '' ?>">
                    <div>
                        <span class="bc-option-badge"><?= $isRec ? rsBooksV2Esc($separationPerspectiveGroup['recommended_note'] ?? 'Recommended First') : rsBooksV2Esc($tr['badge'] ?? 'Perspective') ?></span>
                        <h3 class="bc-option-title"><?= rsBooksV2Esc($tr['label'] ?? '') ?></h3>
                        <p class="bc-option-summary"><?= rsBooksV2Esc($tr['subtitle'] ?? '') ?></p>
                    </div>
                    <span class="bc-option-cta">Read <?= rsBooksV2Esc($tr['short_label'] ?? 'Perspective') ?> →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php elseif ($reunionLoopBackGroup !== null && $activePerspectiveTrack !== null): ?>
    <?php $reunionGroupId = (string)($reunionLoopBackGroup['id'] ?? 'default'); ?>
    <div class="bc-decision-card" data-bc-reunion-card="<?= rsBooksV2Esc($activePerspectiveTrack['id'] ?? '') ?>" data-bc-reunion-group="<?= rsBooksV2Esc($reunionGroupId) ?>">
        <div class="bc-decision-kicker">RaggieSoft Parallel Perspectives • Reunion Point</div>
        <h2 class="bc-decision-title" style="margin-bottom:0.45rem;"><?= rsBooksV2Esc($reunionLoopBackGroup['reunion_title'] ?? 'Perspectives Reunite') ?></h2>
        <p class="bc-decision-prompt"><?= rsBooksV2Esc($reunionLoopBackGroup['reunion_prompt'] ?? '') ?></p>
        <div class="bc-decision-options">
            <?php foreach (($reunionLoopBackGroup['tracks'] ?? []) as $tr): ?>
                <?php if (($tr['id'] ?? '') === ($activePerspectiveTrack['id'] ?? '')) continue; ?>
                <a href="<?= rsBooksV2Esc($tr['entry_url'] ?? '#') ?>" class="bc-option-card" data-bc-other-perspective="<?= rsBooksV2Esc($tr['id'] ?? '') ?>">
                    <div>
                        <span class="bc-option-badge" data-bc-persp-badge="1">Other Perspective</span>
                        <h3 class="bc-option-title"><?= rsBooksV2Esc($tr['label'] ?? '') ?></h3>
                        <p class="bc-option-summary"><?= rsBooksV2Esc($tr['subtitle'] ?? '') ?></p>
                    </div>
                    <span class="bc-option-cta">Loop Back &amp; Read →</span>
                </a>
            <?php endforeach; ?>
            <a href="<?= rsBooksV2Esc($reunionLoopBackGroup['reunion_url'] ?? $nextUrl) ?>" class="bc-option-card is-nudged" data-bc-reunion-continue="1">
                <div>
                    <span class="bc-option-badge" data-bc-reunion-badge="1">Storylines Converge</span>
                    <h3 class="bc-option-title"><?= rsBooksV2Esc($reunionLoopBackGroup['reunion_part_title'] ?? 'Continue to Reunion Chapter') ?></h3>
                    <p class="bc-option-summary">Continue forward together as both storylines reunite.</p>
                </div>
                <span class="bc-option-cta">Continue to Reunion →</span>
            </a>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.RaggieSoftBookStorage) return;
            var store = window.RaggieSoftBookStorage.shared;
            var bookSlug = <?= json_encode((string)$seriesSlug) ?>;
            var groupId = <?= json_encode($reunionGroupId) ?>;
            var curTrack = <?= json_encode((string)($activePerspectiveTrack['id'] ?? '')) ?>;
            var readIds = store.markPerspectiveCompleted(bookSlug, groupId, curTrack);
            var card = document.querySelector('[data-bc-reunion-card]');
            if (!card) return;
            var unreadLinks = [];
            card.querySelectorAll('[data-bc-other-perspective]').forEach(function (el) {
                var tid = el.getAttribute('data-bc-other-perspective') || '';
                var badge = el.querySelector('[data-bc-persp-badge]');
                if (readIds.indexOf(tid) !== -1) {
                    if (badge) badge.textContent = 'Completed ✓';
                } else {
                    unreadLinks.push(el);
                }
            });
            var contLink = card.querySelector('[data-bc-reunion-continue]');
            var contBadge = card.querySelector('[data-bc-reunion-badge]');
            if (unreadLinks.length > 0) {
                /* Gently nudge the unread perspective first while keeping Reunion unlocked! */
                if (contLink) contLink.classList.remove('is-nudged');
                unreadLinks[0].classList.add('is-nudged');
                var firstBadge = unreadLinks[0].querySelector('[data-bc-persp-badge]');
                if (firstBadge) firstBadge.textContent = 'Recommended Next • Unread Perspective';
            } else if (contBadge) {
                contBadge.textContent = 'All Perspectives Read • Recommended Next';
            }
        });
    </script>
<?php endif;
$decisionSpreadHtml = trim((string)ob_get_clean());
?>

<div class="bc-reader-window" id="bc-reader-window">
    <!-- 1. WHISPER-QUIET AUTO-HIDING TOP BAR -->
    <header class="bc-reader-topbar" aria-label="Book window controls">
        <div class="bc-topbar-group">
            <a href="/<?= rsBooksV2Esc($seriesSlug) ?>" class="bc-btn bc-btn-ghost" title="Back to Book Overview">
                ← Library
            </a>
            <button type="button" class="bc-btn bc-btn-ghost" data-bc-toggle-contents="1" title="Chapters, Artwork &amp; Story Map ([)" aria-label="Chapters, Artwork, and Story Map">
                <i class="ph ph-list-bullets" aria-hidden="true"></i>
                <span class="bc-hide-mobile">Contents</span>
            </button>
            <span class="bc-topbar-book-title"><?= rsBooksV2Esc($seriesTitle) ?></span>
        </div>

        <div class="bc-topbar-group">
            <?php if (!empty($backstageSlugs)): ?>
                <button type="button" class="bc-btn bc-btn-ghost" data-bc-open-backstage="<?= rsBooksV2Esc($backstageSlugs[0]) ?>" title="Open behind-the-scenes Backstage dossier side by side" aria-label="Open behind-the-scenes Backstage dossier">
                    <i class="ph ph-files" aria-hidden="true"></i>
                    <span class="bc-hide-mobile">Backstage</span>
                </button>
            <?php endif; ?>
            <button type="button" class="bc-btn bc-btn-ghost" data-bc-action="search" title="Spoiler-Safe Search in Book (Ctrl+F / ⌘F)" aria-label="Search in this book">
                <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
            </button>
            <button type="button" class="bc-btn bc-btn-ghost" data-bc-action="notes" title="My Notes &amp; Highlights" aria-label="Notes and highlights">
                <i class="ph ph-highlighter-circle" aria-hidden="true"></i>
            </button>
            <button type="button" class="bc-btn bc-btn-ghost" data-bc-action="bookmark" title="Save a bookmark on this page" aria-label="Save a bookmark on this page">
                <i class="ph ph-bookmark-simple" aria-hidden="true"></i>
                <span class="bc-hide-mobile" data-bc-bm-label>Bookmark</span>
            </button>
            <button type="button" class="bc-btn bc-btn-ghost" data-bc-action="readaloud" title="Listen with Read Aloud" aria-label="Listen with Read Aloud">
                <i class="ph ph-speaker-high" aria-hidden="true"></i>
            </button>
            <button type="button" class="bc-btn" id="bc-aa-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="bc-aa-popover" title="Text Size, Font &amp; Paper Color" aria-label="Text size, typeface, and paper color">
                <strong>Aa</strong>
            </button>
            <button type="button" class="bc-btn bc-btn-ghost bc-hide-mobile" data-bc-action="new-window" title="Open this book in a separate window" aria-label="Open this book in a separate window">
                ↗
            </button>
        </div>
    </header>

    <!-- LIVE ANCHORED `Aa` READING COMFORT POPOVER (Updates Live Page Underneath!) -->
    <div id="bc-aa-popover" class="bc-aa-popover" role="dialog" aria-label="Reading Comfort and Appearance" hidden>
        <div class="bc-aa-section">
            <span class="bc-aa-label">Paper Color</span>
            <div class="bc-theme-swatch-row">
                <button type="button" class="bc-theme-chip" data-theme-pick="light">Daylight</button>
                <button type="button" class="bc-theme-chip" data-theme-pick="sepia">Sepia</button>
                <button type="button" class="bc-theme-chip" data-theme-pick="dark-sepia">Warm Night</button>
                <button type="button" class="bc-theme-chip" data-theme-pick="dark">Midnight</button>
                <button type="button" class="bc-theme-chip" data-theme-pick="auto"><span>Auto</span></button>
                <button type="button" class="bc-theme-chip" data-theme-pick="sepia-system"><span>Sepia Auto</span></button>
            </div>
        </div>

        <div class="bc-aa-section">
            <span class="bc-aa-label">Text Size</span>
            <div class="bc-size-stepper">
                <button type="button" class="bc-btn" id="bc-font-dec" aria-label="Smaller text">A−</button>
                <strong id="bc-font-size-lbl" style="font-size:0.86rem;">100%</strong>
                <button type="button" class="bc-btn" id="bc-font-inc" aria-label="Larger text">A+</button>
            </div>
        </div>

        <div class="bc-aa-section">
            <span class="bc-aa-label">Typeface</span>
            <div class="bc-font-grid">
                <button type="button" class="bc-btn" data-font-pick="georgia">Georgia</button>
                <button type="button" class="bc-btn" data-font-pick="lora">Lora</button>
                <button type="button" class="bc-btn" data-font-pick="system">Clean Sans</button>
                <button type="button" class="bc-btn" data-font-pick="inter">Inter</button>
                <button type="button" class="bc-btn" data-font-pick="atkinson">Atkinson</button>
                <button type="button" class="bc-btn" data-font-pick="opendyslexic">OpenDyslexic</button>
            </div>
        </div>

        <div class="bc-aa-section">
            <span class="bc-aa-label">Page Layout</span>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.35rem;">
                <button type="button" class="bc-btn" data-flow-pick="two">Two Pages</button>
                <button type="button" class="bc-btn" data-flow-pick="one">One Page</button>
                <button type="button" class="bc-btn" data-flow-pick="scroll">Scroll</button>
            </div>
        </div>

        <div class="bc-aa-section" style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
            <div>
                <label class="bc-aa-label" for="bc-aa-lineheight">Line Spacing</label>
                <select id="bc-aa-lineheight" class="bc-select" style="width:100%;">
                    <option value="1.55">Compact</option>
                    <option value="1.78" selected>Comfortable</option>
                    <option value="2.0">Relaxed</option>
                </select>
            </div>
            <div>
                <label class="bc-aa-label" for="bc-aa-linefocus">Line Guide (L)</label>
                <select id="bc-aa-linefocus" class="bc-select" style="width:100%;">
                    <option value="off">Off</option>
                    <option value="narrow">1–2 Lines</option>
                    <option value="wide">Paragraph</option>
                </select>
            </div>
        </div>

        <div class="bc-aa-section" style="display:flex;flex-direction:column;gap:0.4rem;font-size:0.83rem;">
            <label style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" id="bc-aa-atmosphere" checked />
                <span>Chapter atmosphere colors</span>
            </label>
            <label style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" id="bc-aa-winddown" />
                <span>Evening Wind-Down (Warm Night after 7:30 PM)</span>
            </label>
        </div>
    </div>

    <!-- 2. SPLIT WORKSPACE: [LEFT CONTENTS DRAWER] | [BOOK PAPER STAGE] | [RIGHT STUDY DRAWER] -->
    <div class="bc-reader-split-body">
        <!-- Left Contents / Artwork / Story Map / Perspectives Drawer (`[`) -->
        <aside id="bc-contents-drawer" class="bc-contents-drawer" aria-label="Book Contents" hidden>
            <div class="bc-drawer-header">
                <strong style="font-size:0.9rem;color:var(--rs-heading);"><?= rsBooksV2Esc($seriesTitle) ?></strong>
                <button type="button" class="bc-btn bc-btn-ghost" data-bc-toggle-contents="1" aria-label="Close Contents">✕</button>
            </div>
            <div class="bc-segmented-tabs" role="tablist">
                <button type="button" class="bc-seg-tab is-active" role="tab" aria-selected="true" data-bc-contents-tab="chapters">Chapters</button>
                <button type="button" class="bc-seg-tab" role="tab" aria-selected="false" data-bc-contents-tab="artwork">Artwork</button>
                <?php if (!empty($seriesCrossroadsList)): ?>
                    <button type="button" class="bc-seg-tab" role="tab" aria-selected="false" data-bc-contents-tab="routes">Routes</button>
                <?php endif; ?>
                <?php if (!empty($perspectivesList)): ?>
                    <button type="button" class="bc-seg-tab" role="tab" aria-selected="false" data-bc-contents-tab="perspectives">Perspectives</button>
                <?php endif; ?>
            </div>

            <div class="bc-drawer-scroll" data-bc-contents-panel="chapters">
                <div class="bc-toc-controls">
                    <input type="search" id="bc-toc-filter" class="bc-input" placeholder="Filter chapters…" style="min-height:32px;font-size:0.82rem;padding:0.3rem 0.6rem;" aria-label="Filter chapters" />
                    <div style="display:flex;gap:0.65rem;font-size:0.76rem;">
                        <button type="button" class="bc-btn bc-btn-ghost" data-bc-toc-expand-all="1" style="min-height:24px;padding:0.1rem 0.35rem;font-size:0.76rem;">Expand All</button>
                        <button type="button" class="bc-btn bc-btn-ghost" data-bc-toc-collapse-all="1" style="min-height:24px;padding:0.1rem 0.35rem;font-size:0.76rem;">Collapse All</button>
                    </div>
                </div>

                <?php
                $tocErasForDrawer = is_array($effectiveTocEras ?? null) ? $effectiveTocEras : [];
                $singleEraOnly = count($tocErasForDrawer) === 1;
                foreach ($tocErasForDrawer as $eIdx => $eraNode):
                    $eraTitle = (string)($eraNode['era_title'] ?? ('Book ' . ($eIdx + 1)));
                    $eraChapters = is_array($eraNode['chapters'] ?? null) ? $eraNode['chapters'] : [];
                    $eraHasActive = $singleEraOnly;
                    foreach ($eraChapters as $chCheck) {
                        foreach (($chCheck['parts'] ?? []) as $ptCheck) {
                            $fpCheck = (string)($ptCheck['file_path'] ?? '');
                            if ($fpCheck === $actualFilePath) {
                                $eraHasActive = true;
                            }
                            /* Also auto-open the Book containing a currently open Attached Mini-Novel's separation point! */
                            if ($activePerspectiveGroup !== null && $fpCheck === (string)($activePerspectiveGroup['separation_part'] ?? '')) {
                                $eraHasActive = true;
                            }
                        }
                    }
                    $eraPanelId = 'bc-toc-era-' . $eIdx;
                ?>
                    <div class="bc-toc-era-group">
                        <button
                            type="button"
                            class="bc-toc-toggle"
                            data-bc-toc-toggle="1"
                            aria-expanded="<?= $eraHasActive ? 'true' : 'false' ?>"
                            aria-controls="<?= rsBooksV2Esc($eraPanelId) ?>"
                        >
                            <span><?= rsBooksV2Esc($eraTitle) ?></span>
                            <span style="display:inline-flex;align-items:center;gap:0.35rem;">
                                <span class="bc-toc-count-pill"><?= count($eraChapters) ?> ch</span>
                                <span class="bc-toc-chevron" aria-hidden="true">▸</span>
                            </span>
                        </button>
                        <div id="<?= rsBooksV2Esc($eraPanelId) ?>" class="bc-toc-children" <?= $eraHasActive ? '' : 'hidden' ?>>
                            <?php foreach ($eraChapters as $cIdx => $chapNode):
                                $chapTitle = (string)($chapNode['chap_title'] ?? ('Chapter ' . ($cIdx + 1)));
                                $chapParts = is_array($chapNode['parts'] ?? null) ? $chapNode['parts'] : [];
                                $chapFilePaths = array_map(static fn($x) => (string)($x['file_path'] ?? ''), $chapParts);
                                $chapHasActive = in_array($actualFilePath, $chapFilePaths, true);
                                $chapPanelId = "bc-toc-chap-{$eIdx}-{$cIdx}";
                            ?>
                                <?php if (count($chapParts) === 1): ?>
                                    <?php
                                    $onlyP = $chapParts[0];
                                    $isCurOnly = (($onlyP['file_path'] ?? '') === $actualFilePath);
                                    $onlyTitle = (string)($onlyP['part_title'] ?? '');
                                    ?>
                                    <a
                                        href="<?= rsBooksV2Esc($onlyP['url'] ?? '#') ?>"
                                        class="bc-sidebar-link <?= $isCurOnly ? 'is-active' : '' ?>"
                                        data-bc-toc-item="<?= rsBooksV2Esc($chapTitle . ' ' . $onlyTitle) ?>"
                                        <?= $isCurOnly ? 'aria-current="page"' : '' ?>
                                    >
                                        <span><?= rsBooksV2Esc($chapTitle) ?></span>
                                    </a>
                                <?php elseif (count($chapParts) > 1): ?>
                                    <div>
                                        <button
                                            type="button"
                                            class="bc-toc-toggle bc-toc-toggle--chapter <?= $chapHasActive ? 'has-active' : '' ?>"
                                            data-bc-toc-toggle="1"
                                            aria-expanded="<?= $chapHasActive ? 'true' : 'false' ?>"
                                            aria-controls="<?= rsBooksV2Esc($chapPanelId) ?>"
                                        >
                                            <span><?= rsBooksV2Esc($chapTitle) ?></span>
                                            <span style="display:inline-flex;align-items:center;gap:0.3rem;">
                                                <span class="bc-toc-count-pill"><?= count($chapParts) ?></span>
                                                <span class="bc-toc-chevron" aria-hidden="true">▸</span>
                                            </span>
                                        </button>
                                        <div id="<?= rsBooksV2Esc($chapPanelId) ?>" class="bc-toc-children" <?= $chapHasActive ? '' : 'hidden' ?>>
                                            <?php foreach ($chapParts as $p): ?>
                                                <?php $isCurrent = (($p['file_path'] ?? '') === $actualFilePath); ?>
                                                <a
                                                    href="<?= rsBooksV2Esc($p['url'] ?? '#') ?>"
                                                    class="bc-sidebar-link <?= $isCurrent ? 'is-active' : '' ?>"
                                                    data-bc-toc-item="<?= rsBooksV2Esc($chapTitle . ' ' . ($p['part_title'] ?? '')) ?>"
                                                    style="font-size:0.83rem;padding:0.42rem 0.6rem;"
                                                    <?= $isCurrent ? 'aria-current="page"' : '' ?>
                                                >
                                                    <span><?= rsBooksV2Esc($p['part_title'] ?? '') ?></span>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php
                                /* Inline Chronological Attached Mini-Novel Branch right after `separation_part`! */
                                foreach ($perspectivesList as $pGrpIdx => $ppGrp):
                                    $sepPart = (string)($ppGrp['separation_part'] ?? '');
                                    if ($sepPart === '' || !in_array($sepPart, $chapFilePaths, true)) continue;
                                    foreach (($ppGrp['tracks'] ?? []) as $tIdx => $trNode):
                                        if (empty($trNode['eras']) || !is_array($trNode['eras'])) continue;
                                        $miniParts = rsBooksV2FlattenParts($trNode['eras']);
                                        if (empty($miniParts)) continue;
                                        $miniActive = in_array($actualFilePath, array_map(static fn($m) => (string)($m['file_path'] ?? ''), $miniParts), true);
                                        $miniPanelId = "bc-toc-mini-{$pGrpIdx}-{$tIdx}";
                                ?>
                                    <div class="bc-toc-persp-branch">
                                        <button
                                            type="button"
                                            class="bc-toc-toggle bc-toc-toggle--chapter <?= $miniActive ? 'has-active' : '' ?>"
                                            data-bc-toc-toggle="1"
                                            aria-expanded="<?= $miniActive ? 'true' : 'false' ?>"
                                            aria-controls="<?= rsBooksV2Esc($miniPanelId) ?>"
                                        >
                                            <span>
                                                <small style="display:block;font-size:0.68rem;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:var(--rs-primary);">Attached Mini-Novel</small>
                                                <?= rsBooksV2Esc($trNode['label'] ?? ($trNode['short_label'] ?? 'Parallel Perspective')) ?>
                                            </span>
                                            <span style="display:inline-flex;align-items:center;gap:0.3rem;">
                                                <span class="bc-toc-count-pill"><?= count($miniParts) ?></span>
                                                <span class="bc-toc-chevron" aria-hidden="true">▸</span>
                                            </span>
                                        </button>
                                        <div id="<?= rsBooksV2Esc($miniPanelId) ?>" class="bc-toc-children" <?= $miniActive ? '' : 'hidden' ?>>
                                            <?php foreach ($miniParts as $mp): ?>
                                                <?php $isCurMini = (($mp['file_path'] ?? '') === $actualFilePath); ?>
                                                <a
                                                    href="<?= rsBooksV2Esc($mp['url'] ?? '#') ?>"
                                                    class="bc-sidebar-link <?= $isCurMini ? 'is-active' : '' ?>"
                                                    data-bc-toc-item="<?= rsBooksV2Esc(($trNode['label'] ?? '') . ' ' . ($mp['part_title'] ?? '')) ?>"
                                                    style="font-size:0.83rem;padding:0.42rem 0.6rem;"
                                                    <?= $isCurMini ? 'aria-current="page"' : '' ?>
                                                >
                                                    <span><?= rsBooksV2Esc($mp['part_title'] ?? '') ?></span>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php
                                    endforeach;
                                endforeach;
                                ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div style="margin-top:1.25rem;padding-top:0.85rem;border-top:1px solid var(--rs-border);font-size:0.74rem;line-height:1.5;color:var(--rs-text-muted);">
                    <strong>Work of Fiction Notice:</strong> All characters, bands, schools, agencies, venues, and events in this book are works of fiction.
                </div>
            </div>

            <div class="bc-drawer-scroll" data-bc-contents-panel="artwork" hidden>
                <?php foreach ($orderedParts as $p): if (empty($p['image'])) continue; ?>
                    <a href="<?= rsBooksV2Esc($p['url'] ?? '#') ?>" style="display:block;margin-bottom:0.85rem;text-decoration:none;color:var(--rs-text);">
                        <img src="<?= rsBooksV2Esc(rsBooksV2AssetUrl((string)$p['image'], $cdnBaseUrl, $basePath)) ?>" alt="<?= rsBooksV2Esc($p['image_alt'] ?? '') ?>" loading="lazy" style="width:100%;border-radius:8px;margin-bottom:0.25rem;" />
                        <div style="font-size:0.8rem;font-weight:600;"><?= rsBooksV2Esc($p['part_title'] ?? '') ?></div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($seriesCrossroadsList)): ?>
            <div class="bc-drawer-scroll" data-bc-contents-panel="routes" hidden>
                <a href="/<?= rsBooksV2Esc($seriesSlug) ?>/story-map" class="bc-btn bc-btn-primary" style="width:100%;margin-bottom:0.85rem;">Open Full Story Map</a>
                <?php foreach ($seriesCrossroadsList as $cx): ?>
                    <div style="margin-bottom:0.85rem;padding-bottom:0.75rem;border-bottom:1px solid var(--rs-border);">
                        <div style="font-size:0.74rem;font-weight:700;color:var(--rs-primary);">Signpost #<?= (int)($cx['signpost_num'] ?? 1) ?></div>
                        <div style="font-size:0.86rem;font-weight:600;margin-bottom:0.35rem;"><?= rsBooksV2Esc($cx['title'] ?? '') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($perspectivesList)): ?>
            <div class="bc-drawer-scroll" data-bc-contents-panel="perspectives" hidden>
                <?php foreach ($perspectivesList as $pp): ?>
                    <div style="font-size:0.82rem;font-weight:700;color:var(--rs-primary);margin-bottom:0.5rem;"><?= rsBooksV2Esc($pp['title'] ?? '') ?></div>
                    <?php foreach (($pp['tracks'] ?? []) as $tr): ?>
                        <a href="<?= rsBooksV2Esc($tr['entry_url'] ?? '#') ?>" class="bc-sidebar-link" style="margin-bottom:0.35rem;">
                            <span><?= rsBooksV2Esc($tr['short_label'] ?? ($tr['label'] ?? '')) ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </aside>

        <!-- Center Pure Book Book Paper Stage -->
        <section class="bc-book-stage" aria-label="Book page">
            <button type="button" class="bc-edge-tap-zone bc-edge-tap-prev" data-bc-action="prev-page" aria-label="Previous page">‹</button>
            <button type="button" class="bc-edge-tap-zone bc-edge-tap-next" data-bc-action="next-page" aria-label="Next page">›</button>

            <div class="bc-page-viewport" data-active-cols="2">
                <div class="bc-column-clip">
                    <div class="bc-column-track">
                        <article class="bc-prose">
                            <header class="bc-chapter-masthead">
                                <?php if ($activePerspectiveTrack !== null): ?>
                                    <div class="bc-chapter-kicker">Parallel Perspective • <?= rsBooksV2Esc($activePerspectiveTrack['short_label'] ?? '') ?></div>
                                <?php elseif ($chapterKicker !== ''): ?>
                                    <div class="bc-chapter-kicker"><?= rsBooksV2Esc($chapterKicker) ?></div>
                                <?php endif; ?>
                                <h1 class="bc-chapter-title"><?= rsBooksV2Esc($partTitle) ?></h1>
                                <?php if (!empty($datelineItems)): ?>
                                    <div class="bc-chapter-dateline">
                                        <?php foreach ($datelineItems as $dl): ?>
                                            <span><?= rsBooksV2Esc($dl) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($backstageSlugs) || !empty($transitSpecs)): ?>
                                    <div class="bc-companion-pills">
                                        <?php foreach ($backstageSlugs as $bsSlug): ?>
                                            <button type="button" class="bc-companion-pill" data-bc-open-backstage="<?= rsBooksV2Esc($bsSlug) ?>">
                                                <i class="ph ph-files" aria-hidden="true"></i>
                                                <span>Behind the Scenes: <?= rsBooksV2Esc(ucwords(str_replace('-', ' ', basename((string)$bsSlug)))) ?></span>
                                            </button>
                                        <?php endforeach; ?>
                                        <?php foreach ($transitSpecs as $trSpec): ?>
                                            <?php $trLabel = strtoupper(trim(explode('|', (string)$trSpec)[0] ?? 'Transit')); ?>
                                            <button type="button" class="bc-companion-pill" data-bc-open-transit="<?= rsBooksV2Esc($trSpec) ?>">
                                                <i class="ph ph-bus" aria-hidden="true"></i>
                                                <span>Pocket Timetable: <?= rsBooksV2Esc($trLabel) ?></span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </header>

                            <?php if (!empty($heroes)): ?>
                                <?php foreach ($heroes as $hero): ?>
                                    <figure class="bc-figure">
                                        <img src="<?= rsBooksV2Esc($hero['src']) ?>" alt="<?= rsBooksV2Esc($hero['alt']) ?>" class="bc-zoomable" />
                                        <?php if (!empty($hero['alt'])): ?>
                                            <figcaption><?= rsBooksV2Esc($hero['alt']) ?></figcaption>
                                        <?php endif; ?>
                                    </figure>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?= $proseHtml ?>
                        </article>
                    </div>
                </div>

                <!-- Dedicated Full-Page Final Spread for Story Crossroads & Parallel Perspectives -->
                <div id="bc-decision-spread" class="bc-decision-spread" hidden>
                    <?= $decisionSpreadHtml ?>
                </div>
            </div>
        </section>

        <!-- Right Generous Side-by-Side Companion Study Drawer (Backstage, Transit, Search, Notes) -->
        <aside id="bc-study-drawer" class="bc-study-drawer" aria-label="Companion Study Drawer" hidden>
            <div class="bc-drawer-header">
                <strong id="bc-study-title" style="font-size:0.92rem;color:var(--rs-heading);">Companion Study</strong>
                <button type="button" class="bc-btn bc-btn-ghost" data-bc-close-study="1" aria-label="Close Companion Study Drawer">Close ✕</button>
            </div>
            <div id="bc-study-body" class="bc-drawer-scroll"></div>
        </aside>
    </div>

    <!-- 3. TACTILE CHAPTER AUDIO & NOW PLAYING MINI-BAR & TELEPROMPTER (`autoplay: false`) -->
    <aside id="bc-audio-dock" class="bc-audio-dock" aria-label="Chapter Audio and Read Aloud" hidden></aside>

    <!-- 4. TAPPABLE BOOK-PAGE BOTTOM STATUS BAR & SCRUBBER -->
    <footer class="bc-reader-footer" aria-label="Reading progress">
        <button type="button" class="bc-btn bc-btn-ghost" data-bc-action="prev-page" style="min-height:28px;padding:0.2rem 0.55rem;font-size:0.78rem;">
            ← Prev
        </button>
        <div style="display:flex;align-items:center;gap:0.65rem;">
            <button type="button" id="bc-footer-status-btn" class="bc-status-cycle-btn" title="Tap to switch between Pages, Reading Time Left, and Percentage">
                Page 1 • 0%
            </button>
            <input type="range" id="bc-page-scrubber" class="bc-page-scrubber" min="0" max="1" value="0" aria-label="Scrub book pages in this chapter" />
        </div>
        <button type="button" class="bc-btn bc-btn-ghost" data-bc-action="next-page" style="min-height:28px;padding:0.2rem 0.55rem;font-size:0.78rem;">
            Next →
        </button>
    </footer>
</div>

<script>
    window.RS_BOOK_CONTEXT_V2 = <?= json_encode([
        'bookSlug'         => (string)$seriesSlug,
        'seriesTitle'      => $seriesTitle,
        'partTitle'        => $partTitle,
        'filePath'         => $actualFilePath,
        'partIndex'        => $currentPartIndex + 1,
        'partTotal'        => max(1, count($orderedParts)),
        'currentPartIndex' => $currentPartIndex,
        'wordCount'        => $wordCount,
        'prevUrl'          => $prevUrl,
        'nextUrl'          => $nextUrl,
        'narrativeTheme'   => (string)($fm['theme'] ?? ''),
        'cdnBaseUrl'       => $cdnBaseUrl,
        'audioTracks'      => $audioTracks,
        'flatParts'        => array_map(static fn($p) => [
            'part_title' => (string)($p['part_title'] ?? ''),
            'url'        => (string)($p['url'] ?? ''),
            'location'   => (string)($p['location'] ?? ''),
            'excerpt'    => (string)($p['excerpt'] ?? '')
        ], $orderedParts)
    ], JSON_UNESCAPED_SLASHES) ?>;
</script>
