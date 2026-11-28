<?php
/*
 * =============================================================================
 * READ-ALONG TEACHING GUIDE: sophia/story-map.php
 * =============================================================================
 * WHAT PAGE THIS FILE RENDERS:
 *     This sub-view renders the automatic **Full Story Map** for any interactive
 *     **RaggieSoft Story Crossroads** novel at:
 *       `https://books.raggiesoft.com/<series>/story-map`
 *     (also reachable via the friendly `/<series>/sitemap` redirect).
 *
 * WHY THIS VIEW EXISTS:
 *     The standard Table of Contents (`sophia/toc.php`) shows one clean linear
 *     reading trail following the choices a reader has made so far—keeping
 *     unchosen branches tucked out of sight during a first read. Once a Story
 *     Crossroads novel grows to a dozen or more branching Signposts, however,
 *     curious readers want a bird's-eye **Story Map** that reveals the *entire*
 *     branching tree of Signposts, Story Routes, exclusive scenes, and shared
 *     convergence chapters on one page!
 *
 * HOW IT WORKS AUTOMATICALLY FOR ANY STORY CROSSROADS BOOK:
 *     1. Whenever `paige.php` compiles a novel that has a `crossroads.json` file,
 *        it automatically emits a `"__STORY_MAP__"` route at `/<series>/story-map`
 *        alongside the compiled `segments`, `crossroads`, and `paths` dictionaries
 *        inside `toc.json`. Zero per-book hardcoding is required!
 *     2. `sophia/story-map.php` inspects `toc.json` dynamically:
 *          - Identifies **Shared Convergence Sections** (chapters marked by Paige
 *            with `#rejoin-<segId>` where earlier branches meet back up) so shared
 *            chapters appear **once** in chronological order rather than repeating
 *            underneath every single branch.
 *          - Detects **Corridor Continuations** (where one option steps off the
 *            trail and the other option continues straight down a multi-stop
 *            journey) so twelve sequential stops flow cleanly down a single
 *            vertical rail without squeezing mobile screens horizontally.
 *          - Stamps every route button and scene link with `data-story-path`,
 *            `data-story-crossroads`, `data-story-book`, and ancestor
 *            `data-story-required-choices` so clicking ANY branch anywhere in the
 *            tree immediately activates that exact route and opens the chapter!
 * =============================================================================
 */

// Import shared manifests, active Story Crossroads choices, CDN origin, and URL maps from `eleanor/isabel.php` & `sophia/sidebar.php`.
global $toc_manifest, $activeCrossroadsChoices, $activeSegmentIdSet, $cdnBaseUrl, $seriesSlug, $fileToUrl;

// Step 1: Extract core series metadata and Story Crossroads graph arrays with safe fallbacks.
$mapSeriesTitle   = (string)($toc_manifest['series_title'] ?? ucwords(str_replace('-', ' ', (string)$seriesSlug)));
$mapCrossroadsArr = is_array($toc_manifest['crossroads'] ?? null) ? $toc_manifest['crossroads'] : [];
$mapSegmentsMap   = is_array($toc_manifest['segments'] ?? null) ? $toc_manifest['segments'] : [];
$mapPathsMap      = is_array($toc_manifest['paths'] ?? null) ? $toc_manifest['paths'] : [];
$mapRootSegId     = (string)($toc_manifest['root_segment_id'] ?? '__root__');
$mapIllusTotal    = (int)($toc_manifest['illustration_count'] ?? 0);
$mapActiveChoices = is_array($activeCrossroadsChoices ?? null) ? $activeCrossroadsChoices : [];
$mapActiveSegs    = is_array($activeSegmentIdSet ?? null) ? $activeSegmentIdSet : ['__root__' => true];

// If someone visits `/story-map` on a book with zero Crossroads, point them cleanly to `/toc`.
if (empty($mapCrossroadsArr) || empty($mapSegmentsMap)) {
    ?>
    <div class="book-page" style="max-width: 960px; margin: 0 auto;">
        <h1 style="margin-top: 0; color: var(--rs-primary);">Story Map</h1>
        <p style="color: var(--rs-text-muted);">This edition follows a single linear storyline. Visit the <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/toc" style="color: var(--rs-primary); font-weight: 700;">Table of Contents</a> to browse all chapters.</p>
    </div>
    <?php
    return;
}

// Step 2: Index Crossroads definitions by `id` (`O(1)` hash-table lookup) and assign 1-based Signpost numbers.
$mapCrossroadsById = [];
$mapSignpostNumById = [];
$signpostRunningCounter = 0;
foreach ($mapCrossroadsArr as $cxItem) {
    $cid = (string)($cxItem['id'] ?? '');
    if ($cid !== '') {
        $signpostRunningCounter++;
        $mapCrossroadsById[$cid] = $cxItem;
        $mapSignpostNumById[$cid] = $signpostRunningCounter;
    }
}

/**
 * Helper Closure: `$parsePartCoords(string $relFp): array`
 * -----------------------------------------------------------------------------
 * Parses `"e001/c002/p005.md"` into integer coordinates `[1, 2, 5]` so shared
 * convergence points sort in exact chronological book/chapter/part order.
 */
$parsePartCoords = static function (string $relFp): array {
    if (preg_match('#(?:^|/)e(\d+)/c(\d+)/p(\d+)\.md$#i', $relFp, $m)) {
        return [(int)$m[1], (int)$m[2], (int)$m[3]];
    }
    return [999, 999, 999];
};

/**
 * Helper Closure: `$resolvePartHref(array $part): string`
 * -----------------------------------------------------------------------------
 * Converts a raw part dictionary from `toc.json` into its clean browser URL on
 * `books.raggiesoft.com`, preferring `$fileToUrl` built by `sophia/sidebar.php`.
 */
$resolvePartHref = static function (array $part) use ($fileToUrl): string {
    $fp = (string)($part['file_path'] ?? '');
    if ($fp !== '' && !empty($fileToUrl[$fp])) {
        return (string)$fileToUrl[$fp];
    }
    $rawUrl = (string)($part['url'] ?? $fp);
    return str_replace('/raggiesoft-books/books', '', $rawUrl);
};

// Step 3: Discover all Shared Convergence Points (`#rejoin-<segId>`) across every segment.
// Whenever two or more Story Routes merge back into a shared chapter (`rejoin_part`),
// `paige.php` appends `#rejoin-<segId>` onto `era_url` of the rejoined Eras inside `$seg['eras']`.
// Detecting those entry `file_path` keys lets us display each Shared Convergence Section ONCE!
$convergenceNodes = [];
foreach ($mapSegmentsMap as $segKey => $segVal) {
    $segEras = is_array($segVal['eras'] ?? null) ? $segVal['eras'] : [];
    $rejoinErasSlice = [];
    foreach ($segEras as $eraObj) {
        $eraUrlStr = (string)($eraObj['era_url'] ?? '');
        if (!empty($rejoinErasSlice) || strpos($eraUrlStr, '#rejoin-') !== false) {
            $rejoinErasSlice[] = $eraObj;
        }
    }
    if (!empty($rejoinErasSlice)) {
        $firstRjPart = $rejoinErasSlice[0]['chapters'][0]['parts'][0] ?? null;
        $entryFp = is_array($firstRjPart) ? (string)($firstRjPart['file_path'] ?? '') : '';
        if ($entryFp !== '' && !isset($convergenceNodes[$entryFp])) {
            $convergenceNodes[$entryFp] = [
                'entry_fp'           => $entryFp,
                'coords'             => $parsePartCoords($entryFp),
                'anchor_id'          => 'rs-map-rejoin-' . trim((string)preg_replace('/[^a-z0-9]+/i', '-', strtolower($entryFp)), '-'),
                'first_part_title'   => (string)($firstRjPart['part_title'] ?? $entryFp),
                'first_era_title'    => (string)($rejoinErasSlice[0]['era_title'] ?? ''),
                'raw_eras'           => $rejoinErasSlice,
                'next_crossroads_id' => !empty($segVal['next_crossroads_id']) ? (string)$segVal['next_crossroads_id'] : null,
                'incoming_labels'    => [],
            ];
        }
    }
}

// Sort convergence nodes chronologically (`e001/c001/p011.md` -> `e002/c001/p001.md` -> `e002/c005/p001.md`).
uasort($convergenceNodes, static function (array $a, array $b): int {
    return $a['coords'] <=> $b['coords'];
});

/**
 * Helper Closure: `$extractExclusiveParts(array $eras, ?string $allowOwnEntryFp = null): array`
 * -----------------------------------------------------------------------------
 * Walks an array of Eras -> Chapters -> Parts and collects flat Part entries
 * UNTIL it hits any Shared Convergence entry `file_path` (other than `$allowOwnEntryFp`
 * when slicing a convergence section itself) or a `#rejoin-` era (when slicing a branch).
 * Returns `['parts' => [...], 'flows_into_rejoin' => ?string]`.
 */
$uniquePartFilesSeen = [];
$extractExclusiveParts = static function (array $eras, ?string $allowOwnEntryFp = null) use ($convergenceNodes, &$uniquePartFilesSeen): array {
    $collected = [];
    $flowsIntoRejoin = null;

    foreach ($eras as $era) {
        $eraUrl = (string)($era['era_url'] ?? '');
        $isMarkedRejoinEra = (strpos($eraUrl, '#rejoin-') !== false);
        $eraTitle = (string)($era['era_title'] ?? '');

        foreach (($era['chapters'] ?? []) as $chap) {
            $chapTitle = (string)($chap['chap_title'] ?? '');
            foreach (($chap['parts'] ?? []) as $part) {
                $fp = (string)($part['file_path'] ?? '');
                if ($fp === '') {
                    continue;
                }
                // Stop immediately if we hit a Shared Convergence entry point belonging to another node!
                if ($allowOwnEntryFp === null && $isMarkedRejoinEra && isset($convergenceNodes[$fp])) {
                    $flowsIntoRejoin = $fp;
                    break 3;
                }
                if ($fp !== $allowOwnEntryFp && isset($convergenceNodes[$fp])) {
                    $flowsIntoRejoin = $fp;
                    break 3;
                }
                if ($allowOwnEntryFp === null && $isMarkedRejoinEra) {
                    break 3;
                }

                $uniquePartFilesSeen[$fp] = true;
                $partCopy = $part;
                $partCopy['_era_title']  = $eraTitle;
                $partCopy['_chap_title'] = $chapTitle;
                $collected[] = $partCopy;
            }
        }
    }

    return [
        'parts'             => $collected,
        'flows_into_rejoin' => $flowsIntoRejoin,
    ];
};

// Pre-slice every segment (`__root__` + every Crossroads option) so we know upfront:
//   1. Exact exclusive scenes inside each option;
//   2. Which Shared Convergence node (if any) each option flows into (`incoming_labels`);
//   3. Total unique scene count across the entire branching book!
$segmentSlices = [];
$totalOptionRoutesCount = 0;
foreach ($mapSegmentsMap as $segId => $segData) {
    $slice = $extractExclusiveParts(is_array($segData['eras'] ?? null) ? $segData['eras'] : [], null);
    $segmentSlices[$segId] = $slice;
    if ($segId !== $mapRootSegId) {
        $totalOptionRoutesCount++;
        $rjKey = $slice['flows_into_rejoin'];
        if ($rjKey !== null && isset($convergenceNodes[$rjKey])) {
            $optLabel = (string)($mapPathsMap[$segId]['label'] ?? ($segData['label'] ?? $segId));
            if ($optLabel !== '' && !in_array($optLabel, $convergenceNodes[$rjKey]['incoming_labels'], true)) {
                $convergenceNodes[$rjKey]['incoming_labels'][] = $optLabel;
            }
        }
    }
}

// Pre-slice each Shared Convergence node itself so earlier convergence sections stop cleanly
// right where the next convergence section begins (preventing any chapter from printing twice!).
foreach ($convergenceNodes as $entryFp => &$convNode) {
    $convSlice = $extractExclusiveParts($convNode['raw_eras'], $entryFp);
    $convNode['parts'] = $convSlice['parts'];
    $convNode['flows_into_rejoin'] = $convSlice['flows_into_rejoin'];
    // Note: if `$convSlice['flows_into_rejoin']` stopped BEFORE `$convNode['next_crossroads_id']`'s trigger,
    // clear `next_crossroads_id` on this earlier slice so the later convergence slice renders that Crossroads in exact order!
    if ($convSlice['flows_into_rejoin'] !== null && !empty($convNode['next_crossroads_id'])) {
        $trigPartWanted = (string)($mapCrossroadsById[$convNode['next_crossroads_id']]['trigger_part'] ?? '');
        $partFpList = array_column($convSlice['parts'], 'file_path');
        if ($trigPartWanted !== '' && !in_array($trigPartWanted, $partFpList, true)) {
            $convNode['next_crossroads_id'] = null;
        }
    }
}
unset($convNode);

$totalUniqueScenesCount = count($uniquePartFilesSeen);
$totalSignpostsCount    = count($mapCrossroadsById);

/**
 * Helper Closure: `$renderMapPartsList(array $parts, array $linkChoiceAttrs = []): void`
 * -----------------------------------------------------------------------------
 * Renders a compact, accessible list of scene links with word count, reading
 * minutes, date/location subtitle, and an `Illustrated` badge when artwork exists.
 */
$renderMapPartsList = static function (array $parts, array $linkChoiceAttrs = []) use ($resolvePartHref): void {
    if (empty($parts)) {
        return;
    }
    $dataAttrHtml = '';
    if (!empty($linkChoiceAttrs['path_id'])) {
        $dataAttrHtml .= ' data-story-path="' . htmlspecialchars((string)$linkChoiceAttrs['path_id'], ENT_QUOTES, 'UTF-8') . '"';
    }
    if (!empty($linkChoiceAttrs['cx_id'])) {
        $dataAttrHtml .= ' data-story-crossroads="' . htmlspecialchars((string)$linkChoiceAttrs['cx_id'], ENT_QUOTES, 'UTF-8') . '"';
    }
    if (!empty($linkChoiceAttrs['book_slug'])) {
        $dataAttrHtml .= ' data-story-book="' . htmlspecialchars((string)$linkChoiceAttrs['book_slug'], ENT_QUOTES, 'UTF-8') . '"';
    }
    if (!empty($linkChoiceAttrs['req_json'])) {
        $dataAttrHtml .= ' data-story-required-choices="' . htmlspecialchars((string)$linkChoiceAttrs['req_json'], ENT_QUOTES, 'UTF-8') . '"';
    }
    ?>
    <ul role="list" class="rs-story-map-parts">
        <?php foreach ($parts as $pItem):
            $pHref   = $resolvePartHref($pItem);
            $pTitle  = (string)($pItem['part_title'] ?? 'Scene');
            $pChap   = (string)($pItem['_chap_title'] ?? '');
            $pHasImg = !empty($pItem['image']) || !empty($pItem['images']);
            $pWords  = (int)($pItem['word_count'] ?? 0);
            $pMins   = (int)($pItem['reading_minutes'] ?? ($pWords > 0 ? max(1, (int)ceil($pWords / 250)) : 0));
            // Append `?cx=...&path=...` query string when linking into a branch so zero-JS / new-tab clicks also set the route!
            $finalHref = $pHref;
            if (!empty($linkChoiceAttrs['path_id']) && !empty($linkChoiceAttrs['cx_id']) && strpos($finalHref, '?') === false) {
                $finalHref .= '?cx=' . rawurlencode((string)$linkChoiceAttrs['cx_id']) . '&path=' . rawurlencode((string)$linkChoiceAttrs['path_id']);
            }
        ?>
            <li class="rs-story-map-part-item">
                <a href="<?php echo htmlspecialchars($finalHref); ?>"<?php echo $dataAttrHtml; ?> class="rs-story-map-part-link">
                    <span class="rs-story-map-part-main">
                        <i class="ph ph-file-text" aria-hidden="true"></i>
                        <span>
                            <?php if ($pChap !== '' && stripos($pTitle, $pChap) === false && count($parts) > 3): ?>
                                <span class="rs-story-map-part-chap"><?php echo htmlspecialchars($pChap); ?>:</span>
                            <?php endif; ?>
                            <span class="rs-story-map-part-title"><?php echo htmlspecialchars($pTitle); ?></span>
                        </span>
                        <?php if ($pHasImg): ?>
                            <span class="rs-story-map-illus-pill" title="Illustrated Scene">
                                <i class="ph ph-image" aria-hidden="true"></i>
                                <span>Illustrated</span>
                            </span>
                        <?php endif; ?>
                    </span>
                    <?php if ($pWords > 0): ?>
                        <span class="rs-story-map-part-meta"><?php echo number_format($pWords); ?>w &bull; <?php echo $pMins; ?>m</span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
};

/**
 * Helper Closure: `$renderRejoinBadge(?string $rejoinFp): void`
 * -----------------------------------------------------------------------------
 * Renders a clickable anchor badge showing exactly which Shared Storyline
 * convergence section a branch flows back into.
 */
$renderRejoinBadge = static function (?string $rejoinFp) use ($convergenceNodes): void {
    if ($rejoinFp === null || !isset($convergenceNodes[$rejoinFp])) {
        return;
    }
    $targetNode = $convergenceNodes[$rejoinFp];
    $anchorHref = '#' . $targetNode['anchor_id'];
    $labelTitle = $targetNode['first_part_title'];
    if ($targetNode['first_era_title'] !== '') {
        $labelTitle = $targetNode['first_era_title'] . ' — ' . $labelTitle;
    }
    ?>
    <div class="rs-story-map-rejoin-pill-wrap">
        <a href="<?php echo htmlspecialchars($anchorHref); ?>" data-no-spa="true" class="rs-story-map-rejoin-pill">
            <i class="ph ph-arrows-merge" aria-hidden="true"></i>
            <span>Rejoins Shared Storyline: <strong><?php echo htmlspecialchars($labelTitle); ?></strong> &darr;</span>
        </a>
    </div>
    <?php
};

/**
 * Recursive Crossroads Subtree Renderer (`$renderCrossroadsSubtree`)
 * -----------------------------------------------------------------------------
 * Renders a Story Crossroads Signpost and all of its options:
 *   - **Corridor Mode**: When 1+ options rejoin/end AND exactly 1 option continues
 *     directly to another Crossroads without hitting a convergence section first,
 *     the side-branch escape(s) render inside the Signpost card while the
 *     continuing corridor option flows straight down the vertical rail at the
 *     SAME indentation level (preventing horizontal staircase squeezing on phones!).
 *   - **Parallel Split Mode**: When options are coequal parallel branches (such as
 *     2-way rescue choices or 3-way roads), renders a responsive multi-card grid.
 */
$visitedCrossroadsIds = [];
$renderCrossroadsSubtree = null;
$renderCrossroadsSubtree = static function (string $cxId, int $depth = 0) use (
    &$renderCrossroadsSubtree,
    &$visitedCrossroadsIds,
    $mapCrossroadsById,
    $mapSignpostNumById,
    $mapPathsMap,
    $mapSegmentsMap,
    $segmentSlices,
    $mapActiveChoices,
    $mapActiveSegs,
    $cdnBaseUrl,
    $seriesSlug,
    $totalSignpostsCount,
    $renderMapPartsList,
    $renderRejoinBadge
): void {
    if ($cxId === '' || !isset($mapCrossroadsById[$cxId]) || isset($visitedCrossroadsIds[$cxId])) {
        return;
    }
    $visitedCrossroadsIds[$cxId] = true;

    $cxObj       = $mapCrossroadsById[$cxId];
    $signpostNum = $mapSignpostNumById[$cxId] ?? 1;
    $cxOptions   = is_array($cxObj['options'] ?? null) ? $cxObj['options'] : [];
    $cxDirs      = (count($cxOptions) >= 3) ? 3 : 2;
    $cxLogoUrl   = rtrim((string)$cdnBaseUrl, '/') . "/raggiesoft-books/images/logos/story-crossroads-logo-{$cxDirs}way-512.png";
    $chosenOptId = (string)($mapActiveChoices[$cxId] ?? '');

    // Partition options into terminating/rejoining branches vs downstream-Crossroads continuations.
    $continuingOpts = [];
    $terminalOrRejoinOpts = [];
    foreach ($cxOptions as $optItem) {
        $oid = (string)($optItem['id'] ?? '');
        if ($oid === '') {
            continue;
        }
        $sliceInfo = $segmentSlices[$oid] ?? ['parts' => [], 'flows_into_rejoin' => null];
        $nextCx = (string)($mapPathsMap[$oid]['next_crossroads_id'] ?? ($mapSegmentsMap[$oid]['next_crossroads_id'] ?? ''));
        if ($nextCx !== '' && $sliceInfo['flows_into_rejoin'] === null && isset($mapCrossroadsById[$nextCx])) {
            $continuingOpts[] = $optItem;
        } else {
            $terminalOrRejoinOpts[] = $optItem;
        }
    }

    $isCorridorSplit = (count($continuingOpts) === 1 && count($terminalOrRejoinOpts) >= 1);
    $corridorNextOpt = $isCorridorSplit ? $continuingOpts[0] : null;
    ?>
    <section id="rs-map-signpost-<?php echo htmlspecialchars($cxId); ?>" class="rs-map-signpost-card">
        <div class="rs-map-signpost-header">
            <div class="rs-map-signpost-top">
                <img src="<?php echo htmlspecialchars($cxLogoUrl); ?>" alt="" aria-hidden="true" width="44" height="44" loading="lazy" class="rs-map-signpost-emblem">
                <div style="min-width: 0; flex: 1;">
                    <div class="rs-map-signpost-kicker-row">
                        <span class="rs-map-signpost-num">Signpost #<?php echo (int)$signpostNum; ?></span>
                        <span class="rs-map-signpost-kicker"><?php echo htmlspecialchars((string)($cxObj['kicker'] ?? 'Story Crossroads')); ?></span>
                    </div>
                    <h2 class="rs-map-signpost-title"><?php echo htmlspecialchars((string)($cxObj['title'] ?? 'Choose How the Story Continues')); ?></h2>
                </div>
            </div>
            <?php if (!empty($cxObj['prompt'])): ?>
                <p class="rs-map-signpost-prompt"><?php echo htmlspecialchars((string)$cxObj['prompt']); ?></p>
            <?php endif; ?>
            <?php if (!empty($cxObj['trigger_url'])): ?>
                <div style="margin-top: 0.45rem;">
                    <a href="<?php echo htmlspecialchars((string)$cxObj['trigger_url']); ?>" class="rs-map-trigger-link">
                        <i class="ph ph-book-open" aria-hidden="true"></i>
                        <span>Open Signpost Scene &rarr;</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="rs-map-options-grid <?php echo count($cxOptions) >= 3 ? 'is-three-col' : 'is-two-col'; ?>">
            <?php foreach ($cxOptions as $optIdx => $cxOpt):
                $optId    = (string)($cxOpt['id'] ?? '');
                $optLabel = (string)($cxOpt['label'] ?? '');
                $optSub   = (string)($cxOpt['subtitle'] ?? '');
                $isChosen = ($chosenOptId !== '' && $chosenOptId === $optId) || ($chosenOptId === '' && $optIdx === 0 && !empty($mapActiveSegs[$optId]));
                $optSlice = $segmentSlices[$optId] ?? ['parts' => [], 'flows_into_rejoin' => null];
                $optParts = $optSlice['parts'];
                $optRjFp  = $optSlice['flows_into_rejoin'];
                $optNextCx = (string)($mapPathsMap[$optId]['next_crossroads_id'] ?? ($mapSegmentsMap[$optId]['next_crossroads_id'] ?? ''));

                // Build complete ancestor + current choice map so 1-click navigation from the Story Map works at ANY depth!
                $fullChoicesMap = [];
                $rawReqChoices = $mapPathsMap[$optId]['required_choices'] ?? ($mapSegmentsMap[$optId]['required_choices'] ?? []);
                if (is_array($rawReqChoices)) {
                    foreach ($rawReqChoices as $rk => $rv) {
                        $fullChoicesMap[(string)$rk] = (string)$rv;
                    }
                }
                $fullChoicesMap[$cxId] = $optId;
                $reqJsonStr = (string)json_encode($fullChoicesMap, JSON_UNESCAPED_SLASHES);

                $entryHref = (string)($cxOpt['entry_url'] ?? ('/' . $seriesSlug . '/toc'));
                $activateHref = $entryHref . (strpos($entryHref, '?') === false ? '?' : '&') . 'cx=' . rawurlencode($cxId) . '&path=' . rawurlencode($optId);
                $isThisCorridorContinuation = ($isCorridorSplit && $corridorNextOpt !== null && ($corridorNextOpt['id'] ?? '') === $optId);
                $openDetailsByDefault = $isChosen || $totalSignpostsCount <= 5;
            ?>
                <article class="rs-map-option-card<?php echo $isChosen ? ' is-chosen' : ''; ?>">
                    <div class="rs-map-option-top">
                        <div class="rs-map-option-badges">
                            <span class="rs-map-opt-num">Option <?php echo (int)($optIdx + 1); ?></span>
                            <?php if ($isChosen): ?>
                                <span class="rs-map-chosen-pill">
                                    <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
                                    <span>Your Current Choice</span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="rs-map-option-title"><?php echo htmlspecialchars($optLabel); ?></h3>
                        <?php if ($optSub !== ''): ?>
                            <p class="rs-map-option-desc"><?php echo htmlspecialchars($optSub); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="rs-map-option-actions">
                        <a href="<?php echo htmlspecialchars($activateHref); ?>"
                           data-story-path="<?php echo htmlspecialchars($optId); ?>"
                           data-story-crossroads="<?php echo htmlspecialchars($cxId); ?>"
                           data-story-book="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
                           data-story-required-choices="<?php echo htmlspecialchars($reqJsonStr, ENT_QUOTES, 'UTF-8'); ?>"
                           class="rs-btn <?php echo $isChosen ? 'rs-btn-primary' : ''; ?> rs-map-read-btn">
                            <i class="ph <?php echo $isChosen ? 'ph-book-open' : 'ph-signpost'; ?>" aria-hidden="true"></i>
                            <span><?php echo $isChosen ? 'Continue This Route' : 'Switch & Read Route'; ?></span>
                        </a>
                    </div>

                    <?php if ($isThisCorridorContinuation): ?>
                        <div class="rs-map-corridor-note">
                            <i class="ph ph-arrow-Elbow-Right-Down ph-arrow-down" aria-hidden="true"></i>
                            <span>Continues directly down the Story Map below<?php echo !empty($optParts) ? ' (' . count($optParts) . ' ' . (count($optParts) === 1 ? 'scene' : 'scenes') . ' to Signpost #' . (int)($mapSignpostNumById[$optNextCx] ?? ($signpostNum + 1)) . ')' : ''; ?> &darr;</span>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($optParts)): ?>
                            <details class="rs-map-branch-details"<?php echo $openDetailsByDefault ? ' open' : ''; ?>>
                                <summary class="rs-map-branch-summary">
                                    <span>
                                        <i class="ph ph-list-bullets" aria-hidden="true"></i>
                                        <span><?php echo count($optParts); ?> Exclusive <?php echo count($optParts) === 1 ? 'Scene' : 'Scenes'; ?> on This Route</span>
                                    </span>
                                    <i class="ph ph-caret-down toc-caret" aria-hidden="true"></i>
                                </summary>
                                <div class="rs-map-branch-body">
                                    <?php
                                    $renderMapPartsList($optParts, [
                                        'path_id'   => $optId,
                                        'cx_id'     => $cxId,
                                        'book_slug' => (string)$seriesSlug,
                                        'req_json'  => $reqJsonStr,
                                    ]);
                                    ?>
                                </div>
                            </details>
                        <?php endif; ?>

                        <?php $renderRejoinBadge($optRjFp); ?>

                        <?php if ($optNextCx !== '' && $optRjFp === null && !$isCorridorSplit): ?>
                            <div class="rs-map-nested-subtree">
                                <?php $renderCrossroadsSubtree($optNextCx, $depth + 1); ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php
    // If this Crossroads had a Corridor Continuation option (`e.g. Stay on the Pathfinder`),
    // render its connecting scene(s) and next Signpost directly down the flat vertical rail!
    if ($isCorridorSplit && $corridorNextOpt !== null) {
        $contId     = (string)($corridorNextOpt['id'] ?? '');
        $contLabel  = (string)($corridorNextOpt['label'] ?? '');
        $contSlice  = $segmentSlices[$contId] ?? ['parts' => [], 'flows_into_rejoin' => null];
        $contParts  = $contSlice['parts'];
        $contNextCx = (string)($mapPathsMap[$contId]['next_crossroads_id'] ?? ($mapSegmentsMap[$contId]['next_crossroads_id'] ?? ''));

        $contFullChoices = [];
        $rawContReq = $mapPathsMap[$contId]['required_choices'] ?? ($mapSegmentsMap[$contId]['required_choices'] ?? []);
        if (is_array($rawContReq)) {
            foreach ($rawContReq as $rk => $rv) {
                $contFullChoices[(string)$rk] = (string)$rv;
            }
        }
        $contFullChoices[$cxId] = $contId;
        $contReqJson = (string)json_encode($contFullChoices, JSON_UNESCAPED_SLASHES);

        if (!empty($contParts)): ?>
            <div class="rs-map-corridor-segment">
                <div class="rs-map-corridor-seg-label">
                    <i class="ph ph-compass" aria-hidden="true"></i>
                    <span>Continuing Along: <strong><?php echo htmlspecialchars($contLabel); ?></strong></span>
                </div>
                <?php
                $renderMapPartsList($contParts, [
                    'path_id'   => $contId,
                    'cx_id'     => $cxId,
                    'book_slug' => (string)$seriesSlug,
                    'req_json'  => $contReqJson,
                ]);
                ?>
            </div>
        <?php endif;

        if ($contNextCx !== '') {
            $renderCrossroadsSubtree($contNextCx, $depth);
        }
    }
};

$rootSlice = $segmentSlices[$mapRootSegId] ?? ['parts' => [], 'flows_into_rejoin' => null];
$rootFirstCxId = (string)($mapSegmentsMap[$mapRootSegId]['next_crossroads_id'] ?? ($mapCrossroadsArr[0]['id'] ?? ''));
?>

<style>
/* ============================================================================
 * FULL STORY MAP STYLES (`sophia/story-map.php`)
 * Uses Ocean View Reader CSS Custom Properties (`--rs-*`) so Light, Dark, and
 * Sepia reading modes maintain crisp high-contrast legibility on every screen.
 * ============================================================================ */
.rs-story-map-page {
    max-width: 980px;
    margin: 0 auto;
}
.rs-story-map-stats-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 0.75rem;
    margin-bottom: 1.35rem;
}
.rs-story-map-stat-card {
    background: var(--rs-surface);
    border: 1px solid var(--rs-border);
    border-radius: 10px;
    padding: 0.8rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
}
.rs-story-map-stat-num {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--rs-primary);
    font-variant-numeric: tabular-nums;
    line-height: 1.15;
}
.rs-story-map-stat-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--rs-text-muted);
}
.rs-story-map-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}
.rs-story-map-rail {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 1.35rem;
}
.rs-map-trunk-card,
.rs-map-convergence-card {
    background: var(--rs-bg);
    border: 1px solid var(--rs-border);
    border-radius: 12px;
    padding: 1.25rem 1.35rem;
}
.rs-map-convergence-card {
    border-left: 4px solid var(--rs-primary);
}
.rs-map-section-kicker {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.76rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--rs-primary);
    margin-bottom: 0.35rem;
}
.rs-map-section-title {
    margin: 0 0 0.45rem 0;
    font-size: 1.35rem;
    line-height: 1.28;
    color: var(--rs-text);
}
.rs-map-signpost-card {
    background: var(--rs-surface);
    border: 2px solid rgba(227, 178, 124, 0.45);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
}
.rs-map-signpost-header {
    margin-bottom: 1.1rem;
    padding-bottom: 0.9rem;
    border-bottom: 1px solid var(--rs-border);
}
.rs-map-signpost-top {
    display: flex;
    align-items: flex-start;
    gap: 0.85rem;
}
.rs-map-signpost-emblem {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    flex-shrink: 0;
    border: 1px solid rgba(227, 178, 124, 0.45);
}
.rs-map-signpost-kicker-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.25rem;
}
.rs-map-signpost-num {
    display: inline-block;
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 0.14rem 0.5rem;
    border-radius: 999px;
    background: rgba(227, 178, 124, 0.18);
    color: var(--rs-primary);
}
.rs-map-signpost-kicker {
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--rs-text-muted);
}
.rs-map-signpost-title {
    margin: 0;
    font-size: 1.25rem;
    line-height: 1.3;
    color: var(--rs-text);
}
.rs-map-signpost-prompt {
    margin: 0.6rem 0 0 0;
    font-size: 0.94rem;
    line-height: 1.58;
    color: var(--rs-text);
    opacity: 0.9;
}
.rs-map-trigger-link {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--rs-primary);
    text-decoration: underline;
    text-underline-offset: 3px;
}
.rs-map-options-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}
@media (min-width: 760px) {
    .rs-map-options-grid.is-two-col {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .rs-map-options-grid.is-three-col {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
.rs-map-option-card {
    background: var(--rs-bg);
    border: 1px solid var(--rs-border);
    border-radius: 10px;
    padding: 1rem 1.05rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}
.rs-map-option-card.is-chosen {
    border: 2px solid var(--rs-primary);
    box-shadow: 0 0 0 2px rgba(227, 178, 124, 0.14);
}
.rs-map-option-badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.45rem;
    margin-bottom: 0.35rem;
}
.rs-map-opt-num {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--rs-text-muted);
}
.rs-map-chosen-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.72rem;
    font-weight: 800;
    padding: 0.12rem 0.5rem;
    border-radius: 999px;
    background: rgba(227, 178, 124, 0.2);
    color: var(--rs-primary);
}
.rs-map-option-title {
    margin: 0 0 0.35rem 0;
    font-size: 1.05rem;
    line-height: 1.32;
    color: var(--rs-text);
}
.rs-map-option-desc {
    margin: 0;
    font-size: 0.88rem;
    line-height: 1.52;
    color: var(--rs-text-muted);
}
.rs-map-read-btn {
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.84rem;
    font-weight: 700;
    padding: 0.45rem 0.85rem;
}
.rs-map-branch-details {
    border: 1px solid var(--rs-border);
    border-radius: 8px;
    background: var(--rs-surface);
    overflow: hidden;
}
.rs-map-branch-summary {
    padding: 0.55rem 0.75rem;
    cursor: pointer;
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--rs-primary);
    user-select: none;
}
.rs-map-branch-summary > span {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
.rs-map-branch-body {
    padding: 0.5rem 0.75rem 0.65rem 0.75rem;
    border-top: 1px solid var(--rs-border);
}
.rs-story-map-parts {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}
.rs-story-map-part-link {
    text-decoration: none;
    color: var(--rs-primary);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    flex-wrap: wrap;
    padding: 0.3rem 0;
    font-size: 0.9rem;
    font-weight: 600;
}
.rs-story-map-part-link:hover {
    text-decoration: underline;
}
.rs-story-map-part-main {
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
    flex-wrap: wrap;
    min-width: 0;
}
.rs-story-map-part-chap {
    color: var(--rs-text-muted);
    font-weight: 600;
}
.rs-story-map-illus-pill {
    font-size: 0.68rem;
    font-weight: 700;
    padding: 0.08rem 0.4rem;
    border-radius: 999px;
    background: var(--rs-bg-alt, var(--rs-surface));
    border: 1px solid var(--rs-border);
    color: var(--rs-primary);
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
}
.rs-story-map-part-meta {
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--rs-text-muted);
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.rs-story-map-rejoin-pill-wrap {
    margin-top: auto;
    padding-top: 0.25rem;
}
.rs-story-map-rejoin-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    font-size: 0.78rem;
    line-height: 1.35;
    padding: 0.35rem 0.65rem;
    border-radius: 8px;
    background: rgba(227, 178, 124, 0.12);
    border: 1px dashed rgba(227, 178, 124, 0.5);
    color: var(--rs-text);
    text-decoration: none;
}
.rs-story-map-rejoin-pill:hover {
    background: rgba(227, 178, 124, 0.22);
}
.rs-map-corridor-note {
    margin-top: auto;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--rs-text-muted);
    padding: 0.35rem 0.6rem;
    border-radius: 7px;
    background: var(--rs-surface);
    border: 1px dashed var(--rs-border);
}
.rs-map-corridor-segment {
    margin-left: 0.85rem;
    padding: 0.85rem 1.1rem;
    border-left: 3px solid var(--rs-primary);
    background: var(--rs-bg);
    border-radius: 0 10px 10px 0;
    border-top: 1px solid var(--rs-border);
    border-right: 1px solid var(--rs-border);
    border-bottom: 1px solid var(--rs-border);
}
.rs-map-corridor-seg-label {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.8rem;
    color: var(--rs-text-muted);
    margin-bottom: 0.35rem;
}
.rs-map-nested-subtree {
    margin-top: 0.5rem;
    padding-left: clamp(0.6rem, 2vw, 1.15rem);
    border-left: 2px solid var(--rs-border);
}
details > summary::-webkit-details-marker { display: none; }
details[open] > summary .toc-caret { transform: rotate(180deg); }
.toc-caret { transition: transform 0.2s ease; }
</style>

<div class="book-page rs-story-map-page">
    <!-- SECTION 1: STORY MAP HEADER & NAVIGATION LINKS -->
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; border-bottom: 2px solid var(--rs-border); padding-bottom: 1rem;">
        <div>
            <h1 style="margin: 0; color: var(--rs-primary);">Full Story Map</h1>
            <div style="font-size: 0.9rem; font-weight: 600; color: var(--rs-text-muted); margin-top: 0.25rem;">
                Complete branching tree of every Signpost, Story Route, and scene in <?php echo htmlspecialchars($mapSeriesTitle); ?>
            </div>
        </div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem;">
            <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/toc" class="rs-btn" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; padding: 0.55rem 1rem;">
                <i class="ph ph-list" aria-hidden="true"></i>
                <span>My Current Route TOC</span>
            </a>
            <?php if ($mapIllusTotal > 0): ?>
                <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/illustrations" class="rs-btn" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; padding: 0.55rem 1rem;">
                    <i class="ph ph-images" aria-hidden="true"></i>
                    <span>Illustrations (<?php echo $mapIllusTotal; ?>)</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- SECTION 2: SEGMENTED VIEW SWITCHER (Mirrors `sophia/toc.php`) -->
    <nav aria-label="Table of Contents View Mode" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1.1rem; margin-bottom: 1.25rem; border-radius: 10px; background: var(--rs-surface); border: 1px solid var(--rs-border);">
        <div style="font-size: 0.9rem; color: var(--rs-text-muted); line-height: 1.45;">
            <strong style="color: var(--rs-text);">Complete Tree View:</strong> Click any route or scene below to switch directly onto that storyline.
        </div>
        <div style="display: inline-flex; flex-wrap: wrap; gap: 0.45rem;">
            <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/toc" class="rs-path-pill" style="text-decoration: none;">
                <i class="ph ph-list" aria-hidden="true"></i>
                <span>My Current Route</span>
            </a>
            <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/story-map" aria-current="page" class="rs-path-pill is-active" style="text-decoration: none;">
                <i class="ph ph-check-circle" aria-hidden="true"></i>
                <span>Full Story Map (All Branches)</span>
            </a>
        </div>
    </nav>

    <!-- SECTION 3: AT-A-GLANCE BRANCHING SCALE CARDS -->
    <div class="rs-story-map-stats-bar" aria-label="Story Crossroads Scale Summary">
        <div class="rs-story-map-stat-card">
            <span class="rs-story-map-stat-num"><?php echo number_format($totalSignpostsCount); ?></span>
            <span class="rs-story-map-stat-label">Story Crossroads <?php echo $totalSignpostsCount === 1 ? 'Signpost' : 'Signposts'; ?></span>
        </div>
        <div class="rs-story-map-stat-card">
            <span class="rs-story-map-stat-num"><?php echo number_format($totalOptionRoutesCount); ?></span>
            <span class="rs-story-map-stat-label">Branching Story Options</span>
        </div>
        <div class="rs-story-map-stat-card">
            <span class="rs-story-map-stat-num"><?php echo number_format($totalUniqueScenesCount); ?></span>
            <span class="rs-story-map-stat-label">Unique Story Scenes</span>
        </div>
        <?php if ($mapIllusTotal > 0): ?>
            <div class="rs-story-map-stat-card">
                <span class="rs-story-map-stat-num"><?php echo number_format($mapIllusTotal); ?></span>
                <span class="rs-story-map-stat-label">Scene Illustrations</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- SECTION 4: EXPAND ALL / COLLAPSE ALL CONTROLS -->
    <div class="rs-story-map-toolbar">
        <span style="font-size: 0.85rem; color: var(--rs-text-muted);">
            <i class="ph-fill ph-check-circle" aria-hidden="true" style="color: var(--rs-primary);"></i>
            Options marked <strong>Your Current Choice</strong> reflect your active reading trail.
        </span>
        <div style="display: inline-flex; flex-wrap: wrap; gap: 0.5rem;">
            <button type="button" class="rs-btn" style="font-size: 0.82rem; font-weight: 600; padding: 0.4rem 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem;" onclick="document.querySelectorAll('.rs-story-map-page details.rs-map-branch-details').forEach(function(d){ d.open = true; });">
                <i class="ph ph-arrows-out-line-vertical" aria-hidden="true"></i>
                <span>Expand All Branches</span>
            </button>
            <button type="button" class="rs-btn" style="font-size: 0.82rem; font-weight: 600; padding: 0.4rem 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem;" onclick="document.querySelectorAll('.rs-story-map-page details.rs-map-branch-details').forEach(function(d){ d.open = false; });">
                <i class="ph ph-arrows-in-line-vertical" aria-hidden="true"></i>
                <span>Collapse Scene Lists</span>
            </button>
        </div>
    </div>

    <!-- SECTION 5: COMPLETE CHRONOLOGICAL TREE OF TRUNK, SIGNPOSTS, & CONVERGENCES -->
    <div class="rs-story-map-rail">
        <!-- 5A. Shared Opening Storyline (`__root__`) -->
        <?php if (!empty($rootSlice['parts'])): ?>
            <section class="rs-map-trunk-card" aria-labelledby="rs-map-opening-heading">
                <div class="rs-map-section-kicker">
                    <i class="ph-fill ph-compass" aria-hidden="true"></i>
                    <span>Opening Shared Storyline &bull; <?php echo count($rootSlice['parts']); ?> <?php echo count($rootSlice['parts']) === 1 ? 'Scene' : 'Scenes'; ?></span>
                </div>
                <h2 id="rs-map-opening-heading" class="rs-map-section-title">Where Every Reader Begins Together</h2>
                <p style="margin: 0 0 0.85rem 0; font-size: 0.9rem; color: var(--rs-text-muted);">
                    Every route through <?php echo htmlspecialchars($mapSeriesTitle); ?> opens with these chapters leading up to Signpost #1.
                </p>
                <?php $renderMapPartsList($rootSlice['parts']); ?>
            </section>
        <?php endif; ?>

        <!-- 5B. Primary Branching Crossroads Tree Starting at Signpost #1 -->
        <?php
        if ($rootFirstCxId !== '') {
            $renderCrossroadsSubtree($rootFirstCxId, 0);
        }
        ?>

        <!-- 5C. Shared Convergence Storyline Sections (Each rendered ONCE in chronological order!) -->
        <?php
        $seenConvergenceEraTitles = [];
        foreach ($convergenceNodes as $convEntryFp => $convNode):
            $convParts = $convNode['parts'] ?? [];
            $incomingCount = count($convNode['incoming_labels'] ?? []);
            $convNextCxId = (string)($convNode['next_crossroads_id'] ?? '');
            if (empty($convParts) && $convNextCxId === '') {
                continue;
            }
            $rawConvEraTitle = (string)($convNode['first_era_title'] !== '' ? $convNode['first_era_title'] : 'Continuing Together');
            $displayConvEraTitle = isset($seenConvergenceEraTitles[$rawConvEraTitle])
                ? ($rawConvEraTitle . ' (Continued)')
                : $rawConvEraTitle;
            $seenConvergenceEraTitles[$rawConvEraTitle] = true;
        ?>
            <section id="<?php echo htmlspecialchars($convNode['anchor_id']); ?>" class="rs-map-convergence-card">
                <div class="rs-map-section-kicker">
                    <i class="ph ph-arrows-merge" aria-hidden="true"></i>
                    <span>Shared Storyline Convergence<?php echo $incomingCount > 0 ? ' &bull; ' . $incomingCount . ' ' . ($incomingCount === 1 ? 'Route Rejoins' : 'Routes Rejoin') . ' Here' : ''; ?></span>
                </div>
                <h2 class="rs-map-section-title">
                    <?php echo htmlspecialchars($displayConvEraTitle); ?>
                </h2>
                <?php if ($incomingCount > 0): ?>
                    <details class="rs-map-branch-details" style="margin-bottom: 0.85rem;">
                        <summary class="rs-map-branch-summary">
                            <span>
                                <i class="ph ph-git-fork" aria-hidden="true"></i>
                                <span>View <?php echo $incomingCount; ?> Story <?php echo $incomingCount === 1 ? 'Route' : 'Routes'; ?> Converging Into This Section</span>
                            </span>
                            <i class="ph ph-caret-down toc-caret" aria-hidden="true"></i>
                        </summary>
                        <div class="rs-map-branch-body" style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                            <?php foreach ($convNode['incoming_labels'] as $incLbl): ?>
                                <span style="font-size: 0.76rem; font-weight: 600; padding: 0.2rem 0.55rem; border-radius: 999px; background: var(--rs-bg); border: 1px solid var(--rs-border); color: var(--rs-text);">
                                    <?php echo htmlspecialchars($incLbl); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>

                <?php $renderMapPartsList($convParts); ?>

                <?php if ($convNode['flows_into_rejoin'] !== null): ?>
                    <div style="margin-top: 0.75rem;">
                        <?php $renderRejoinBadge($convNode['flows_into_rejoin']); ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php
            // If this Shared Convergence Section leads into a downstream Crossroads (such as Book Two's
            // 3-Way Sunken Milestone Crossroads), render that Crossroads right here in chronological order!
            if ($convNextCxId !== '') {
                $renderCrossroadsSubtree($convNextCxId, 0);
            }
            ?>
        <?php endforeach; ?>
    </div>
</div>
