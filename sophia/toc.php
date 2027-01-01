<?php
/*
 * =============================================================================
 * READ-ALONG TEACHING GUIDE: sophia/toc.php
 * =============================================================================
 * WHAT PAGE THIS FILE RENDERS:
 *     This sub-view renders the full Table of Contents for a single book series
 *     at `https://books.raggiesoft.com/<series>/toc` (for example, `/rachel/toc`
 *     or `/waystation/toc`).
 *
 * HOW IT CONNECTS TO `eleanor/isabel.php`, `sophia/sidebar.php`, & `sophia/oliver.php`:
 *     1. In `data/routes/<series>.json`, `/<series>/toc` maps to `'__TOC__'`.
 *     2. `eleanor/isabel.php` loads the book's `toc.json` into `$toc_manifest`
 *        AND runs the Multi-Crossroads Narrative Graph Resolver, walking from
 *        `'__root__'` through any saved Story Crossroads choices (stored in the
 *        `rs_cx_<series>` cookie) to produce:
 *          - `$tocWalkSteps`: Chronological segment-by-segment steps (`eras` +
 *            the `crossroads` signpost triggered right at the end of that segment!).
 *          - `$effectiveTocEras`: Merged Eras/Chapters/Parts along the active route.
 *          - `$activeCrossroadsChain`: Ordered history of Crossroads decisions made so far.
 *          - `$pendingFrontierCrossroads`: The next unchosen Crossroads waiting at the
 *            end ("frontier") of the current Table of Contents, if any!
 *     3. `sophia/sidebar.php` builds `$fileToUrl` (mapping `e001/c001/p001.md` to
 *        clean semantic URLs), and `sophia/oliver.php` renders this file inside
 *        `#stardust-reading-pane` via PHP output buffering (`ob_start()`).
 *
 * PROGRESSIVE "STORY FIRST, THEN INLINE SPLIT" ARCHITECTURE FOR CROSSROADS BOOKS:
 *     1. **Opening Story Section First**: The reader ALWAYS sees the opening
 *        chapters (`__root__` -> Era 1, Chapter 1, Part 1 & Part 2) expanded (`open`)
 *        right below the header so they can start reading immediately.
 *     2. **Proper First Split Immediately After Opening Section**: Right below the
 *        opening section's last scene (`Part 2` in *Waystation*, `Chapter 2` in
 *        *Cedar Run*), the very first Story Crossroads signpost renders inline in
 *        its exact chronological place—either as full selectable Option cards (stopping
 *        the TOC right there if unchosen!) or as an inline Active Route card with
 *        1-click route switchers before continuing into the next unlocked chapters.
 *     3. **Multi-Volume Spoiler Shield (`era_num >= 2`)**: If an early Crossroads
 *        choice unlocks chapters spanning into a later volume (`Book Two`, `era_num >= 2`)
 *        before the reader has reached Book Two, those later-volume chapters and
 *        signposts are tucked behind a spoiler-free "Book Two — Continues After Book One"
 *        disclosure so later-book twists (such as Vaeloria) are never given away early!
 *
 * 100-LEVEL HTML & JS CONCEPTS TO NOTICE HERE:
 *     - Why use `<span class="toc-era-heading">` instead of `<h2>` inside `<summary>`?
 *       Many screen readers strip heading semantics inside `<summary>` buttons, or
 *       announce awkward nested interactive controls. Styling a `<span>` keeps the
 *       accordion button announcement clean and predictable!
 *     - Notice `data-story-path`, `data-story-crossroads`, and `data-story-book` on
 *       Crossroads links: `reader.js` intercepts clicks in the DOM *capture* phase
 *       to write the updated `rs_cx_<book>` cookie *before* the SPA `fetch()` fires,
 *       so the PHP server immediately renders the newly chosen branch!
 * =============================================================================
 */

// Import shared manifest, Story Crossroads graph state, and routing globals from `isabel.php` & `sidebar.php`.
global $toc_manifest, $tocWalkSteps, $effectiveTocEras, $activeStoryPathId, $activeStoryPathObj, $activeCrossroadsChain, $activeCrossroadsChoices, $pendingFrontierCrossroads, $cdnBaseUrl, $seriesSlug, $fileToUrl, $routeData;

// Prepare top-of-page statistics, opening scene URL, and Story Crossroads state arrays with safe defaults.
$tocTotalIllustrations = (int)($toc_manifest['illustration_count'] ?? 0);
$tocWordStats = $toc_manifest['word_stats'] ?? [];
$tocStoryWords = (int)($tocWordStats['story_word_count'] ?? 0);
// Standard publishing trade-paperback estimate: ~275 words per printed page (`ceil()` rounds up).
$tocStoryPages = (int)($tocWordStats['estimated_story_pages'] ?? ($tocStoryWords > 0 ? ceil($tocStoryWords / 275) : 0));
$tocErasList = (isset($effectiveTocEras) && is_array($effectiveTocEras)) ? $effectiveTocEras : ($toc_manifest['eras'] ?? []);
$tocStepsList = (isset($tocWalkSteps) && is_array($tocWalkSteps)) ? $tocWalkSteps : [];
$tocActiveChain = (isset($activeCrossroadsChain) && is_array($activeCrossroadsChain)) ? $activeCrossroadsChain : [];
$tocAllCrossroads = is_array($toc_manifest['crossroads'] ?? null) ? $toc_manifest['crossroads'] : [];
$isCrossroadsToc = !empty($tocAllCrossroads) && !empty($tocStepsList);

// Resolve the opening story scene URL (`Era 1 -> Chapter 1 -> Part 1`) so readers can jump
// straight into the beginning of the book with one click!
$tocFirstPartHref = '';
$tocOpeningPart = $tocErasList[0]['chapters'][0]['parts'][0] ?? ($toc_manifest['eras'][0]['chapters'][0]['parts'][0] ?? null);
if (is_array($tocOpeningPart)) {
    $tocOpeningFp = (string)($tocOpeningPart['file_path'] ?? '');
    if ($tocOpeningFp !== '' && !empty($fileToUrl[$tocOpeningFp])) {
        $tocFirstPartHref = (string)$fileToUrl[$tocOpeningFp];
    } elseif (!empty($tocOpeningPart['url'])) {
        $rawTocOpenUrl = str_replace('/raggiesoft-books/books', '', (string)$tocOpeningPart['url']);
        $tocFirstPartHref = !empty($routeData[$rawTocOpenUrl])
            ? $rawTocOpenUrl
            : (string)preg_replace('#/part-1-[^/]+$#', '', $rawTocOpenUrl);
    }
}

// Helper closure rendering a list of Era accordions (`$erasSubset`) with consistent accessible markup.
$seenEraTitlesOnToc = [];
$renderTocEraCards = static function (array $erasSubset, bool $openFirstEraAndChapter) use (&$seenEraTitlesOnToc, &$fileToUrl): void {
    foreach ($erasSubset as $eIndex => $era):
        $eraIllusCount = (int)($era['illustration_count'] ?? 0);
        $eraWordCount = (int)($era['word_count'] ?? 0);
        $baseEraTitle = (string)($era['era_title'] ?? '');
        $displayEraTitle = isset($seenEraTitlesOnToc[$baseEraTitle])
            ? ($baseEraTitle . ' (Continued)')
            : $baseEraTitle;
        if ($baseEraTitle !== '') {
            $seenEraTitlesOnToc[$baseEraTitle] = true;
        }
        $openThisEra = ($openFirstEraAndChapter && $eIndex === 0);
    ?>
        <details class="toc-book"<?php echo $openThisEra ? ' open' : ''; ?> style="background: var(--rs-bg); border: 1px solid var(--rs-border); border-radius: 8px; overflow: hidden;">
            <!-- Native `<summary>` toggle header for the Era (uses `<span>` rather than `<h2>` inside `<summary>` to keep screen-reader heading trees clean) -->
            <summary style="padding: 1.5rem; cursor: pointer; list-style: none; display: flex; flex-direction: column; gap: 0.5rem; user-select: none;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                    <span class="toc-era-heading" style="margin: 0; font-size: 1.5rem; font-weight: 700; color: var(--rs-text);"><?php echo htmlspecialchars($displayEraTitle); ?></span>
                    <div style="display: inline-flex; align-items: center; gap: 0.65rem;">
                        <?php if ($eraWordCount > 0): ?>
                            <span style="font-size: 0.76rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 999px; background: var(--rs-surface); border: 1px solid var(--rs-border); color: var(--rs-text); opacity: 0.85; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                <?php echo number_format($eraWordCount); ?> words
                            </span>
                        <?php endif; ?>
                        <?php if ($eraIllusCount > 0): ?>
                            <span style="font-size: 0.78rem; font-weight: 600; padding: 0.2rem 0.55rem; border-radius: 999px; background: rgba(227, 178, 124, 0.16); color: var(--rs-primary); display: inline-flex; align-items: center; gap: 0.3rem; white-space: nowrap;">
                                <i class="ph ph-image" aria-hidden="true"></i>
                                <span><?php echo $eraIllusCount; ?></span>
                            </span>
                        <?php endif; ?>
                        <i class="ph ph-caret-down toc-caret" style="font-size: 1.25rem;"></i>
                    </div>
                </div>
                <?php if (!empty($era['era_description'])): ?>
                    <p style="margin: 0; font-size: 1rem; color: var(--rs-text-muted);"><?php echo htmlspecialchars($era['era_description']); ?></p>
                <?php endif; ?>
            </summary>

            <!-- Expanded Era Body: Direct Era Overview Link + Chapters List -->
            <?php $eraOverviewHref = !empty($era['era_url']) ? str_replace('/raggiesoft-books/books', '', (string)$era['era_url']) : ''; ?>
            <div class="toc-chapters" style="padding: 0 1.5rem 1.5rem 1.5rem; border-top: 1px solid var(--rs-border); background: var(--rs-surface);">
                <?php if ($eraOverviewHref !== ''): ?>
                    <div style="padding-top: 0.85rem; display: flex; justify-content: flex-end;">
                        <a href="<?php echo htmlspecialchars($eraOverviewHref); ?>" style="font-size: 0.84rem; font-weight: 700; color: var(--rs-primary); text-decoration: none;">
                            Open Era Overview: <?php echo htmlspecialchars($era['era_title']); ?> &rarr;
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($era['chapters'])): ?>
                    <?php foreach ($era['chapters'] as $cIndex => $chap):
                        $partList = !empty($chap['parts']) && is_array($chap['parts']) ? $chap['parts'] : [];
                        $partCount = count($partList);
                        $chapIllusCount = (int)($chap['illustration_count'] ?? 0);
                    ?>
                        <?php if ($partCount === 1):
                            // Smart single-part chapter collapse: render directly as a 1-click row
                            $singlePart = $partList[0];
                            $singleHref = $fileToUrl[$singlePart['file_path']] ?? ($singlePart['url'] ?? $singlePart['file_path']);
                            $rawChapTitle = html_entity_decode((string)($chap['chap_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            $rawPartTitle = html_entity_decode((string)($singlePart['part_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            $cleanPartSub = trim((string)preg_replace('/^Part\s+\d+\s*:\s*/i', '', $rawPartTitle));
                            $showPartSub = ($cleanPartSub !== '' && stripos($rawChapTitle, $cleanPartSub) === false && strcasecmp($cleanPartSub, 'Untitled Chapter') !== 0 && !preg_match('/^Part\s+\d+$/i', $cleanPartSub));
                            $singleHasImage = !empty($singlePart['image']) || !empty($singlePart['images']);
                            $singlePartWords = (int)($singlePart['word_count'] ?? 0);
                            $singlePartMins = (int)($singlePart['reading_minutes'] ?? ($singlePartWords > 0 ? max(1, ceil($singlePartWords / 250)) : 0));
                        ?>
                        <div class="toc-chapter toc-chapter-single" style="margin-top: 1rem; border-bottom: 1px dashed var(--rs-border);">
                            <a href="<?php echo htmlspecialchars($singleHref); ?>"
                               style="text-decoration: none; color: var(--rs-primary); font-size: 1.2rem; font-weight: 600; padding: 0.55rem 0; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; transition: opacity 0.2s;"
                               onmouseover="this.style.opacity='0.82'"
                               onmouseout="this.style.opacity='1'">
                                <span style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                    <i class="ph ph-file-text" aria-hidden="true"></i>
                                    <span><?php echo htmlspecialchars($rawChapTitle); ?></span>
                                    <?php if ($showPartSub): ?>
                                        <span style="font-weight: 500; font-size: 0.98rem; color: var(--rs-text-muted);">&mdash; <?php echo htmlspecialchars($cleanPartSub); ?></span>
                                    <?php endif; ?>
                                    <?php if ($singleHasImage): ?>
                                        <span title="Illustrated Scene" style="font-size: 0.75rem; font-weight: 600; padding: 0.12rem 0.45rem; border-radius: 999px; background: var(--rs-bg-alt); border: 1px solid var(--rs-border); color: var(--rs-primary); display: inline-flex; align-items: center; gap: 0.25rem;">
                                            <i class="ph ph-image" aria-hidden="true"></i>
                                            <span>Illustrated</span>
                                        </span>
                                    <?php endif; ?>
                                </span>
                                <span style="font-size: 0.78rem; font-weight: 600; color: var(--rs-text-muted); white-space: nowrap; display: inline-flex; align-items: center; gap: 0.45rem; font-variant-numeric: tabular-nums;">
                                    <?php if ($singlePartWords > 0): ?>
                                        <span><?php echo number_format($singlePartWords); ?>w &bull; <?php echo $singlePartMins; ?>m</span>
                                    <?php else: ?>
                                        <span>Read</span>
                                    <?php endif; ?>
                                    <i class="ph ph-arrow-right" aria-hidden="true"></i>
                                </span>
                            </a>
                        </div>
                        <?php else: ?>
                        <details class="toc-chapter"<?php echo ($openThisEra && $cIndex === 0) ? ' open' : ''; ?> style="margin-top: 1rem;">
                            <summary style="cursor: pointer; list-style: none; font-size: 1.2rem; font-weight: 600; padding: 0.5rem 0; border-bottom: 1px dashed var(--rs-border); display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                                <span style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                    <i class="ph ph-folder" aria-hidden="true"></i>
                                    <span><?php echo htmlspecialchars(html_entity_decode((string)($chap['chap_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?></span>
                                    <?php if ($chapIllusCount > 0): ?>
                                        <span title="<?php echo $chapIllusCount; ?> Illustrated <?php echo $chapIllusCount === 1 ? 'Scene' : 'Scenes'; ?>" style="font-size: 0.74rem; font-weight: 600; padding: 0.12rem 0.45rem; border-radius: 999px; background: rgba(227, 178, 124, 0.16); color: var(--rs-primary); display: inline-flex; align-items: center; gap: 0.25rem;">
                                            <i class="ph ph-image" aria-hidden="true"></i>
                                            <span><?php echo $chapIllusCount; ?></span>
                                        </span>
                                    <?php endif; ?>
                                </span>
                                <span style="font-size: 0.78rem; font-weight: 600; color: var(--rs-text-muted); white-space: nowrap;">
                                    <?php echo $partCount > 0 ? ((int)$partCount . ' Parts') : 'Coming Soon'; ?>
                                </span>
                            </summary>

                            <?php $chapOverviewHref = !empty($chap['chap_url']) ? str_replace('/raggiesoft-books/books', '', (string)$chap['chap_url']) : ''; ?>
                            <ul role="list" style="list-style: none; padding: 0.5rem 0 0 1.5rem; margin: 0; display: flex; flex-direction: column; gap: 0.75rem;">
                                <?php if ($chapOverviewHref !== ''): ?>
                                    <li>
                                        <a href="<?php echo htmlspecialchars($chapOverviewHref); ?>" style="font-size: 0.82rem; font-weight: 700; color: var(--rs-text-muted); text-decoration: underline; text-underline-offset: 3px;">
                                            Chapter Overview: <?php echo htmlspecialchars(html_entity_decode((string)($chap['chap_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?> &rarr;
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if (!empty($partList)): ?>
                                    <?php foreach ($partList as $part):
                                        $href = $fileToUrl[$part['file_path']] ?? ($part['url'] ?? $part['file_path']);
                                        $partHasImage = !empty($part['image']) || !empty($part['images']);
                                        $partWords = (int)($part['word_count'] ?? 0);
                                        $partMins = (int)($part['reading_minutes'] ?? ($partWords > 0 ? max(1, ceil($partWords / 250)) : 0));
                                    ?>
                                        <li>
                                            <a href="<?php echo htmlspecialchars($href); ?>" style="text-decoration: none; color: var(--rs-primary); display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                                                <span style="display: inline-flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                    <i class="ph ph-file-text" aria-hidden="true"></i>
                                                    <span><?php echo htmlspecialchars($part['part_title']); ?></span>
                                                    <?php if ($partHasImage): ?>
                                                        <span title="Illustrated Scene" style="font-size: 0.72rem; font-weight: 600; padding: 0.1rem 0.42rem; border-radius: 999px; background: var(--rs-bg-alt); border: 1px solid var(--rs-border); color: var(--rs-primary); display: inline-flex; align-items: center; gap: 0.22rem;">
                                                            <i class="ph ph-image" aria-hidden="true"></i>
                                                            <span>Illustrated</span>
                                                        </span>
                                                    <?php endif; ?>
                                                </span>
                                                <?php if ($partWords > 0): ?>
                                                    <span style="font-size: 0.74rem; font-weight: 600; color: var(--rs-text-muted); white-space: nowrap; font-variant-numeric: tabular-nums;">
                                                        <?php echo number_format($partWords); ?>w &bull; <?php echo $partMins; ?>m
                                                    </span>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li style="color: var(--rs-text-muted);">No parts available yet.</li>
                                <?php endif; ?>
                            </ul>
                        </details>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="margin-top: 1rem; color: var(--rs-text-muted);">No chapters available.</p>
                <?php endif; ?>
            </div>
        </details>
    <?php endforeach;
};

// Helper closure rendering a Story Crossroads signpost inline right after the segment that triggers it!
$cxDomAnchorAssigned = false;
$renderInlineCrossroadsCard = static function (array $cxDef, ?array $chosenOpt, int $signpostNum) use (&$cxDomAnchorAssigned, $cdnBaseUrl, $seriesSlug, $tocFirstPartHref): void {
    $cxId = (string)($cxDef['id'] ?? '');
    $optsList = is_array($cxDef['options'] ?? null) ? $cxDef['options'] : [];
    $dirs = (count($optsList) >= 3) ? 3 : 2;
    $logoUrl = rtrim($cdnBaseUrl, '/') . "/raggiesoft-books/images/logos/story-crossroads-logo-{$dirs}way-512.png";
    $anchorAttr = '';
    if (!$cxDomAnchorAssigned) {
        $anchorAttr = ' id="rs-toc-crossroads"';
        $cxDomAnchorAssigned = true;
    }

    if ($chosenOpt === null):
        // UNCHOSEN FRONTIER SIGNPOST: Rendered OPEN & prominent right below the preceding chapters!
    ?>
        <section<?php echo $anchorAttr; ?> class="rs-crossroads-section" aria-label="Story Crossroads Signpost <?php echo (int)$signpostNum; ?>" style="margin-top: 0.5rem;">
            <?php if ($signpostNum === 1 && $tocFirstPartHref !== ''): ?>
                <p style="margin: 0 0 1rem 0; padding: 0.75rem 1rem; border-radius: 8px; background: var(--rs-surface); border-left: 4px solid var(--rs-primary); font-size: 0.92rem; color: var(--rs-text);">
                    <strong>Start with the opening scenes above first!</strong> Read <a href="<?php echo htmlspecialchars($tocFirstPartHref); ?>" style="color: var(--rs-primary); font-weight: 700;">Part 1</a> through the end of this section, then choose how the story continues below.
                </p>
            <?php endif; ?>
            <div class="rs-crossroads-header">
                <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 0.5rem;">
                    <img src="<?php echo htmlspecialchars($logoUrl); ?>"
                         alt=""
                         aria-hidden="true"
                         width="52"
                         height="52"
                         loading="lazy"
                         style="width: 52px; height: 52px; border-radius: 12px; flex-shrink: 0; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22); border: 1px solid rgba(227, 178, 124, 0.45);">
                    <div class="rs-crossroads-kicker" style="margin-bottom: 0;">
                        <i class="ph-fill ph-signpost" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars((string)($cxDef['kicker'] ?? ('RaggieSoft Story Crossroads #' . $signpostNum))); ?></span>
                    </div>
                </div>
                <h2 class="rs-crossroads-title"><?php echo htmlspecialchars((string)($cxDef['title'] ?? 'Choose How the Story Continues')); ?></h2>
                <?php if (!empty($cxDef['prompt'])): ?>
                    <p class="rs-crossroads-prompt"><?php echo htmlspecialchars((string)$cxDef['prompt']); ?></p>
                <?php endif; ?>
                <?php if (!empty($cxDef['trigger_url'])): ?>
                    <p style="margin: 0.5rem 0 0; font-size: 0.9rem;">
                        <a href="<?php echo htmlspecialchars((string)$cxDef['trigger_url']); ?>" style="color: var(--rs-primary); font-weight: 700; text-decoration: underline; text-underline-offset: 3px;">
                            Read This Crossroads Scene First &rarr;
                        </a>
                    </p>
                <?php endif; ?>
            </div>
            <div class="rs-crossroads-grid">
                <?php foreach ($optsList as $cxOpt):
                    $optId = (string)($cxOpt['id'] ?? '');
                    $optLabel = (string)($cxOpt['label'] ?? '');
                    $optSub = (string)($cxOpt['subtitle'] ?? '');
                    $optImgRaw = (string)($cxOpt['image'] ?? '');
                    $optImg = $optImgRaw !== ''
                        ? ((strpos($optImgRaw, 'http') === 0) ? $optImgRaw : rtrim($cdnBaseUrl, '/') . '/' . ltrim($optImgRaw, '/'))
                        : '';
                ?>
                <article class="rs-crossroads-card">
                    <?php if ($optImg !== ''): ?>
                        <img src="<?php echo htmlspecialchars($optImg); ?>" alt="<?php echo htmlspecialchars($optLabel); ?>" class="rs-crossroads-card-img" loading="lazy">
                    <?php endif; ?>
                    <div class="rs-crossroads-card-body">
                        <h3 class="rs-crossroads-card-title"><?php echo htmlspecialchars($optLabel); ?></h3>
                        <?php if ($optSub !== ''): ?>
                            <p class="rs-crossroads-card-desc"><?php echo htmlspecialchars($optSub); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="rs-crossroads-card-footer">
                        <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/toc?cx=<?php echo rawurlencode($cxId); ?>&amp;path=<?php echo rawurlencode($optId); ?>"
                           data-story-path="<?php echo htmlspecialchars($optId); ?>"
                           data-story-crossroads="<?php echo htmlspecialchars($cxId); ?>"
                           data-story-book="<?php echo htmlspecialchars($seriesSlug); ?>"
                           class="rs-btn rs-btn-primary rs-crossroads-choose-btn">
                            <span>Show Chapters for This Path</span>
                            <i class="ph ph-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else:
        // DECIDED SIGNPOST INLINE IN STORY ORDER: Shows the reader's chosen option right after the trigger scene!
        $chosenOptId = (string)($chosenOpt['id'] ?? '');
    ?>
        <section<?php echo $anchorAttr; ?> class="rs-active-path-bar" aria-label="Story Crossroads #<?php echo (int)$signpostNum; ?> Decision" style="margin: 0.25rem 0;">
            <div class="rs-active-path-bar-main">
                <div class="rs-active-path-copy">
                    <span class="rs-crossroads-kicker">
                        <i class="ph-fill ph-signpost" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars((string)($cxDef['kicker'] ?? ('Story Crossroads #' . $signpostNum))); ?></span>
                    </span>
                    <div style="font-size: 0.92rem; font-weight: 700; color: var(--rs-text-muted); margin-top: 0.1rem;">
                        <?php echo htmlspecialchars((string)($cxDef['title'] ?? '')); ?>
                    </div>
                    <div class="rs-active-path-name" style="margin-top: 0.25rem;">
                        Chosen Route: <?php echo htmlspecialchars((string)($chosenOpt['label'] ?? '')); ?>
                    </div>
                    <?php if (!empty($chosenOpt['subtitle'])): ?>
                        <p class="rs-active-path-sub"><?php echo htmlspecialchars((string)$chosenOpt['subtitle']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="rs-active-path-actions">
                    <?php if (!empty($chosenOpt['entry_url'])): ?>
                        <a href="<?php echo htmlspecialchars((string)$chosenOpt['entry_url']); ?>" class="rs-btn rs-btn-primary">
                            <span>Open Route Start</span>
                            <i class="ph ph-arrow-right" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                    <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/toc?path=reset&amp;cx=<?php echo rawurlencode($cxId); ?>"
                       data-story-path="reset"
                       data-story-crossroads="<?php echo htmlspecialchars($cxId); ?>"
                       data-story-book="<?php echo htmlspecialchars($seriesSlug); ?>"
                       class="rs-btn">
                        <i class="ph ph-arrows-clockwise" aria-hidden="true"></i>
                        <span>Change Choice</span>
                    </a>
                </div>
            </div>
            <?php if (!empty($optsList)): ?>
            <div class="rs-active-path-switcher-pills">
                <?php foreach ($optsList as $cxOpt):
                    $cxOptId = (string)($cxOpt['id'] ?? '');
                    $isCurrentOpt = ($cxOptId === $chosenOptId);
                ?>
                    <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/toc?cx=<?php echo rawurlencode($cxId); ?>&amp;path=<?php echo rawurlencode($cxOptId); ?>"
                       data-story-path="<?php echo htmlspecialchars($cxOptId); ?>"
                       data-story-crossroads="<?php echo htmlspecialchars($cxId); ?>"
                       data-story-book="<?php echo htmlspecialchars($seriesSlug); ?>"
                       class="rs-path-pill<?php echo $isCurrentOpt ? ' is-active' : ''; ?>"
                       <?php if ($isCurrentOpt): ?>aria-current="true"<?php endif; ?>>
                        <i class="ph <?php echo $isCurrentOpt ? 'ph-check-circle' : 'ph-signpost'; ?>" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars((string)($cxOpt['label'] ?? '')); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    <?php endif;
};

// Partition Story Crossroads steps into Primary Volume (`era_num <= 1`) vs Spoiler-Shielded Later Volumes (`era_num >= 2`),
// UNLESS the reader has already made a Crossroads choice inside Volume 2+ or passed `?reveal_era=2`!
$primaryRenderQueue = [];
$shieldedRenderQueue = [];
$tocVisibleEras = [];
$hasChoiceInsideLaterVolume = !empty($_GET['reveal_era']);

if ($isCrossroadsToc) {
    foreach ($tocStepsList as $stCheck) {
        $stCheckCx = $stCheck['crossroads'] ?? null;
        $stCheckChosen = $stCheck['chosen_option'] ?? null;
        $stCheckTrigger = is_array($stCheckCx) ? (string)($stCheckCx['trigger_part'] ?? '') : '';
        if ($stCheckChosen !== null && preg_match('#(?:^|/)e(\d+)/#i', $stCheckTrigger, $em) && (int)$em[1] >= 2) {
            $hasChoiceInsideLaterVolume = true;
            break;
        }
    }

    $signpostCounter = 0;
    foreach ($tocStepsList as $stepIdx => $stepItem) {
        $stepEras = is_array($stepItem['eras'] ?? null) ? $stepItem['eras'] : [];
        $earlyEras = [];
        $laterEras = [];
        foreach ($stepEras as $sEra) {
            $sEraNum = (int)($sEra['era_num'] ?? 1);
            if (!$hasChoiceInsideLaterVolume && $sEraNum >= 2) {
                $laterEras[] = $sEra;
            } else {
                $earlyEras[] = $sEra;
                $tocVisibleEras[] = $sEra;
            }
        }
        if (!empty($earlyEras)) {
            $primaryRenderQueue[] = [
                'type'       => 'eras',
                'eras'       => $earlyEras,
                'open_first' => ($stepIdx === 0),
            ];
        }
        if (!empty($laterEras)) {
            $shieldedRenderQueue[] = [
                'type'       => 'eras',
                'eras'       => $laterEras,
                'open_first' => false,
            ];
        }
        if (!empty($stepItem['crossroads']) && is_array($stepItem['crossroads'])) {
            $signpostCounter++;
            $cxTrigger = (string)($stepItem['crossroads']['trigger_part'] ?? '');
            $cxTriggerIsLater = (preg_match('#(?:^|/)e(\d+)/#i', $cxTrigger, $cxm) && (int)$cxm[1] >= 2);
            $isLaterVolumeCx = (!$hasChoiceInsideLaterVolume && (!empty($laterEras) || $cxTriggerIsLater));
            $cxRenderEntry = [
                'type'          => 'crossroads',
                'crossroads'    => $stepItem['crossroads'],
                'chosen_option' => $stepItem['chosen_option'] ?? null,
                'signpost_num'  => $signpostCounter,
            ];
            if ($isLaterVolumeCx) {
                $shieldedRenderQueue[] = $cxRenderEntry;
            } else {
                $primaryRenderQueue[] = $cxRenderEntry;
            }
        }
    }
} else {
    $tocVisibleEras = $tocErasList;
}

// Compute illustration count strictly for currently unlocked visible chapters on Crossroads TOCs so even the badge doesn't leak later volumes!
$tocVisibleIllusCount = 0;
foreach ($tocVisibleEras as $vEra) {
    $tocVisibleIllusCount += (int)($vEra['illustration_count'] ?? 0);
}
$effectiveTocIllusBadge = $isCrossroadsToc ? $tocVisibleIllusCount : $tocTotalIllustrations;

// =============================================================================
// BOOK-UPDATED RELOCATED / REMOVED CHAPTER BANNER RESOLVER (`?updated=1`)
// =============================================================================
// Whenever a reader opens an older saved reading position, bookmark, or chapter
// link whose path changed after an editorial update (e.g. splitting a book into
// multiple volumes or reorganizing chapters), `eleanor/isabel.php` routes them
// here (`/<series>/toc?updated=1&from=...`). We check whether the chapter moved
// to a new location in `toc.json` so we can offer a 1-click jump button right
// inside the dismissible banner (Option 3 when title is known; Option 1 fallback).
$showBookUpdatedBanner = (isset($_GET['updated']) && (string)$_GET['updated'] === '1');
$updatedFromPath = trim((string)($_GET['from'] ?? ''));
$updatedPrevTitle = trim((string)($_GET['prev_title'] ?? ''));
$updatedRelocatedMatch = null;

if ($showBookUpdatedBanner) {
    $normChapterKey = static function (string $raw): string {
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $stripped = (string)preg_replace('/^(?:book|episode|era|chapter|part|scene)\s+\d+\s*[:\-–—]\s*/iu', '', trim($decoded));
        $alnum = (string)preg_replace('/[^a-z0-9]+/i', ' ', strtolower($stripped));
        return trim($alnum);
    };

    $extractUrlTailSlug = static function (string $urlOrPath): string {
        $clean = trim((string)parse_url($urlOrPath, PHP_URL_PATH), '/');
        if ($clean === '') {
            return '';
        }
        $segs = explode('/', $clean);
        $last = (string)preg_replace('/\.md$/i', '', (string)end($segs));
        if (preg_match('/^[epsc]\d{3}$/i', $last)) {
            return '';
        }
        $stripped = (string)preg_replace('/^(?:part|chapter|book|scene)-\d+-/i', '', $last);
        return strlen($stripped) >= 5 ? strtolower($stripped) : '';
    };

    // Index all currently valid parts across active eras, Crossroads branches, and Parallel Perspectives mini-novels.
    $allCurrentTocParts = [];
    $seenTocPartPaths = [];
    $collectErasForLookup = static function (array $erasInput, string $prefix = '') use (&$allCurrentTocParts, &$seenTocPartPaths, &$fileToUrl): void {
        foreach ($erasInput as $eItem) {
            $eName = trim((string)($eItem['era_title'] ?? ''));
            foreach (($eItem['chapters'] ?? []) as $cItem) {
                $cName = trim((string)($cItem['chap_title'] ?? ''));
                $locTokens = array_values(array_filter([$prefix, $eName, $cName], static fn($s) => $s !== ''));
                $locLabel = implode(' • ', $locTokens);
                foreach (($cItem['parts'] ?? []) as $pItem) {
                    $fp = (string)($pItem['file_path'] ?? '');
                    if ($fp === '' || isset($seenTocPartPaths[$fp])) {
                        continue;
                    }
                    $seenTocPartPaths[$fp] = true;
                    $href = (string)($fileToUrl[$fp] ?? ($pItem['url'] ?? ''));
                    if (str_starts_with($href, '/raggiesoft-books/books')) {
                        $href = substr($href, strlen('/raggiesoft-books/books'));
                    }
                    $pTitle = trim(html_entity_decode((string)($pItem['part_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $allCurrentTocParts[] = [
                        'file_path' => $fp,
                        'url'       => $href,
                        'title'     => $pTitle !== '' ? $pTitle : $cName,
                        'location'  => $locLabel,
                    ];
                }
            }
        }
    };

    $collectErasForLookup($tocErasList);
    if (is_array($toc_manifest['eras'] ?? null)) {
        $collectErasForLookup($toc_manifest['eras']);
    }
    if (is_array($toc_manifest['trunk_eras'] ?? null)) {
        $collectErasForLookup($toc_manifest['trunk_eras']);
    }
    foreach (($toc_manifest['segments'] ?? []) as $segObj) {
        if (is_array($segObj['eras'] ?? null)) {
            $collectErasForLookup($segObj['eras']);
        }
    }
    foreach (($toc_manifest['paths'] ?? []) as $pathObj) {
        if (is_array($pathObj['eras'] ?? null)) {
            $collectErasForLookup($pathObj['eras']);
        }
    }
    foreach (($toc_manifest['perspectives'] ?? []) as $ppGrp) {
        foreach (($ppGrp['tracks'] ?? []) as $ppTr) {
            if (is_array($ppTr['eras'] ?? null)) {
                $trName = trim((string)($ppTr['short_label'] ?? ($ppTr['label'] ?? '')));
                $collectErasForLookup($ppTr['eras'], $trName);
            }
        }
    }

    $wantTitleKey = $normChapterKey($updatedPrevTitle);
    if (strlen($wantTitleKey) >= 4) {
        foreach ($allCurrentTocParts as $cand) {
            if ($normChapterKey($cand['title']) === $wantTitleKey && $cand['url'] !== '') {
                $updatedRelocatedMatch = $cand;
                break;
            }
        }
    }
    if ($updatedRelocatedMatch === null && $updatedFromPath !== '') {
        $wantSlug = $extractUrlTailSlug($updatedFromPath);
        if ($wantSlug !== '') {
            $wantWords = str_replace('-', ' ', $wantSlug);
            foreach ($allCurrentTocParts as $cand) {
                if (
                    ($extractUrlTailSlug($cand['url']) === $wantSlug || $normChapterKey($cand['title']) === $wantWords)
                    && $cand['url'] !== ''
                ) {
                    $updatedRelocatedMatch = $cand;
                    break;
                }
            }
        }
    }
}
?>
<div class="book-page<?php echo $isCrossroadsToc ? ' rs-crossroads-toc-page' : ''; ?>" style="max-width: <?php echo $isCrossroadsToc ? '1220px' : '960px'; ?>; margin: 0 auto;">
    <?php if ($showBookUpdatedBanner):
        $hasPrevTitle = ($updatedPrevTitle !== '');
        $bannerHeading = $hasPrevTitle ? 'This Book Was Recently Updated' : 'This Book Has Been Updated';
        $bannerBody = $hasPrevTitle
            ? ('Since your last visit, this book was updated, so “' . $updatedPrevTitle . '” may have been relocated or removed. Please use the Table of Contents below to find your place.')
            : "This book's chapters were recently updated, so the chapter you were reading may have been relocated or removed. Please choose a chapter from the Table of Contents below to continue reading.";
    ?>
    <!-- DISMISSIBLE BOOK-UPDATED BANNER (Option 3 when chapter title is known; Option 1 fallback; + Relocated Chapter Jump Link) -->
    <section id="rs-book-updated-banner"
             data-book-updated-banner="1"
             data-book-slug="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
             data-from-path="<?php echo htmlspecialchars($updatedFromPath); ?>"
             data-has-server-title="<?php echo $hasPrevTitle ? '1' : '0'; ?>"
             role="region"
             aria-label="Book update notice"
             style="margin-bottom: 1.35rem; padding: 1.05rem 1.2rem; border-radius: 12px; background: var(--rs-surface); border: 1px solid var(--rs-primary); box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08); display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;">
        <div style="display: flex; align-items: flex-start; gap: 0.85rem; flex: 1; min-width: 0;">
            <i class="ph-fill ph-book-bookmark" aria-hidden="true" style="font-size: 1.45rem; color: var(--rs-primary); margin-top: 0.12rem; flex-shrink: 0;"></i>
            <div style="flex: 1; min-width: 0;">
                <h2 data-updated-heading style="margin: 0 0 0.3rem 0; font-size: 1.08rem; font-weight: 700; color: var(--rs-text);">
                    <?php echo htmlspecialchars($bannerHeading); ?>
                </h2>
                <p data-updated-body style="margin: 0; font-size: 0.94rem; line-height: 1.55; color: var(--rs-text-muted);">
                    <?php echo htmlspecialchars($bannerBody); ?>
                </p>
                <div data-updated-relocated-wrap style="margin-top: 0.75rem; display: <?php echo $updatedRelocatedMatch !== null ? 'flex' : 'none'; ?>; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
                    <a data-updated-relocated-link
                       href="<?php echo htmlspecialchars((string)($updatedRelocatedMatch['url'] ?? '#')); ?>"
                       class="rs-btn rs-btn-primary"
                       style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700; font-size: 0.88rem; padding: 0.45rem 0.9rem;">
                        <span data-updated-relocated-label><?php echo $updatedRelocatedMatch !== null ? ('Go to “' . htmlspecialchars($updatedRelocatedMatch['title']) . '”') : 'Go to Relocated Chapter'; ?></span>
                        <i class="ph-bold ph-arrow-right" aria-hidden="true"></i>
                    </a>
                    <span data-updated-relocated-loc style="font-size: 0.82rem; font-weight: 600; color: var(--rs-text-muted);">
                        <?php echo (!empty($updatedRelocatedMatch['location'])) ? ('Moved to ' . htmlspecialchars($updatedRelocatedMatch['location'])) : ''; ?>
                    </span>
                </div>
            </div>
        </div>
        <button type="button"
                data-dismiss-book-updated
                aria-label="Dismiss book update notice"
                title="Dismiss notice"
                style="background: transparent; border: 1px solid var(--rs-border); color: var(--rs-text-muted); border-radius: 8px; min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">
            <i class="ph-bold ph-x" aria-hidden="true" style="font-size: 1.05rem;"></i>
        </button>
    </section>
    <?php endif; ?>
    <!-- SECTION 1: TOC HEADER, START READING CTA, WORD/PAGE TELEMETRY, & SECONDARY LINKS -->
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 2px solid var(--rs-border); padding-bottom: 1rem;">
        <div>
            <h1 style="margin: 0; color: var(--rs-primary);">Table of Contents</h1>
            <?php if ($tocStoryWords > 0 && !$isCrossroadsToc): ?>
                <div style="font-size: 0.85rem; font-weight: 600; color: var(--rs-text-muted); margin-top: 0.25rem; font-variant-numeric: tabular-nums;">
                    <?php echo number_format($tocStoryWords); ?> story words &bull; ~<?php echo number_format($tocStoryPages); ?> print pages &bull; <a href="/stats" style="color: var(--rs-primary); text-decoration: none; font-weight: 700;">Library Scale Stats &rarr;</a>
                </div>
            <?php elseif ($isCrossroadsToc): ?>
                <div style="font-size: 0.85rem; font-weight: 600; color: var(--rs-text-muted); margin-top: 0.25rem;">
                    Interactive Story Crossroads Edition &bull; Chapters unlock progressively as you read and choose your path
                </div>
            <?php endif; ?>
        </div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem;">
            <?php if ($tocFirstPartHref !== ''): ?>
                <a href="<?php echo htmlspecialchars($tocFirstPartHref); ?>" class="rs-btn rs-btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 700; padding: 0.55rem 1.05rem;">
                    <i class="ph-fill ph-play-circle" aria-hidden="true"></i>
                    <span>Start Reading</span>
                </a>
            <?php endif; ?>
            <?php if (!empty($tocActiveChain)): ?>
                <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/toc?path=reset"
                   data-story-path="reset"
                   data-story-book="<?php echo htmlspecialchars($seriesSlug); ?>"
                   class="rs-btn"
                   title="Clear saved Story Crossroads choices and view the fresh opening Table of Contents"
                   style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 600; padding: 0.55rem 0.95rem;">
                    <i class="ph ph-arrows-counter-clockwise" aria-hidden="true"></i>
                    <span>Reset Story Choices</span>
                </a>
            <?php endif; ?>
            <button type="button"
                    class="rs-btn"
                    data-rs-save-offline="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
                    data-rs-book-title="<?php echo htmlspecialchars((string)($toc_manifest['series_title'] ?? $seriesSlug)); ?>"
                    style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 600; padding: 0.55rem 0.95rem;">
                <i class="ph ph-cloud-arrow-down" aria-hidden="true"></i>
                <span data-rs-offline-label>Save Offline</span>
            </button>
            <button type="button"
                    class="rs-btn"
                    data-rs-open-inbook-search="true"
                    style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 600; padding: 0.55rem 0.95rem;">
                <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                <span>Search This Book</span>
            </button>
            <?php if (!$isCrossroadsToc): ?>
                <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/illustrations" class="rs-btn" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; padding: 0.55rem 1rem;">
                    <i class="ph ph-images" aria-hidden="true"></i>
                    <span>Table of Illustrations<?php echo $tocTotalIllustrations > 0 ? ' (' . $tocTotalIllustrations . ')' : ''; ?></span>
                </a>
            <?php endif; ?>
            <?php if (!empty($tocAllCrossroads)): ?>
                <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/story-map" class="rs-btn" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; padding: 0.55rem 1rem;">
                    <i class="ph ph-git-fork" aria-hidden="true"></i>
                    <span>Full Story Map</span>
                </a>
            <?php endif; ?>
        </div>
        <div data-rs-offline-status="<?php echo htmlspecialchars((string)$seriesSlug); ?>" aria-live="polite" style="display: none; width: 100%; font-size: 0.84rem; font-weight: 600; color: var(--rs-primary);"></div>
    </div>

    <?php if ($isCrossroadsToc): ?>
        <!-- SECTION 2 (STORY CROSSROADS PROGRESSIVE TIMELINE):
             Shows the Opening Story Section first, followed immediately by Split 1 right after Part 2! -->
        <div class="toc-accordion" style="display: flex; flex-direction: column; gap: 1.1rem;">
            <?php foreach ($primaryRenderQueue as $qEntry): ?>
                <?php if ($qEntry['type'] === 'eras'): ?>
                    <?php $renderTocEraCards($qEntry['eras'], (bool)$qEntry['open_first']); ?>
                <?php elseif ($qEntry['type'] === 'crossroads'): ?>
                    <?php $renderInlineCrossroadsCard($qEntry['crossroads'], $qEntry['chosen_option'], (int)$qEntry['signpost_num']); ?>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if (!empty($shieldedRenderQueue)): ?>
                <!-- SPOILER SHIELD FOR VOLUME 2+ (`era_num >= 2`):
                     Prevents early-branch choices in Volume 1 from giving away Volume 2's setting or twists before finishing Volume 1! -->
                <details id="rs-toc-later-volume-shield" data-book-slug="<?php echo htmlspecialchars((string)$seriesSlug); ?>" style="margin-top: 0.5rem; background: var(--rs-bg); border: 1px dashed var(--rs-border); border-radius: 10px; overflow: hidden;">
                    <summary style="padding: 1.15rem 1.4rem; cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 1rem; user-select: none; background: var(--rs-surface);">
                        <span style="display: inline-flex; align-items: center; gap: 0.65rem; font-size: 1.02rem; font-weight: 700; color: var(--rs-text);">
                            <i class="ph ph-eye-slash" aria-hidden="true" style="color: var(--rs-primary); font-size: 1.2rem;"></i>
                            <span>Next Volume &mdash; Continues After Finishing Book One (Spoiler Shield)</span>
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.84rem; font-weight: 600; color: var(--rs-primary); white-space: nowrap;">
                            <span>Reveal Next Volume</span>
                            <i class="ph ph-caret-down toc-caret" aria-hidden="true" style="font-size: 1.1rem;"></i>
                        </span>
                    </summary>
                    <div style="padding: 1.25rem; border-top: 1px solid var(--rs-border); display: flex; flex-direction: column; gap: 1.1rem;">
                        <?php foreach ($shieldedRenderQueue as $sqEntry): ?>
                            <?php if ($sqEntry['type'] === 'eras'): ?>
                                <?php $renderTocEraCards($sqEntry['eras'], false); ?>
                            <?php elseif ($sqEntry['type'] === 'crossroads'): ?>
                                <?php $renderInlineCrossroadsCard($sqEntry['crossroads'], $sqEntry['chosen_option'], (int)$sqEntry['signpost_num']); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </details>
                <script>
                (function () {
                    try {
                        var shield = document.getElementById('rs-toc-later-volume-shield');
                        if (!shield) return;
                        var slug = shield.getAttribute('data-book-slug') || '';
                        var lastRead = localStorage.getItem('rs-last-read') || '';
                        if (slug && lastRead.indexOf('/' + slug + '/book-two-') === 0) {
                            shield.open = true;
                        }
                    } catch (e) {}
                })();
                </script>
            <?php endif; ?>
        </div>

        <!-- SECTION 3: STORY CROSSROADS VIEW MODE FOOTER BAR -->
        <nav aria-label="Table of Contents View Mode" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1.1rem; margin-top: 1.25rem; border-radius: 10px; background: var(--rs-surface); border: 1px solid var(--rs-border);">
            <div style="font-size: 0.9rem; color: var(--rs-text-muted); line-height: 1.45;">
                <strong style="color: var(--rs-text);">Story Crossroads Edition:</strong> Chapters unlock along your route without spoiling what comes later.
            </div>
            <div style="display: inline-flex; flex-wrap: wrap; gap: 0.45rem;">
                <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/toc" aria-current="page" class="rs-path-pill is-active" style="text-decoration: none;">
                    <i class="ph ph-check-circle" aria-hidden="true"></i>
                    <span>Progressive TOC</span>
                </a>
                <?php if (!empty($tocActiveChain)): ?>
                    <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/toc?path=reset"
                       data-story-path="reset"
                       data-story-book="<?php echo htmlspecialchars($seriesSlug); ?>"
                       class="rs-path-pill"
                       style="text-decoration: none;">
                        <i class="ph ph-arrows-counter-clockwise" aria-hidden="true"></i>
                        <span>Reset Choices</span>
                    </a>
                <?php endif; ?>
                <a href="/<?php echo htmlspecialchars($seriesSlug); ?>/story-map" class="rs-path-pill" style="text-decoration: none;">
                    <i class="ph ph-git-fork" aria-hidden="true"></i>
                    <span>Full Story Map (All Branches)</span>
                </a>
            </div>
        </nav>

        <?php if ($effectiveTocIllusBadge > 0): ?>
            <!-- SECTION 4: SPOILER-SAFE EMBEDDED ILLUSTRATIONS FOR UNLOCKED CHAPTERS ONLY -->
            <details style="margin-top: 1.25rem; background: var(--rs-bg); border: 1px solid var(--rs-border); border-radius: 8px; overflow: hidden;">
                <summary style="padding: 1.15rem 1.5rem; cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 1rem; user-select: none; background: rgba(227, 178, 124, 0.08);">
                    <span style="display: inline-flex; align-items: center; gap: 0.65rem; font-size: 1.15rem; font-weight: 700; color: var(--rs-primary);">
                        <i class="ph ph-images" aria-hidden="true" style="font-size: 1.35rem;"></i>
                        <span>Unlocked Scene Illustrations (<?php echo $effectiveTocIllusBadge; ?>)</span>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 600; color: var(--rs-text-muted);">
                        <span>Browse Unlocked Artwork</span>
                        <i class="ph ph-caret-down toc-caret" style="font-size: 1.15rem;"></i>
                    </span>
                </summary>
                <div style="padding: 0 1.25rem 1.25rem 1.25rem; border-top: 1px solid var(--rs-border);">
                    <?php
                    $illustrationsTocMode = 'embedded';
                    require __DIR__ . '/../includes/components/illustrations-toc.php';
                    ?>
                </div>
            </details>
        <?php endif; ?>

        <style>
            details > summary::-webkit-details-marker { display: none; }
            details[open] > summary .toc-caret { transform: rotate(180deg); }
            .toc-caret { transition: transform 0.2s ease; }
        </style>

    <?php elseif (!empty($tocErasList)): ?>
        <!-- LINEAR NOVEL MULTI-LEVEL ERA -> CHAPTER -> PART ACCORDION -->
        <div class="toc-accordion" style="display: flex; flex-direction: column; gap: 1rem;">
            <?php $renderTocEraCards($tocErasList, true); ?>
        </div>

        <?php
        // Render attached Parallel Perspectives Mini-Novel chapters right on `/<series>/toc` so readers
        // can browse and open any Part of the companion mini-novel in 1 click anytime!
        $tocPerspectivesGroups = is_array($toc_manifest['perspectives'] ?? null) ? $toc_manifest['perspectives'] : [];
        if (!empty($tocPerspectivesGroups)):
            $tocPpLogo = !empty($toc_manifest['parallel_perspectives_logo'])
                ? rtrim((string)$cdnBaseUrl, '/') . '/' . ltrim((string)$toc_manifest['parallel_perspectives_logo'], '/')
                : rtrim((string)$cdnBaseUrl, '/') . '/raggiesoft-books/images/logos/parallel-perspectives-logo-2way-512.png';
        ?>
        <section id="rs-toc-parallel-perspectives" class="rs-crossroads-section" aria-label="Attached Parallel Perspectives Mini-Novels" style="margin-top: 1.5rem;">
            <?php foreach ($tocPerspectivesGroups as $tPg):
                $tMiniCover2x3 = !empty($tPg['mini_novel_cover_2x3'])
                    ? rtrim((string)$cdnBaseUrl, '/') . '/' . ltrim((string)$tPg['mini_novel_cover_2x3'], '/')
                    : '';
                $tMiniEntryHref = '';
                foreach (($tPg['tracks'] ?? []) as $scanTr) {
                    if (($scanTr['source_type'] ?? '') === 'perspectives_dir') {
                        if ($tMiniCover2x3 === '' && !empty($scanTr['cover_2x3'])) {
                            $tMiniCover2x3 = rtrim((string)$cdnBaseUrl, '/') . '/' . ltrim((string)$scanTr['cover_2x3'], '/');
                        }
                        $tMiniEntryHref = (string)($scanTr['entry_url'] ?? '');
                        break;
                    }
                }
            ?>
                <div class="rs-crossroads-header" style="margin-bottom: 1rem; display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: flex-start;">
                    <?php if ($tMiniCover2x3 !== ''): ?>
                        <a href="<?php echo htmlspecialchars($tMiniEntryHref !== '' ? $tMiniEntryHref : '#rs-toc-parallel-perspectives'); ?>" style="flex-shrink: 0; display: block; border-radius: 10px; overflow: hidden; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.28); border: 1px solid rgba(227, 178, 124, 0.45);">
                            <img src="<?php echo htmlspecialchars($tMiniCover2x3); ?>"
                                 alt="<?php echo htmlspecialchars((string)($tPg['mini_novel_title'] ?? 'Attached Mini-Novel')); ?> Book Cover"
                                 width="112"
                                 height="168"
                                 loading="lazy"
                                 style="display: block; width: 112px; height: auto;">
                        </a>
                    <?php endif; ?>
                    <div style="flex: 1; min-width: 240px;">
                        <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 0.5rem;">
                            <img src="<?php echo htmlspecialchars($tocPpLogo); ?>" alt="" aria-hidden="true" width="48" height="48" loading="lazy" style="width: 48px; height: 48px; border-radius: 12px; flex-shrink: 0; border: 1px solid rgba(227, 178, 124, 0.45);">
                            <div class="rs-crossroads-kicker" style="margin-bottom: 0;">
                                <i class="ph-fill ph-arrows-split" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars((string)($tPg['kicker'] ?? 'RaggieSoft Parallel Perspectives')); ?> &bull; Attached Mini-Novel</span>
                            </div>
                        </div>
                        <h2 class="rs-crossroads-title"><?php echo htmlspecialchars((string)(!empty($tPg['mini_novel_title']) ? ($tPg['mini_novel_title'] . ' — ' . ($tPg['title'] ?? 'Parallel Perspectives')) : ($tPg['title'] ?? 'Parallel Perspectives'))); ?></h2>
                        <?php if (!empty($tPg['prompt'])): ?>
                            <p class="rs-crossroads-prompt"><?php echo htmlspecialchars((string)$tPg['prompt']); ?></p>
                        <?php endif; ?>
                        <p style="margin: 0.55rem 0 0; font-size: 0.88rem; color: var(--rs-text-muted);">
                            Splits after <a href="<?php echo htmlspecialchars((string)($tPg['separation_url'] ?? '#')); ?>" style="color: var(--rs-primary); font-weight: 700;"><?php echo htmlspecialchars((string)($tPg['separation_title'] ?? 'Separation Scene')); ?></a>
                            and reunites at <a href="<?php echo htmlspecialchars((string)($tPg['reunion_url'] ?? '#')); ?>" style="color: var(--rs-primary); font-weight: 700;"><?php echo htmlspecialchars((string)($tPg['reunion_part_title'] ?? 'Reunion Scene')); ?></a>.
                        </p>
                    </div>
                </div>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach (($tPg['tracks'] ?? []) as $tTr):
                        if (($tTr['source_type'] ?? '') === 'perspectives_dir' && !empty($tTr['eras']) && is_array($tTr['eras'])) {
                            $renderTocEraCards($tTr['eras'], true);
                        }
                    endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <?php if ($tocTotalIllustrations > 0): ?>
            <details style="margin-top: 1.25rem; background: var(--rs-bg); border: 1px solid var(--rs-border); border-radius: 8px; overflow: hidden;">
                <summary style="padding: 1.15rem 1.5rem; cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 1rem; user-select: none; background: rgba(227, 178, 124, 0.08);">
                    <span style="display: inline-flex; align-items: center; gap: 0.65rem; font-size: 1.15rem; font-weight: 700; color: var(--rs-primary);">
                        <i class="ph ph-images" aria-hidden="true" style="font-size: 1.35rem;"></i>
                        <span>Table of Illustrations &mdash; Visual Scene Index (<?php echo $tocTotalIllustrations; ?>)</span>
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 600; color: var(--rs-text-muted);">
                        <span>Browse Artwork</span>
                        <i class="ph ph-caret-down toc-caret" style="font-size: 1.15rem;"></i>
                    </span>
                </summary>
                <div style="padding: 0 1.25rem 1.25rem 1.25rem; border-top: 1px solid var(--rs-border);">
                    <?php
                    $illustrationsTocMode = 'embedded';
                    require __DIR__ . '/../includes/components/illustrations-toc.php';
                    ?>
                </div>
            </details>
        <?php endif; ?>

        <style>
            details > summary::-webkit-details-marker { display: none; }
            details[open] > summary .toc-caret { transform: rotate(180deg); }
            .toc-caret { transition: transform 0.2s ease; }
        </style>
    <?php else: ?>
        <p>No content available.</p>
    <?php endif; ?>
</div>
