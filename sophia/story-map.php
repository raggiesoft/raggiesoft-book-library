<?php
/*
 * =============================================================================
 * READ-ALONG TEACHING GUIDE: sophia/story-map.php
 * =============================================================================
 * WHAT PAGE THIS FILE RENDERS:
 *     This sub-view renders the interactive **Full Story Map** for any
 *     **RaggieSoft Story Crossroads** novel at:
 *       `https://books.raggiesoft.com/<series>/story-map`
 *     (also reachable via the friendly `/<series>/sitemap` redirect).
 *
 * WHY THIS VIEW IS ARCHITECTED AROUND AN "ACTIVE RAIL + SUB-BRANCH DRAWERS":
 *     A branching novel can contain twenty or more nested forks (for example,
 *     Nolan's 1999 relationship forks and 2001 cross-country bus stops in
 *     *The Uncharted Waystation*, or Tidewater vs. Two-Coast forks in *Beyond Words*).
 *     Showing every nested sub-branch wide open on the main page at once created
 *     a confusing visual bug: if a reader did NOT pick Tammy's story branch at
 *     Signpost #1, eighteen downstream Tammy forks still sat open down the page
 *     looking as if they belonged to Nolan's current timeline!
 *
 *     At the same time, returning readers—especially readers switching from one
 *     computer to a phone or tablet where saved device choices do not automatically
 *     follow them—need a fast way to:
 *       1. Configure multiple past choices right on the map (`Select Route` in
 *          place without getting kicked out of the Story Map after click #1!),
 *       2. Jump directly into any deep sub-branch or chapter (`Read From Here`
 *          or typing in the Quick-Jump Filter), and
 *       3. Follow the `Original Storyline` (`default_path`) on novels that began
 *          as linear stories before Story Crossroads branches were added.
 *
 * HOW THE GRAPH REACHABILITY ENGINE WORKS (ZERO PER-BOOK HARDCODING):
 *     1. **Fixed Signpost Numbers (`Signpost #1` .. `Signpost #N`)**:
 *        Every Signpost keeps its fixed catalog number from `toc.json` so
 *        returning readers can use Signpost numbers as stable landmarks.
 *     2. **Coherent Active Timeline Rail**:
 *        Walking from `__root__` using `$effectiveMapChoices` (the reader's saved
 *        choices, or `default_path` on a fresh device when defined), ONLY
 *        Signposts and Shared Convergence sections reachable along the active
 *        trail render open on the main vertical rail.
 *     3. **Collapsed Full-Width Sub-Branch Drawers With Explicit Skip Notes**:
 *        Whenever an unselected option owns downstream sub-branches (computed via
 *        DAG set subtraction `Reachable(otherOpt) \ ReachableOnActiveRail`),
 *        those skipped Signposts tuck cleanly into a collapsed full-width drawer
 *        at the bottom of the diverging Signpost card, labeled clearly:
 *          `Signposts #2–#19 live inside Option 2 ("...")`
 *        Opening the drawer reveals those sub-branches at full card width, and
 *        clicking `Select Route` or `Read From Here` inside a drawer automatically
 *        applies all required parent choices (`?jump=1` / `fallback_choices`)!
 * =============================================================================
 */

// Import shared manifests, active Story Crossroads choices, CDN origin, and URL maps from `eleanor/isabel.php` & `sophia/sidebar.php`.
global $toc_manifest, $activeCrossroadsChoices, $activeSegmentIdSet, $cdnBaseUrl, $seriesSlug, $fileToUrl;

// Step 1: Extract core series metadata, Story Crossroads graph arrays, and optional `default_path`.
$mapSeriesTitle    = (string)($toc_manifest['series_title'] ?? ucwords(str_replace('-', ' ', (string)$seriesSlug)));
$mapCrossroadsArr  = is_array($toc_manifest['crossroads'] ?? null) ? $toc_manifest['crossroads'] : [];
$mapSegmentsMap    = is_array($toc_manifest['segments'] ?? null) ? $toc_manifest['segments'] : [];
$mapPathsMap       = is_array($toc_manifest['paths'] ?? null) ? $toc_manifest['paths'] : [];
$mapRootSegId      = (string)($toc_manifest['root_segment_id'] ?? '__root__');
$mapIllusTotal     = (int)($toc_manifest['illustration_count'] ?? 0);
$savedUserChoices  = is_array($activeCrossroadsChoices ?? null) ? $activeCrossroadsChoices : [];
$mapDefaultPathObj = is_array($toc_manifest['default_path'] ?? null) ? $toc_manifest['default_path'] : null;
$defaultPathLabel  = trim((string)($mapDefaultPathObj['label'] ?? 'Original Storyline'));
$defaultPathDesc   = trim((string)($mapDefaultPathObj['description'] ?? ''));
$defaultChoicesMap = [];
if (is_array($mapDefaultPathObj['choices'] ?? null)) {
    foreach ($mapDefaultPathObj['choices'] as $dk => $dv) {
        if (is_string($dk) && is_string($dv) && $dk !== '' && $dv !== '') {
            $defaultChoicesMap[$dk] = $dv;
        }
    }
}
$hasDefaultPath = !empty($defaultChoicesMap);

// If someone visits `/story-map` on a linear book with zero Crossroads, guide them cleanly to `/toc`.
if (empty($mapCrossroadsArr) || empty($mapSegmentsMap)) {
    ?>
    <div class="book-page" style="max-width: 960px; margin: 0 auto;">
        <h1 style="margin-top: 0; color: var(--rs-primary);">Story Map</h1>
        <p style="color: var(--rs-text-muted);">This edition follows a single linear storyline. Visit the <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/toc" style="color: var(--rs-primary); font-weight: 700;">Table of Contents</a> to browse all chapters.</p>
    </div>
    <?php
    return;
}

// Step 2: Determine `$effectiveMapChoices` for the Story Map view.
// On a fresh device with zero saved choices, originally-linear novels (`$hasDefaultPath === true`)
// display their `Original Storyline` (`$defaultChoicesMap`) along the Active Rail IN MEMORY without
// pre-writing browser cookies—so first-time readers starting from Chapter 1 still pause to choose at each Signpost!
$hasSavedChoices = !empty($savedUserChoices);
$isPreviewingDefaultOnFreshDevice = (!$hasSavedChoices && $hasDefaultPath);
$effectiveMapChoices = $hasSavedChoices
    ? $savedUserChoices
    : ($hasDefaultPath ? $defaultChoicesMap : []);

// Step 3: Index Crossroads definitions by `id` (`O(1)` lookup) and preserve fixed 1-based Signpost numbers.
$mapCrossroadsById  = [];
$mapSignpostNumById = [];
$runningOrdinal     = 0;
foreach ($mapCrossroadsArr as $cxItem) {
    $cid = (string)($cxItem['id'] ?? '');
    if ($cid !== '') {
        $runningOrdinal++;
        $fixedNum = (int)($cxItem['signpost_num'] ?? $runningOrdinal);
        $mapCrossroadsById[$cid]  = $cxItem;
        $mapSignpostNumById[$cid] = $fixedNum;
    }
}

// Check whether `$effectiveMapChoices` currently aligns with `$defaultChoicesMap`.
$isCurrentlyOnDefaultPath = false;
if ($hasDefaultPath) {
    $isCurrentlyOnDefaultPath = true;
    foreach ($defaultChoicesMap as $dk => $dv) {
        if (($effectiveMapChoices[$dk] ?? '') !== $dv) {
            $isCurrentlyOnDefaultPath = false;
            break;
        }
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

// Step 4: Discover all Shared Convergence Points (`#rejoin-<segId>`) across every segment.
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

// Sort convergence nodes chronologically.
uasort($convergenceNodes, static function (array $a, array $b): int {
    return $a['coords'] <=> $b['coords'];
});

/**
 * Helper Closure: `$extractExclusiveParts(array $eras, ?string $allowOwnEntryFp = null): array`
 * -----------------------------------------------------------------------------
 * Collects flat Part entries inside an Era/Chapter/Part slice UNTIL hitting
 * another Shared Convergence entry point, preventing duplicate scene listings.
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

foreach ($convergenceNodes as $entryFp => &$convNode) {
    $convSlice = $extractExclusiveParts($convNode['raw_eras'], $entryFp);
    $convNode['parts'] = $convSlice['parts'];
    $convNode['flows_into_rejoin'] = $convSlice['flows_into_rejoin'];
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

// =============================================================================
// STEP 5: DAG REACHABILITY & ACTIVE-RAIL / SUB-BRANCH DRAWER PARTITIONER
// =============================================================================
// Memoized closure `$getReachableSignposts(string $segId): array` returns
// `[cxId => fixedSignpostNum]` for every Crossroads reachable starting at `$segId`
// under ANY combination of downstream choices.
$reachMemo = [];
$reachVisiting = [];
$getReachableSignposts = null;
$getReachableSignposts = static function (string $segId) use (
    &$getReachableSignposts,
    &$reachMemo,
    &$reachVisiting,
    $mapSegmentsMap,
    $mapPathsMap,
    $mapCrossroadsById,
    $mapSignpostNumById
): array {
    if (isset($reachMemo[$segId])) {
        return $reachMemo[$segId];
    }
    if (!empty($reachVisiting[$segId])) {
        return [];
    }
    $reachVisiting[$segId] = true;
    $found = [];
    $segObj = $mapSegmentsMap[$segId] ?? ($mapPathsMap[$segId] ?? null);
    if (is_array($segObj)) {
        $nextCx = trim((string)($segObj['next_crossroads_id'] ?? ''));
        if ($nextCx !== '' && isset($mapCrossroadsById[$nextCx])) {
            $found[$nextCx] = (int)($mapSignpostNumById[$nextCx] ?? 999);
            foreach (($mapCrossroadsById[$nextCx]['options'] ?? []) as $opt) {
                $oid = (string)($opt['id'] ?? '');
                if ($oid !== '') {
                    foreach ($getReachableSignposts($oid) as $childCx => $childNum) {
                        $found[$childCx] = $childNum;
                    }
                }
            }
        }
    }
    unset($reachVisiting[$segId]);
    asort($found);
    $reachMemo[$segId] = $found;
    return $found;
};

/**
 * Helper Closure: `$formatSignpostRangeLabel(array $nums, bool $withVerb = true): string`
 * -----------------------------------------------------------------------------
 * Formats `[2, 3, ..., 19]` into `"Signposts #2–#19 live"` (or `[5]` into
 * `"Signpost #5 lives"`) so readers immediately see where skipped Signpost
 * numbers are located!
 */
$formatSignpostRangeLabel = static function (array $nums, bool $withVerb = true): string {
    $clean = array_values(array_unique(array_map('intval', $nums)));
    sort($clean);
    if (empty($clean)) {
        return '';
    }
    if (count($clean) === 1) {
        return 'Signpost #' . $clean[0] . ($withVerb ? ' lives' : '');
    }
    $minN = $clean[0];
    $maxN = $clean[count($clean) - 1];
    $isContiguous = ($clean === range($minN, $maxN));
    if ($isContiguous) {
        return 'Signposts #' . $minN . '–#' . $maxN . ($withVerb ? ' live' : '');
    }
    return 'Signposts #' . implode(', #', $clean) . ($withVerb ? ' live' : '');
};

// Walk the Active Timeline Rail from `$mapRootSegId` using `$effectiveMapChoices`:
//   - Records `$activeRailCrossroads[$cxId] = true` for every Signpost on the Active Rail.
//   - Records `$activeRailConvergences[$entryFp] = true` ONLY for Shared Convergence sections
//     reachable along the Active Rail (hiding partial sub-branch convergences like Rhode Island
//     in `nichole` when Shenandoah Farm is selected, or Admiral Center in `waystation` when
//     Full Seattle Exodus is selected!).
//   - Records `$tuckedDrawersByCx[$cxId]` grouping skipped sub-branch Signposts under the exact
//     unselected Option (`Option 1`, `Option 2`, ...) where they live!
$activeRailCrossroads   = [];
$activeRailConvergences = [];
$tuckedDrawersByCx      = [];
$walkVisitedCx          = [];

$followConvergenceChain = null;
$visitActiveCrossroads  = null;

$followConvergenceChain = static function (?string $startRjFp) use (
    &$followConvergenceChain,
    &$visitActiveCrossroads,
    &$activeRailConvergences,
    $convergenceNodes
): void {
    $curFp = $startRjFp;
    $seenFp = [];
    while ($curFp !== null && $curFp !== '' && isset($convergenceNodes[$curFp]) && empty($seenFp[$curFp])) {
        $seenFp[$curFp] = true;
        $activeRailConvergences[$curFp] = true;
        $cNode = $convergenceNodes[$curFp];
        if (!empty($cNode['next_crossroads_id'])) {
            $visitActiveCrossroads((string)$cNode['next_crossroads_id']);
        }
        $curFp = $cNode['flows_into_rejoin'] ?? null;
    }
};

$visitActiveCrossroads = static function (string $cxId) use (
    &$visitActiveCrossroads,
    &$followConvergenceChain,
    &$activeRailCrossroads,
    &$tuckedDrawersByCx,
    &$walkVisitedCx,
    $mapCrossroadsById,
    $mapSignpostNumById,
    $mapSegmentsMap,
    $mapPathsMap,
    $segmentSlices,
    $effectiveMapChoices,
    $getReachableSignposts
): void {
    if ($cxId === '' || !isset($mapCrossroadsById[$cxId]) || !empty($walkVisitedCx[$cxId])) {
        return;
    }
    $walkVisitedCx[$cxId] = true;
    $activeRailCrossroads[$cxId] = true;

    $cxDef = $mapCrossroadsById[$cxId];
    $opts  = is_array($cxDef['options'] ?? null) ? $cxDef['options'] : [];
    $chosenId = (string)($effectiveMapChoices[$cxId] ?? '');
    $matchedChosenOpt = null;
    foreach ($opts as $oChk) {
        if ((string)($oChk['id'] ?? '') === $chosenId && $chosenId !== '') {
            $matchedChosenOpt = $oChk;
            break;
        }
    }

    if ($matchedChosenOpt !== null) {
        // Case A: Reader (or Default Path) has chosen `$chosenId` at this Signpost.
        // Future Signposts reachable from `$chosenId` belong downstream; any Signpost reachable ONLY
        // from an unchosen sibling option gets tucked into `$tuckedDrawersByCx[$cxId]`!
        $futureFromChosen = $getReachableSignposts($chosenId);
        $claimedInThisDrawer = [];

        foreach ($opts as $optIdx => $optItem) {
            $oid = (string)($optItem['id'] ?? '');
            if ($oid === '' || $oid === $chosenId) {
                continue;
            }
            $reachOther = $getReachableSignposts($oid);
            $exclusiveMap = [];
            foreach ($reachOther as $rCxId => $rNum) {
                if (!isset($futureFromChosen[$rCxId]) && !isset($claimedInThisDrawer[$rCxId])) {
                    $exclusiveMap[$rCxId] = $rNum;
                    $claimedInThisDrawer[$rCxId] = true;
                }
            }
            if (!empty($exclusiveMap)) {
                asort($exclusiveMap);
                $tuckedDrawersByCx[$cxId][] = [
                    'option_num'    => $optIdx + 1,
                    'option_id'     => $oid,
                    'option_label'  => (string)($optItem['label'] ?? $oid),
                    'signposts_map' => $exclusiveMap,
                ];
            }
        }

        // Advance down `$chosenId`!
        $chosenSlice = $segmentSlices[$chosenId] ?? ['parts' => [], 'flows_into_rejoin' => null];
        if ($chosenSlice['flows_into_rejoin'] !== null) {
            $followConvergenceChain((string)$chosenSlice['flows_into_rejoin']);
        } else {
            $nextCx = trim((string)($mapSegmentsMap[$chosenId]['next_crossroads_id'] ?? ($mapPathsMap[$chosenId]['next_crossroads_id'] ?? '')));
            if ($nextCx !== '') {
                $visitActiveCrossroads($nextCx);
            }
        }
    } else {
        // Case B: No option chosen yet at `$cxId` (fresh device on a purpose-built Crossroads novel).
        // Universal downstream Signposts = intersection across ALL options of `$cxId`.
        // Option-specific sub-branches = `Reachable(opt) \ UniversalIntersection`.
        $universalMap = null;
        foreach ($opts as $optItem) {
            $oid = (string)($optItem['id'] ?? '');
            if ($oid === '') {
                continue;
            }
            $rMap = $getReachableSignposts($oid);
            if ($universalMap === null) {
                $universalMap = $rMap;
            } else {
                $universalMap = array_intersect_key($universalMap, $rMap);
            }
        }
        if ($universalMap === null) {
            $universalMap = [];
        }

        $claimedInThisDrawer = [];
        foreach ($opts as $optIdx => $optItem) {
            $oid = (string)($optItem['id'] ?? '');
            if ($oid === '') {
                continue;
            }
            $rMap = $getReachableSignposts($oid);
            $exclusiveMap = [];
            foreach ($rMap as $rCxId => $rNum) {
                if (!isset($universalMap[$rCxId]) && !isset($claimedInThisDrawer[$rCxId])) {
                    $exclusiveMap[$rCxId] = $rNum;
                    $claimedInThisDrawer[$rCxId] = true;
                }
            }
            if (!empty($exclusiveMap)) {
                asort($exclusiveMap);
                $tuckedDrawersByCx[$cxId][] = [
                    'option_num'    => $optIdx + 1,
                    'option_id'     => $oid,
                    'option_label'  => (string)($optItem['label'] ?? $oid),
                    'signposts_map' => $exclusiveMap,
                ];
            }
        }

        // Follow any direct convergence targets from immediate leaf options (such as Option 1 in `waystation`
        // or all 3 options in `cedar-run`), plus ensure universal post-convergence Signposts stay on the Active Rail.
        foreach ($opts as $optItem) {
            $oid = (string)($optItem['id'] ?? '');
            $oSlice = $segmentSlices[$oid] ?? ['parts' => [], 'flows_into_rejoin' => null];
            if ($oSlice['flows_into_rejoin'] !== null) {
                $followConvergenceChain((string)$oSlice['flows_into_rejoin']);
            }
        }
        asort($universalMap);
        foreach ($universalMap as $uCxId => $uNum) {
            $visitActiveCrossroads((string)$uCxId);
        }
    }
};

$rootSlice = $segmentSlices[$mapRootSegId] ?? ['parts' => [], 'flows_into_rejoin' => null];
$rootFirstCxId = trim((string)($mapSegmentsMap[$mapRootSegId]['next_crossroads_id'] ?? ($mapCrossroadsArr[0]['id'] ?? '')));
if ($rootSlice['flows_into_rejoin'] !== null) {
    $followConvergenceChain((string)$rootSlice['flows_into_rejoin']);
} elseif ($rootFirstCxId !== '') {
    $visitActiveCrossroads($rootFirstCxId);
}

// Count total tucked sub-branch drawers on the current view so we only show the
// "Show Hidden Sub-Branches" toggle button when at least one drawer exists!
$totalTuckedDrawerCount = 0;
foreach ($tuckedDrawersByCx as $dList) {
    $totalTuckedDrawerCount += count($dList);
}

// Build compact `cx1:opt1,cx2:opt2` shareable route token for "Copy My Route Link".
$sharePairs = [];
foreach ($effectiveMapChoices as $sk => $sv) {
    if (isset($mapCrossroadsById[(string)$sk]) && isset($mapPathsMap[(string)$sv])) {
        $sharePairs[] = $sk . ':' . $sv;
    }
}
$shareChoicesQuery = !empty($sharePairs) ? ('?choices=' . rawurlencode(implode(',', $sharePairs))) : '';
$shareRoutePath    = '/' . $seriesSlug . '/story-map' . $shareChoicesQuery;

/**
 * Helper Closure: `$renderMapPartsList(array $parts, array $linkChoiceAttrs = []): void`
 * -----------------------------------------------------------------------------
 * Renders a compact, accessible list of scene links with word count, reading
 * minutes, and an `Illustrated` badge when artwork exists.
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
    $isJumpSub = !empty($linkChoiceAttrs['is_subbranch_jump']);
    ?>
    <ul role="list" class="rs-story-map-parts">
        <?php foreach ($parts as $pItem):
            $pHref   = $resolvePartHref($pItem);
            $pTitle  = (string)($pItem['part_title'] ?? 'Scene');
            $pChap   = (string)($pItem['_chap_title'] ?? '');
            $pHasImg = !empty($pItem['image']) || !empty($pItem['images']);
            $pWords  = (int)($pItem['word_count'] ?? 0);
            $pMins   = (int)($pItem['reading_minutes'] ?? ($pWords > 0 ? max(1, (int)ceil($pWords / 250)) : 0));
            $finalHref = $pHref;
            if (!empty($linkChoiceAttrs['path_id']) && !empty($linkChoiceAttrs['cx_id']) && strpos($finalHref, '?') === false) {
                $finalHref .= '?cx=' . rawurlencode((string)$linkChoiceAttrs['cx_id'])
                    . '&path=' . rawurlencode((string)$linkChoiceAttrs['path_id'])
                    . ($isJumpSub ? '&jump=1' : '');
            }
        ?>
            <li class="rs-story-map-part-item" data-map-filter-item>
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
 * Renders a clickable anchor badge when the target convergence section is on
 * the current Active Rail (or a plain badge when inside an inactive drawer).
 */
$renderRejoinBadge = static function (?string $rejoinFp) use ($convergenceNodes, $activeRailConvergences): void {
    if ($rejoinFp === null || !isset($convergenceNodes[$rejoinFp])) {
        return;
    }
    $targetNode = $convergenceNodes[$rejoinFp];
    $labelTitle = $targetNode['first_part_title'];
    if ($targetNode['first_era_title'] !== '') {
        $labelTitle = $targetNode['first_era_title'] . ' — ' . $labelTitle;
    }
    if (!empty($activeRailConvergences[$rejoinFp])):
        $anchorHref = '#' . $targetNode['anchor_id'];
        ?>
        <div class="rs-story-map-rejoin-pill-wrap">
            <a href="<?php echo htmlspecialchars($anchorHref); ?>" data-no-spa="true" class="rs-story-map-rejoin-pill">
                <i class="ph ph-arrows-merge" aria-hidden="true"></i>
                <span>Rejoins Shared Storyline: <strong><?php echo htmlspecialchars($labelTitle); ?></strong> &darr;</span>
            </a>
        </div>
        <?php
    else:
        ?>
        <div class="rs-story-map-rejoin-pill-wrap">
            <span class="rs-story-map-rejoin-pill">
                <i class="ph ph-arrows-merge" aria-hidden="true"></i>
                <span>Merges Into: <strong><?php echo htmlspecialchars($labelTitle); ?></strong></span>
            </span>
        </div>
        <?php
    endif;
};

/**
 * Helper Closure: `$renderSingleSignpostCard(string $cxId, bool $isInsideSubDrawer = false, string $parentOptionContext = '')`
 * -----------------------------------------------------------------------------
 * Renders one Signpost card (`Signpost #N`) with:
 *   - Fixed Signpost `#N` badge + optional `Sub-Branch of ...` pill when inside a collapsed drawer
 *   - Two clear buttons per Option:
 *       1. `Select Route` (updates the Story Map in place without leaving `/story-map`!)
 *       2. `Read From Here` (activates the route and opens that chapter immediately!)
 *   - `Original Storyline` badge on options belonging to `default_path`
 *   - Strict `"Your Current Choice"` highlight ONLY when `$isInsideSubDrawer === false`!
 *   - Collapsed full-width Sub-Branch Drawers at the bottom of the card noting exactly which
 *     skipped Signpost numbers live inside which unselected Option!
 */
$renderedActiveCxSet = [];
$renderSingleSignpostCard = null;
$renderSingleSignpostCard = static function (
    string $cxId,
    bool $isInsideSubDrawer = false,
    string $parentOptionContext = ''
) use (
    &$renderSingleSignpostCard,
    $mapCrossroadsById,
    $mapSignpostNumById,
    $mapPathsMap,
    $mapSegmentsMap,
    $segmentSlices,
    $effectiveMapChoices,
    $isPreviewingDefaultOnFreshDevice,
    $defaultChoicesMap,
    $defaultPathLabel,
    $tuckedDrawersByCx,
    $cdnBaseUrl,
    $seriesSlug,
    $totalSignpostsCount,
    $formatSignpostRangeLabel,
    $renderMapPartsList,
    $renderRejoinBadge
): void {
    if ($cxId === '' || !isset($mapCrossroadsById[$cxId])) {
        return;
    }
    $cxObj       = $mapCrossroadsById[$cxId];
    $signpostNum = (int)($mapSignpostNumById[$cxId] ?? 1);
    $cxOptions   = is_array($cxObj['options'] ?? null) ? $cxObj['options'] : [];
    $cxDirs      = (count($cxOptions) >= 4) ? 4 : ((count($cxOptions) === 3) ? 3 : 2);
    // Use 3-way visual emblem for 3+ options when 4-way PNG is SVG-only, or matching 2/3-way PNG.
    $emblemDirs  = ($cxDirs >= 3) ? 3 : 2;
    $cxLogoUrl   = rtrim((string)$cdnBaseUrl, '/') . "/raggiesoft-books/images/logos/story-crossroads-logo-{$emblemDirs}way-512.png";
    $chosenOptId = !$isInsideSubDrawer ? (string)($effectiveMapChoices[$cxId] ?? '') : '';

    // Map `option_id => tucked drawer metadata` so unselected option cards can show a helpful badge
    // ("Signposts #2–#19 live on this route") right inside the option card as well!
    $tuckedByOptId = [];
    if (!$isInsideSubDrawer && !empty($tuckedDrawersByCx[$cxId])) {
        foreach ($tuckedDrawersByCx[$cxId] as $tdInfo) {
            $tuckedByOptId[$tdInfo['option_id']] = $tdInfo;
        }
    }

    $optCount = count($cxOptions);
    $gridColsClass = $optCount >= 4
        ? 'is-four-col'
        : ($optCount === 3 ? 'is-three-col' : 'is-two-col');
    ?>
    <section id="rs-map-signpost-<?php echo htmlspecialchars($cxId); ?>"
             class="rs-map-signpost-card<?php echo $isInsideSubDrawer ? ' is-subbranch-card' : ''; ?>"
             data-map-signpost-card
             data-signpost-num="<?php echo $signpostNum; ?>">
        <div class="rs-map-signpost-header">
            <div class="rs-map-signpost-top">
                <img src="<?php echo htmlspecialchars($cxLogoUrl); ?>" alt="" aria-hidden="true" width="44" height="44" loading="lazy" class="rs-map-signpost-emblem">
                <div style="min-width: 0; flex: 1;">
                    <div class="rs-map-signpost-kicker-row">
                        <span class="rs-map-signpost-num">Signpost #<?php echo $signpostNum; ?></span>
                        <?php if ($isInsideSubDrawer && $parentOptionContext !== ''): ?>
                            <span class="rs-map-subbranch-origin-pill">
                                <i class="ph ph-git-branch" aria-hidden="true"></i>
                                <span>Sub-Branch of <?php echo htmlspecialchars($parentOptionContext); ?></span>
                            </span>
                        <?php endif; ?>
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

        <div class="rs-map-options-grid <?php echo $gridColsClass; ?>">
            <?php foreach ($cxOptions as $optIdx => $cxOpt):
                $optId         = (string)($cxOpt['id'] ?? '');
                $optLabel      = (string)($cxOpt['label'] ?? '');
                $optSub        = (string)($cxOpt['subtitle'] ?? '');
                $isChosen      = (!$isInsideSubDrawer && $chosenOptId !== '' && $chosenOptId === $optId);
                $isDefaultOpt  = !empty($cxOpt['is_default_path']) || (($defaultChoicesMap[$cxId] ?? '') === $optId);
                $optSlice      = $segmentSlices[$optId] ?? ['parts' => [], 'flows_into_rejoin' => null];
                $optParts      = $optSlice['parts'];
                $optRjFp       = $optSlice['flows_into_rejoin'];

                // When clicking inside an inactive Sub-Branch Drawer, use `fallback_choices` (`?jump=1`) so
                // every required upstream choice activates cleanly; on the Active Rail, use `required_choices`
                // so earlier diamond choices remain untouched!
                $ancSourceField = $isInsideSubDrawer ? 'fallback_choices' : 'required_choices';
                $rawAncMap = $mapPathsMap[$optId][$ancSourceField]
                    ?? ($mapSegmentsMap[$optId][$ancSourceField]
                    ?? ($mapPathsMap[$optId]['required_choices']
                    ?? ($mapSegmentsMap[$optId]['required_choices'] ?? [])));
                $fullChoicesMap = [];
                if (is_array($rawAncMap) || is_object($rawAncMap)) {
                    foreach ((array)$rawAncMap as $rk => $rv) {
                        $fullChoicesMap[(string)$rk] = (string)$rv;
                    }
                }
                $fullChoicesMap[$cxId] = $optId;
                $reqJsonStr = (string)json_encode($fullChoicesMap, JSON_UNESCAPED_SLASHES);

                $jumpSuffix = $isInsideSubDrawer ? '&jump=1' : '';
                // Action 1: In-Place Story Map selection (`Select Route` -> stays on `/<series>/story-map`)!
                $selectOnMapHref = '/' . $seriesSlug . '/story-map?cx=' . rawurlencode($cxId) . '&path=' . rawurlencode($optId) . $jumpSuffix;
                // Action 2: Jump directly into chapter prose (`Read From Here`)!
                $entryHref = (string)($cxOpt['entry_url'] ?? ('/' . $seriesSlug . '/toc'));
                $readFromHereHref = $entryHref . (strpos($entryHref, '?') === false ? '?' : '&') . 'cx=' . rawurlencode($cxId) . '&path=' . rawurlencode($optId) . $jumpSuffix;

                $tuckedHere = $tuckedByOptId[$optId] ?? null;
                $tuckedNumsHere = $tuckedHere ? array_values($tuckedHere['signposts_map']) : [];
                $openDetailsByDefault = $isChosen || (!$isInsideSubDrawer && $totalSignpostsCount <= 4);
                $chosenBadgeLabel = ($isChosen && $isPreviewingDefaultOnFreshDevice)
                    ? ($defaultPathLabel . ' (Active Default)')
                    : 'Your Current Choice';
            ?>
                <article class="rs-map-option-card<?php echo $isChosen ? ' is-chosen' : ''; ?>" data-map-option-card>
                    <div class="rs-map-option-top">
                        <div class="rs-map-option-badges">
                            <span class="rs-map-opt-num">Option <?php echo (int)($optIdx + 1); ?></span>
                            <?php if ($isChosen): ?>
                                <span class="rs-map-chosen-pill">
                                    <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
                                    <span><?php echo htmlspecialchars($chosenBadgeLabel); ?></span>
                                </span>
                            <?php endif; ?>
                            <?php if ($isDefaultOpt && !($isChosen && $isPreviewingDefaultOnFreshDevice)): ?>
                                <span class="rs-map-default-pill" title="Part of the story route as originally written before Story Crossroads branches were added">
                                    <i class="ph ph-bookmark-simple" aria-hidden="true"></i>
                                    <span><?php echo htmlspecialchars($defaultPathLabel); ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="rs-map-option-title"><?php echo htmlspecialchars($optLabel); ?></h3>
                        <?php if ($optSub !== ''): ?>
                            <p class="rs-map-option-desc"><?php echo htmlspecialchars($optSub); ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($tuckedNumsHere)): ?>
                        <div class="rs-map-subbranch-hint">
                            <i class="ph ph-git-fork" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($formatSignpostRangeLabel($tuckedNumsHere, true)); ?> on this route (tucked in drawer below)</span>
                        </div>
                    <?php endif; ?>

                    <div class="rs-map-option-actions">
                        <?php if (!$isChosen || $isPreviewingDefaultOnFreshDevice): ?>
                            <a href="<?php echo htmlspecialchars($selectOnMapHref); ?>"
                               data-story-path="<?php echo htmlspecialchars($optId); ?>"
                               data-story-crossroads="<?php echo htmlspecialchars($cxId); ?>"
                               data-story-book="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
                               data-story-required-choices="<?php echo htmlspecialchars($reqJsonStr, ENT_QUOTES, 'UTF-8'); ?>"
                               class="rs-btn rs-btn-primary rs-map-read-btn">
                                <i class="ph ph-check-circle" aria-hidden="true"></i>
                                <span><?php echo ($isChosen && $isPreviewingDefaultOnFreshDevice) ? 'Lock In This Route' : 'Select Route on Map'; ?></span>
                            </a>
                        <?php else: ?>
                            <span class="rs-map-selected-state-btn" aria-current="true">
                                <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
                                <span>Route Selected</span>
                            </span>
                        <?php endif; ?>

                        <a href="<?php echo htmlspecialchars($readFromHereHref); ?>"
                           data-story-path="<?php echo htmlspecialchars($optId); ?>"
                           data-story-crossroads="<?php echo htmlspecialchars($cxId); ?>"
                           data-story-book="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
                           data-story-required-choices="<?php echo htmlspecialchars($reqJsonStr, ENT_QUOTES, 'UTF-8'); ?>"
                           class="rs-btn <?php echo ($isChosen && !$isPreviewingDefaultOnFreshDevice) ? 'rs-btn-primary' : ''; ?> rs-map-read-btn">
                            <i class="ph ph-book-open" aria-hidden="true"></i>
                            <span>Read From Here &rarr;</span>
                        </a>
                    </div>

                    <?php if (!empty($optParts)): ?>
                        <details class="rs-map-branch-details"<?php echo $openDetailsByDefault ? ' open' : ''; ?>>
                            <summary class="rs-map-branch-summary">
                                <span>
                                    <i class="ph ph-list-bullets" aria-hidden="true"></i>
                                    <span><?php echo count($optParts); ?> <?php echo $isChosen ? 'Connecting / Exclusive' : 'Exclusive'; ?> <?php echo count($optParts) === 1 ? 'Scene' : 'Scenes'; ?> on This Route</span>
                                </span>
                                <i class="ph ph-caret-down toc-caret" aria-hidden="true"></i>
                            </summary>
                            <div class="rs-map-branch-body">
                                <?php
                                $renderMapPartsList($optParts, [
                                    'path_id'           => $optId,
                                    'cx_id'             => $cxId,
                                    'book_slug'         => (string)$seriesSlug,
                                    'req_json'          => $reqJsonStr,
                                    'is_subbranch_jump' => $isInsideSubDrawer,
                                ]);
                                ?>
                            </div>
                        </details>
                    <?php endif; ?>

                    <?php $renderRejoinBadge($optRjFp); ?>
                </article>
            <?php endforeach; ?>
        </div>

        <?php
        // Render collapsed Full-Width Sub-Branch Drawers for any unselected option(s) on this Signpost
        // that own downstream Signposts, explicitly noting where those skipped Signpost numbers live!
        if (!$isInsideSubDrawer && !empty($tuckedDrawersByCx[$cxId])):
            foreach ($tuckedDrawersByCx[$cxId] as $drawerGroup):
                $dOptNum   = (int)$drawerGroup['option_num'];
                $dOptLabel = (string)$drawerGroup['option_label'];
                $dMap      = $drawerGroup['signposts_map'];
                $dNums     = array_values($dMap);
                $rangeText = $formatSignpostRangeLabel($dNums, true);
                $originCtx = 'Signpost #' . $signpostNum . ' • Option ' . $dOptNum;
        ?>
            <details class="rs-map-subbranch-drawer" data-map-subbranch-drawer>
                <summary class="rs-map-subbranch-summary">
                    <span class="rs-map-subbranch-summary-main">
                        <i class="ph ph-git-fork" aria-hidden="true"></i>
                        <span>
                            <strong><?php echo htmlspecialchars($rangeText); ?> inside Option <?php echo $dOptNum; ?></strong>
                            <span class="rs-map-subbranch-opt-quote">(<?php echo htmlspecialchars($dOptLabel); ?>)</span>
                        </span>
                    </span>
                    <span class="rs-map-subbranch-summary-cta">
                        <span>Browse &amp; Jump (<?php echo count($dMap); ?>)</span>
                        <i class="ph ph-caret-down toc-caret" aria-hidden="true"></i>
                    </span>
                </summary>
                <div class="rs-map-subbranch-body">
                    <p class="rs-map-subbranch-intro">
                        These downstream forks only appear during reading when <strong>Option <?php echo $dOptNum; ?></strong> is active above. Switching devices or exploring ahead? Pick <strong>Select Route on Map</strong> or <strong>Read From Here</strong> on any fork below to jump straight there with all earlier choices set automatically.
                    </p>
                    <div class="rs-map-subbranch-list">
                        <?php foreach ($dMap as $subCxId => $subCxNum): ?>
                            <?php $renderSingleSignpostCard((string)$subCxId, true, $originCtx); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </details>
        <?php
            endforeach;
        endif;
        ?>
    </section>
    <?php
};

/**
 * Helper Closure: `$renderActiveRailFromCrossroads(string $startCxId)`
 * -----------------------------------------------------------------------------
 * Walks along the Active Rail from `$startCxId`, rendering each active Signpost
 * until the branch either hits a Shared Convergence section (rendered in exact
 * chronological order below) or ends.
 */
$renderActiveRailFromCrossroads = null;
$renderActiveRailFromCrossroads = static function (string $cxId) use (
    &$renderActiveRailFromCrossroads,
    &$renderedActiveCxSet,
    $activeRailCrossroads,
    $mapCrossroadsById,
    $mapSegmentsMap,
    $mapPathsMap,
    $segmentSlices,
    $effectiveMapChoices,
    $renderSingleSignpostCard
): void {
    if (
        $cxId === '' ||
        empty($activeRailCrossroads[$cxId]) ||
        !isset($mapCrossroadsById[$cxId]) ||
        !empty($renderedActiveCxSet[$cxId])
    ) {
        return;
    }
    $renderedActiveCxSet[$cxId] = true;
    $renderSingleSignpostCard($cxId, false, '');

    $chosenId = (string)($effectiveMapChoices[$cxId] ?? '');
    if ($chosenId !== '' && isset($mapSegmentsMap[$chosenId])) {
        $chosenSlice = $segmentSlices[$chosenId] ?? ['parts' => [], 'flows_into_rejoin' => null];
        if ($chosenSlice['flows_into_rejoin'] === null) {
            $nextCx = trim((string)($mapSegmentsMap[$chosenId]['next_crossroads_id'] ?? ($mapPathsMap[$chosenId]['next_crossroads_id'] ?? '')));
            if ($nextCx !== '' && !empty($activeRailCrossroads[$nextCx])) {
                $renderActiveRailFromCrossroads($nextCx);
            }
        }
    }
};
?>

<style>
/* ============================================================================
 * FULL STORY MAP STYLES (`sophia/story-map.php`)
 * Uses Ocean View Reader CSS Custom Properties (`--rs-*`) so Light, Dark, and
 * Sepia reading modes maintain >= 4.5:1 high-contrast legibility everywhere.
 * ============================================================================ */
.rs-story-map-page {
    max-width: 1360px;
    width: 100%;
    margin: 0 auto;
}
.rs-story-map-stats-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 0.75rem;
    margin-bottom: 1.15rem;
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
.rs-story-map-powerbar {
    background: var(--rs-surface);
    border: 1px solid var(--rs-border);
    border-radius: 12px;
    padding: 0.95rem 1.1rem;
    margin-bottom: 1.35rem;
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
}
.rs-story-map-search-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.65rem;
}
.rs-story-map-search-wrap {
    position: relative;
    flex: 1 1 260px;
    display: flex;
    align-items: center;
}
.rs-story-map-search-wrap > i {
    position: absolute;
    left: 0.8rem;
    color: var(--rs-text-muted);
    pointer-events: none;
    font-size: 1rem;
}
.rs-story-map-search-input {
    width: 100%;
    padding: 0.55rem 0.85rem 0.55rem 2.3rem;
    border-radius: 8px;
    border: 1px solid var(--rs-border);
    background: var(--rs-bg);
    color: var(--rs-text);
    font-size: 0.9rem;
    font-family: inherit;
}
.rs-story-map-search-input:focus {
    outline: 2px solid var(--rs-primary);
    outline-offset: 1px;
}
.rs-story-map-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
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
    container-type: inline-size;
    background: var(--rs-surface);
    border: 2px solid rgba(227, 178, 124, 0.45);
    border-radius: 14px;
    padding: 1.3rem 1.4rem;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
}
.rs-map-signpost-card.is-subbranch-card {
    background: var(--rs-bg);
    border: 1px solid var(--rs-border);
    border-left: 4px solid rgba(227, 178, 124, 0.65);
    box-shadow: none;
    padding: 1.05rem 1.15rem;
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
    padding: 0.14rem 0.55rem;
    border-radius: 999px;
    background: rgba(227, 178, 124, 0.18);
    color: var(--rs-primary);
}
.rs-map-subbranch-origin-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.28rem;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.13rem 0.55rem;
    border-radius: 999px;
    background: var(--rs-surface);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-muted);
}
.rs-map-signpost-kicker {
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--rs-text-muted);
}
.rs-map-signpost-title {
    margin: 0;
    font-size: 1.22rem;
    line-height: 1.3;
    color: var(--rs-text);
}
.rs-map-signpost-prompt {
    margin: 0.6rem 0 0 0;
    font-size: 0.93rem;
    line-height: 1.56;
    color: var(--rs-text);
    opacity: 0.92;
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
    gap: 1.1rem;
}
/* Container-aware breakpoints measure the actual Signpost card width (accounting for
 * the 310px left sidebar AND nested Sub-Branch Drawer padding) rather than raw window width,
 * and arrange 4-way Signposts in a balanced 2x2 grid so cards never squeeze or leave an orphan! */
@container (min-width: 620px) {
    .rs-map-options-grid.is-two-col,
    .rs-map-options-grid.is-three-col,
    .rs-map-options-grid.is-four-col {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@container (min-width: 980px) {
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
    gap: 0.72rem;
}
.rs-map-signpost-card.is-subbranch-card .rs-map-option-card {
    background: var(--rs-surface);
}
.rs-map-option-card.is-chosen {
    border: 2px solid var(--rs-primary);
    box-shadow: 0 0 0 2px rgba(227, 178, 124, 0.14);
}
.rs-map-option-badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.42rem;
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
.rs-map-default-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.71rem;
    font-weight: 700;
    padding: 0.11rem 0.48rem;
    border-radius: 999px;
    background: var(--rs-surface);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-muted);
}
.rs-map-option-title {
    margin: 0 0 0.35rem 0;
    font-size: 1.03rem;
    line-height: 1.32;
    color: var(--rs-text);
}
.rs-map-option-desc {
    margin: 0;
    font-size: 0.87rem;
    line-height: 1.52;
    color: var(--rs-text-muted);
}
.rs-map-subbranch-hint {
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--rs-primary);
    padding: 0.35rem 0.6rem;
    border-radius: 8px;
    background: rgba(227, 178, 124, 0.1);
    border: 1px dashed rgba(227, 178, 124, 0.45);
}
.rs-map-option-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
}
.rs-map-read-btn {
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    font-size: 0.82rem;
    font-weight: 700;
    padding: 0.44rem 0.82rem;
}
.rs-map-selected-state-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.8rem;
    font-weight: 800;
    padding: 0.42rem 0.75rem;
    border-radius: 8px;
    background: rgba(227, 178, 124, 0.16);
    border: 1px solid rgba(227, 178, 124, 0.5);
    color: var(--rs-primary);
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
.rs-map-subbranch-drawer {
    margin-top: 1rem;
    border: 1px dashed rgba(227, 178, 124, 0.6);
    border-radius: 11px;
    background: var(--rs-bg);
    overflow: hidden;
}
.rs-map-subbranch-summary {
    padding: 0.78rem 1rem;
    cursor: pointer;
    list-style: none;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
    font-size: 0.87rem;
    color: var(--rs-text);
    background: rgba(227, 178, 124, 0.09);
    user-select: none;
}
.rs-map-subbranch-summary-main {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    min-width: 0;
    flex: 1;
}
.rs-map-subbranch-summary-main > i {
    color: var(--rs-primary);
    font-size: 1.05rem;
    flex-shrink: 0;
}
.rs-map-subbranch-opt-quote {
    color: var(--rs-text-muted);
    font-weight: 600;
}
.rs-map-subbranch-summary-cta {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.8rem;
    font-weight: 800;
    color: var(--rs-primary);
    white-space: nowrap;
}
.rs-map-subbranch-body {
    padding: 0.95rem 1rem 1.05rem 1rem;
    border-top: 1px solid var(--rs-border);
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
}
.rs-map-subbranch-intro {
    margin: 0;
    font-size: 0.84rem;
    line-height: 1.5;
    color: var(--rs-text-muted);
}
.rs-map-subbranch-list {
    display: flex;
    flex-direction: column;
    gap: 0.95rem;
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
a.rs-story-map-rejoin-pill:hover {
    background: rgba(227, 178, 124, 0.22);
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
                Interactive branching guide to <?php echo htmlspecialchars($mapSeriesTitle); ?> &bull; Select your route on the map or jump straight to any scene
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
    <nav aria-label="Table of Contents View Mode" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1.1rem; margin-bottom: 1.15rem; border-radius: 10px; background: var(--rs-surface); border: 1px solid var(--rs-border);">
        <div style="font-size: 0.88rem; color: var(--rs-text-muted); line-height: 1.48;">
            <strong style="color: var(--rs-text);">Switching devices or exploring ahead?</strong> Use <strong>Select Route on Map</strong> to dial in your choices right here—sub-branches unfold automatically when their parent branch is selected—or tap <strong>Read From Here</strong> to jump straight into any scene.
        </div>
        <div style="display: inline-flex; flex-wrap: wrap; gap: 0.45rem;">
            <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/toc" class="rs-path-pill" style="text-decoration: none;">
                <i class="ph ph-list" aria-hidden="true"></i>
                <span>My Current Route</span>
            </a>
            <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/story-map" aria-current="page" class="rs-path-pill is-active" style="text-decoration: none;">
                <i class="ph ph-check-circle" aria-hidden="true"></i>
                <span>Full Story Map</span>
            </a>
        </div>
    </nav>

    <!-- SECTION 3: AT-A-GLANCE BRANCHING SCALE CARDS -->
    <div class="rs-story-map-stats-bar" aria-label="Story Crossroads Scale Summary">
        <div class="rs-story-map-stat-card">
            <span class="rs-story-map-stat-num"><?php echo number_format(count($activeRailCrossroads)); ?> / <?php echo number_format($totalSignpostsCount); ?></span>
            <span class="rs-story-map-stat-label">Active / Total Signposts</span>
        </div>
        <div class="rs-story-map-stat-card">
            <span class="rs-story-map-stat-num"><?php echo number_format($totalOptionRoutesCount); ?></span>
            <span class="rs-story-map-stat-label">Selectable Story Options</span>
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

    <!-- SECTION 4: QUICK-JUMP FILTER, ORIGINAL STORYLINE PRESET, & SUB-BRANCH CONTROLS -->
    <div class="rs-story-map-powerbar" role="region" aria-label="Story Map Quick-Jump and Route Controls">
        <?php if ($hasDefaultPath):
            $defaultChoicesJson = (string)json_encode($defaultChoicesMap, JSON_UNESCAPED_SLASHES);
        ?>
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--rs-border);">
                <div style="font-size: 0.86rem; color: var(--rs-text-muted); line-height: 1.45; flex: 1 1 280px;">
                    <strong style="color: var(--rs-text);">
                        <i class="ph ph-bookmark-simple" aria-hidden="true" style="color: var(--rs-primary);"></i>
                        <?php echo htmlspecialchars($defaultPathLabel); ?> Available:
                    </strong>
                    <?php echo htmlspecialchars($defaultPathDesc !== '' ? $defaultPathDesc : 'Follow the story route as it was originally written before Story Crossroads branches were added.'); ?>
                </div>
                <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/story-map?path=default"
                   data-story-path="default"
                   data-story-book="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
                   data-story-required-choices="<?php echo htmlspecialchars($defaultChoicesJson, ENT_QUOTES, 'UTF-8'); ?>"
                   class="rs-btn <?php echo ($isCurrentlyOnDefaultPath && !$isPreviewingDefaultOnFreshDevice) ? '' : 'rs-btn-primary'; ?>"
                   style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.83rem; font-weight: 700; padding: 0.45rem 0.9rem; white-space: nowrap;">
                    <i class="ph <?php echo ($isCurrentlyOnDefaultPath && !$isPreviewingDefaultOnFreshDevice) ? 'ph-check-circle' : 'ph-compass'; ?>" aria-hidden="true"></i>
                    <span><?php echo ($isCurrentlyOnDefaultPath && !$isPreviewingDefaultOnFreshDevice) ? ($defaultPathLabel . ' Selected') : ('Select ' . $defaultPathLabel); ?></span>
                </a>
            </div>
        <?php endif; ?>

        <div class="rs-story-map-search-row">
            <div class="rs-story-map-search-wrap">
                <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                <input type="search"
                       id="rs-story-map-filter-input"
                       class="rs-story-map-search-input"
                       placeholder="Quick-jump: filter by city, character, scene title, or Signpost #..."
                       aria-label="Filter Story Map signposts, branches, and scenes"
                       oninput="window.rsFilterStoryMap && window.rsFilterStoryMap(this.value)">
            </div>
            <span id="rs-story-map-filter-status" aria-live="polite" style="font-size: 0.82rem; font-weight: 700; color: var(--rs-primary);"></span>
        </div>

        <div class="rs-story-map-toolbar">
            <span style="font-size: 0.83rem; color: var(--rs-text-muted);">
                <i class="ph-fill ph-check-circle" aria-hidden="true" style="color: var(--rs-primary);"></i>
                <?php if ($isPreviewingDefaultOnFreshDevice): ?>
                    Showing <strong><?php echo htmlspecialchars($defaultPathLabel); ?></strong> by default; first-time readers starting at Chapter 1 still choose at each Signpost.
                <?php else: ?>
                    Only forks along your active trail appear on the main rail; skipped forks tuck inside their parent option.
                <?php endif; ?>
            </span>

            <div style="display: inline-flex; flex-wrap: wrap; gap: 0.45rem;">
                <?php if (!empty($sharePairs)): ?>
                    <button type="button"
                            class="rs-btn"
                            data-share-path="<?php echo htmlspecialchars($shareRoutePath, ENT_QUOTES, 'UTF-8'); ?>"
                            onclick="var btn=this,rel=btn.getAttribute('data-share-path')||'',full=window.location.origin+rel;if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(full).then(function(){var sp=btn.querySelector('span');if(sp){var old=sp.textContent;sp.textContent='Route Link Copied!';setTimeout(function(){sp.textContent=old;},2200);}});}"
                            style="font-size: 0.8rem; font-weight: 600; padding: 0.4rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="ph ph-link" aria-hidden="true"></i>
                        <span>Copy My Route Link</span>
                    </button>
                <?php endif; ?>

                <?php if ($totalTuckedDrawerCount > 0): ?>
                    <button type="button"
                            class="rs-btn"
                            onclick="var drs=document.querySelectorAll('.rs-story-map-page details.rs-map-subbranch-drawer');var anyClosed=false;drs.forEach(function(d){if(!d.open)anyClosed=true;});drs.forEach(function(d){d.open=anyClosed;});var sp=this.querySelector('span');if(sp)sp.textContent=anyClosed?'Hide Inactive Sub-Branches':'Show All Sub-Branches';"
                            style="font-size: 0.8rem; font-weight: 600; padding: 0.4rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="ph ph-git-fork" aria-hidden="true"></i>
                        <span>Show All Sub-Branches</span>
                    </button>
                <?php endif; ?>

                <button type="button"
                        class="rs-btn"
                        onclick="var ds=document.querySelectorAll('.rs-story-map-page details.rs-map-branch-details');var anyClosed=false;ds.forEach(function(d){if(!d.open)anyClosed=true;});ds.forEach(function(d){d.open=anyClosed;});var sp=this.querySelector('span');if(sp)sp.textContent=anyClosed?'Collapse Scene Lists':'Expand Scene Lists';"
                        style="font-size: 0.8rem; font-weight: 600; padding: 0.4rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <i class="ph ph-list-bullets" aria-hidden="true"></i>
                    <span>Expand Scene Lists</span>
                </button>

                <?php if ($hasSavedChoices): ?>
                    <a href="/<?php echo htmlspecialchars((string)$seriesSlug); ?>/story-map?path=reset"
                       data-story-path="reset"
                       data-story-book="<?php echo htmlspecialchars((string)$seriesSlug); ?>"
                       class="rs-btn"
                       style="text-decoration: none; font-size: 0.8rem; font-weight: 600; padding: 0.4rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <i class="ph ph-arrows-counter-clockwise" aria-hidden="true"></i>
                        <span>Reset Choices</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- SECTION 5: ACTIVE TIMELINE RAIL (OPENING TRUNK -> ACTIVE SIGNPOSTS -> VIABLE CONVERGENCES) -->
    <div class="rs-story-map-rail" id="rs-story-map-rail">
        <!-- 5A. Shared Opening Storyline (`__root__`) -->
        <?php if (!empty($rootSlice['parts'])): ?>
            <section class="rs-map-trunk-card" aria-labelledby="rs-map-opening-heading" data-map-trunk-card>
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

        <!-- 5B. Active Signpost Chain Starting at Signpost #1 -->
        <?php
        if ($rootFirstCxId !== '') {
            $renderActiveRailFromCrossroads($rootFirstCxId);
        }
        ?>

        <!-- 5C. Viable Shared Convergence Storyline Sections & Their Downstream Active Signposts -->
        <?php
        $seenConvergenceEraTitles = [];
        foreach ($convergenceNodes as $convEntryFp => $convNode):
            if (empty($activeRailConvergences[$convEntryFp])) {
                continue;
            }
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
            <section id="<?php echo htmlspecialchars($convNode['anchor_id']); ?>" class="rs-map-convergence-card" data-map-trunk-card>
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
            if ($convNextCxId !== '') {
                $renderActiveRailFromCrossroads($convNextCxId);
            }
            ?>
        <?php endforeach; ?>
    </div>
</div>

<script>
/*
 * Client-Side Quick-Jump Filter for `/<series>/story-map` (`window.rsFilterStoryMap`):
 *   Lets readers switching devices type any city, character, Signpost number ("#14" or "14"),
 *   or scene title to auto-open matching collapsed Sub-Branch Drawers and scene lists in real time,
 *   restoring collapsed state cleanly when the filter box is cleared.
 */
window.rsFilterStoryMap = function (rawQuery) {
    var page = document.querySelector('.rs-story-map-page');
    if (!page) return;
    var q = String(rawQuery || '').trim().toLowerCase();
    var statusEl = document.getElementById('rs-story-map-filter-status');

    var drawers = page.querySelectorAll('details.rs-map-subbranch-drawer');
    var sceneDetails = page.querySelectorAll('details.rs-map-branch-details');
    var topSignposts = page.querySelectorAll('#rs-story-map-rail > section[data-map-signpost-card]');
    var trunkCards = page.querySelectorAll('#rs-story-map-rail > section[data-map-trunk-card]');

    if (!q) {
        topSignposts.forEach(function (el) { el.style.display = ''; });
        trunkCards.forEach(function (el) { el.style.display = ''; });
        page.querySelectorAll('.is-subbranch-card').forEach(function (el) { el.style.display = ''; });
        drawers.forEach(function (d) {
            d.style.display = '';
            if (d.hasAttribute('data-pre-filter-open')) {
                d.open = d.getAttribute('data-pre-filter-open') === '1';
                d.removeAttribute('data-pre-filter-open');
            }
        });
        sceneDetails.forEach(function (d) {
            if (d.hasAttribute('data-pre-filter-open')) {
                d.open = d.getAttribute('data-pre-filter-open') === '1';
                d.removeAttribute('data-pre-filter-open');
            }
        });
        if (statusEl) statusEl.textContent = '';
        return;
    }

    drawers.forEach(function (d) {
        if (!d.hasAttribute('data-pre-filter-open')) {
            d.setAttribute('data-pre-filter-open', d.open ? '1' : '0');
        }
    });
    sceneDetails.forEach(function (d) {
        if (!d.hasAttribute('data-pre-filter-open')) {
            d.setAttribute('data-pre-filter-open', d.open ? '1' : '0');
        }
    });

    var matchCount = 0;

    trunkCards.forEach(function (card) {
        var hit = (card.textContent || '').toLowerCase().indexOf(q) !== -1;
        card.style.display = hit ? '' : 'none';
        if (hit) {
            matchCount++;
            card.querySelectorAll('details.rs-map-branch-details').forEach(function (d) { d.open = true; });
        }
    });

    topSignposts.forEach(function (spCard) {
        var subDrawers = spCard.querySelectorAll('details.rs-map-subbranch-drawer');
        var anySubHit = false;

        subDrawers.forEach(function (dr) {
            var subCards = dr.querySelectorAll('.is-subbranch-card');
            var drawerHit = false;
            subCards.forEach(function (sc) {
                var scHit = (sc.textContent || '').toLowerCase().indexOf(q) !== -1;
                sc.style.display = scHit ? '' : 'none';
                if (scHit) {
                    drawerHit = true;
                    matchCount++;
                    sc.querySelectorAll('details.rs-map-branch-details').forEach(function (d) { d.open = true; });
                }
            });
            dr.style.display = drawerHit ? '' : 'none';
            if (drawerHit) {
                dr.open = true;
                anySubHit = true;
            }
        });

        /* Check the parent Signpost's own header & options (excluding nested sub-drawer text). */
        var headerText = '';
        var hdr = spCard.querySelector('.rs-map-signpost-header');
        var grid = spCard.querySelector(':scope > .rs-map-options-grid');
        if (hdr) headerText += hdr.textContent || '';
        if (grid) headerText += ' ' + (grid.textContent || '');
        var ownHit = headerText.toLowerCase().indexOf(q) !== -1;
        if (ownHit) {
            matchCount++;
            if (grid) {
                grid.querySelectorAll('details.rs-map-branch-details').forEach(function (d) {
                    if ((d.textContent || '').toLowerCase().indexOf(q) !== -1) d.open = true;
                });
            }
        }
        spCard.style.display = (ownHit || anySubHit) ? '' : 'none';
    });

    if (statusEl) {
        statusEl.textContent = matchCount === 0
            ? 'No matching branches or scenes'
            : (matchCount + (matchCount === 1 ? ' match' : ' matches'));
    }
};
</script>
