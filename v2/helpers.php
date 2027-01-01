<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/helpers.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     This helper library supplies clean, reusable PHP functions to our three
 *     `v0.2` page views (`library-v2.php`, `overview-v2.php`, and `reader-v2.php`):
 *       1. **Deterministic Image Cache-Busting (`rsBooksV2AssetUrl`)**:
 *          Appends `?v=<mtime36>` from `data/image-versions.json` (compiled by
 *          `paige.php`) so Safari and iOS Home Screen PWAs immediately fetch
 *          regenerated scene plates instead of showing stale cached artwork.
 *       2. **Catalog, Story Arcs & Soundtrack Lookup**:
 *          Reads `catalog.json`, `story-arcs.json`, `library-stats.json`, and
 *          `engine-room-records/catalog.json` directly from local NVMe disk
 *          (falling back gracefully to `assets.raggiesoft.com`).
 *       3. **Manuscript Compilation & Decision-Spread Resolution**:
 *          Evaluates Story Crossroads `@if-path` / `image_by_path` / `theme_by_path`
 *          directives, compiles Markdown via `StardustParsedown`, numbers every
 *          literary `<p>` with `data-bc-para="N"` for exact Book spread resume,
 *          and builds full-page Story Crossroads or Parallel Perspectives cards!
 * =============================================================================
 */

declare(strict_types=1);

/**
 * HTML-escapes any string safely in UTF-8.
 */
function rsBooksV2Esc(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Resolves any relative asset path or `{{CDN}}` token to a full CDN URL,
 * automatically appending deterministic `?v=<mtime36>` from `data/image-versions.json`
 * so Safari PWA caches never serve outdated illustrations.
 */
function rsBooksV2AssetUrl(string $rawPath, string $cdnBaseUrl, string $basePath): string
{
    static $versionMap = null;
    if ($versionMap === null) {
        $verFile = $basePath . '/data/image-versions.json';
        $versionMap = is_file($verFile)
            ? (json_decode((string)@file_get_contents($verFile), true) ?: [])
            : [];
    }

    $trimmed = trim(str_replace(['{{CDN}}', '{{cms}}'], $cdnBaseUrl, $rawPath));
    if ($trimmed === '') {
        return '';
    }

    $cleanNoHash = (string)preg_replace('/#.*$/', '', $trimmed);
    if (!str_starts_with($cleanNoHash, 'http://') && !str_starts_with($cleanNoHash, 'https://')) {
        $rel = ltrim($cleanNoHash, '/');
        if (
            !str_starts_with($rel, 'raggiesoft-') &&
            !str_starts_with($rel, 'engine-room-records/') &&
            !str_starts_with($rel, 'common/') &&
            !str_starts_with($rel, 'fonts/')
        ) {
            $rel = 'raggiesoft-books/images/scenes/' . (string)preg_replace('#^scenes/#', '', $rel);
        }
        $fullUrl = rtrim($cdnBaseUrl, '/') . '/' . $rel;
    } else {
        $fullUrl = $cleanNoHash;
        $prefix = rtrim($cdnBaseUrl, '/') . '/';
        $rel = str_starts_with($fullUrl, $prefix) ? substr($fullUrl, strlen($prefix)) : '';
    }

    if ($rel !== '' && !str_contains($fullUrl, '?')) {
        $keySlash = '/' . ltrim($rel, '/');
        $ver = $versionMap[$rel] ?? ($versionMap[$keySlash] ?? '');
        if ($ver !== '') {
            $fullUrl .= '?v=' . rawurlencode((string)$ver);
        }
    }
    return $fullUrl;
}

/**
 * Loads a JSON manifest from local `raggiesoft-assets` NVMe storage first,
 * falling back to HTTPS CDN if absent.
 */
function rsBooksV2LoadAssetJson(string $relAssetPath, string $localServerRoot, string $cdnBaseUrl): array
{
    $rel = ltrim($relAssetPath, '/');
    $localFile = rtrim($localServerRoot, '/') . '/raggiesoft-assets/' . $rel;
    if (is_file($localFile)) {
        $raw = @file_get_contents($localFile);
    } else {
        $raw = @file_get_contents(rtrim($cdnBaseUrl, '/') . '/' . $rel);
    }
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Flattens an Era -> Chapter -> Part hierarchy into an ordered array of part
 * entries so we can compute `partIndex`, `partTotal`, `prevUrl`, and `nextUrl`.
 */
function rsBooksV2FlattenParts(array $eras): array
{
    $flat = [];
    foreach ($eras as $era) {
        $eraTitle = (string)($era['era_title'] ?? '');
        foreach (($era['chapters'] ?? []) as $chap) {
            $chapTitle = (string)($chap['chap_title'] ?? '');
            foreach (($chap['parts'] ?? []) as $part) {
                $part['_era_title'] = $eraTitle;
                $part['_chap_title'] = $chapTitle;
                $flat[] = $part;
            }
        }
    }
    return $flat;
}

/**
 * Resolves `audio:` frontmatter slugs (e.g. `the-stardust-engine/1996-ad-astra/01-escape-velocity`
 * or direct `.mp3` paths) into structured soundtrack items (`autoplay: false`).
 */
function rsBooksV2ResolveAudioTracks(
    array $rawAudioSpecs,
    string $localServerRoot,
    string $cdnBaseUrl,
    string $fallbackCoverUrl
): array {
    if (empty($rawAudioSpecs)) {
        return [];
    }

    static $musicCatalog = null;
    if ($musicCatalog === null) {
        $musicCatalog = rsBooksV2LoadAssetJson(
            'engine-room-records/catalog.json',
            $localServerRoot,
            $cdnBaseUrl
        );
    }

    $tracksOut = [];
    foreach ($rawAudioSpecs as $spec) {
        $clean = trim((string)$spec);
        if ($clean === '') {
            continue;
        }

        if (str_ends_with(strtolower($clean), '.mp3') || str_starts_with($clean, 'http')) {
            $url = str_starts_with($clean, 'http')
                ? $clean
                : rtrim($cdnBaseUrl, '/') . '/' . ltrim($clean, '/');
            $tracksOut[] = [
                'title'    => ucwords(str_replace(['-', '_'], ' ', pathinfo($clean, PATHINFO_FILENAME))),
                'artist'   => 'Engine Room Records',
                'audioUrl' => $url,
                'lyricUrl' => '',
                'coverUrl' => $fallbackCoverUrl
            ];
            continue;
        }

        /* Match `<artist>/<album>/<trackFile>` against Engine Room Records `catalog.json` */
        $segs = array_values(array_filter(explode('/', ltrim($clean, '/'))));
        $matched = false;
        if (count($segs) >= 2 && is_array($musicCatalog)) {
            $albums = isset($musicCatalog['albums']) && is_array($musicCatalog['albums'])
                ? $musicCatalog['albums']
                : $musicCatalog;
            foreach ($albums as $alb) {
                if (!is_array($alb)) continue;
                $albSlug = (string)($alb['slug'] ?? ($alb['id'] ?? ''));
                $artSlug = (string)($alb['artistSlug'] ?? ($alb['artist_slug'] ?? ''));
                if (
                    ($artSlug !== '' && $segs[0] !== $artSlug && !str_contains($albSlug, $segs[0])) ||
                    (isset($segs[1]) && $albSlug !== '' && $segs[1] !== $albSlug && !str_contains($albSlug, $segs[1]))
                ) {
                    continue;
                }
                $wantTrack = $segs[2] ?? '';
                foreach (($alb['tracks'] ?? []) as $tr) {
                    $fn = (string)($tr['fileName'] ?? ($tr['slug'] ?? ''));
                    if ($wantTrack === '' || $fn === $wantTrack || str_contains($fn, $wantTrack)) {
                        $audioRel = (string)($tr['audioUrl'] ?? ($tr['mp3'] ?? "engine-room-records/artists/{$artSlug}/{$albSlug}/mp3/{$fn}.mp3"));
                        $vttRel = (string)($tr['lyricsVtt'] ?? "engine-room-records/artists/{$artSlug}/{$albSlug}/lyrics/{$fn}.vtt");
                        $covRel = (string)($alb['coverUrl'] ?? ($alb['cover'] ?? ''));
                        $tracksOut[] = [
                            'title'    => (string)($tr['title'] ?? $fn),
                            'artist'   => (string)($alb['artist'] ?? 'Engine Room Records'),
                            'audioUrl' => str_starts_with($audioRel, 'http') ? $audioRel : rtrim($cdnBaseUrl, '/') . '/' . ltrim($audioRel, '/'),
                            'lyricUrl' => str_starts_with($vttRel, 'http') ? $vttRel : rtrim($cdnBaseUrl, '/') . '/' . ltrim($vttRel, '/'),
                            'coverUrl' => $covRel !== ''
                                ? (str_starts_with($covRel, 'http') ? $covRel : rtrim($cdnBaseUrl, '/') . '/' . ltrim($covRel, '/'))
                                : $fallbackCoverUrl
                        ];
                        $matched = true;
                        break 2;
                    }
                }
            }
        }

        if (!$matched && count($segs) >= 3) {
            [$aSlug, $alSlug, $tSlug] = [$segs[0], $segs[1], pathinfo($segs[2], PATHINFO_FILENAME)];
            $tracksOut[] = [
                'title'    => ucwords(str_replace(['-', '_'], ' ', $tSlug)),
                'artist'   => ucwords(str_replace('-', ' ', $aSlug)),
                'audioUrl' => rtrim($cdnBaseUrl, '/') . "/engine-room-records/artists/{$aSlug}/{$alSlug}/mp3/{$tSlug}.mp3",
                'lyricUrl' => rtrim($cdnBaseUrl, '/') . "/engine-room-records/artists/{$aSlug}/{$alSlug}/lyrics/{$tSlug}.vtt",
                'coverUrl' => $fallbackCoverUrl
            ];
        }
    }

    return $tracksOut;
}

/**
 * Compiles raw Markdown (with YAML frontmatter + Story Crossroads conditionals)
 * into clean HTML5 using `StardustParsedown`, adding `data-bc-para="N"` onto
 * top-level paragraphs for exact Book page spread resume.
 */
function rsBooksV2CompileChapter(
    string $rawMarkdown,
    array $activeSegmentIdSet,
    string $cdnBaseUrl,
    string $basePath
): array {
    $normalized = str_replace("\r\n", "\n", $rawMarkdown);
    $fm = [
        'title'          => '',
        'date'           => '',
        'realm_time'     => '',
        'start_time'     => '',
        'timezone'       => '',
        'location'       => '',
        'pov'            => '',
        'theme'          => '',
        'images'         => [],
        'imageAlts'      => [],
        'audio'          => [],
        'backstage'      => [],
        'transit'        => [],
        'image_by_path'  => [],
        'alt_by_path'    => [],
        'theme_by_path'  => []
    ];

    $body = $normalized;
    if (preg_match('/^---\s*\n([\s\S]*?)\n---\s*\n?/s', $normalized, $m)) {
        $body = substr($normalized, strlen($m[0]));
        $lines = explode("\n", $m[1]);
        $listKey = null;
        $mapKey = null;
        $mapSubKey = null;

        $unquote = static function (string $v): string {
            $t = trim($v);
            if (
                (str_starts_with($t, '"') && str_ends_with($t, '"')) ||
                (str_starts_with($t, "'") && str_ends_with($t, "'"))
            ) {
                $t = substr($t, 1, -1);
            }
            return str_replace(['\"', "\'", '\$'], ['"', "'", '$'], $t);
        };

        foreach ($lines as $rawLine) {
            $indented = ($rawLine !== '' && ($rawLine[0] === ' ' || $rawLine[0] === "\t"));
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) continue;

            if ($indented && $mapKey !== null) {
                if (str_starts_with($line, '-') && $mapSubKey !== null) {
                    $item = $unquote(substr($line, 1));
                    if ($item !== '') {
                        if ($mapKey === 'image_by_path') $fm['image_by_path'][$mapSubKey][] = $item;
                        if ($mapKey === 'image_alt_by_path') $fm['alt_by_path'][$mapSubKey][] = $item;
                    }
                    continue;
                }
                if (str_contains($line, ':')) {
                    [$sk, $sv] = explode(':', $line, 2);
                    $sk = trim($sk, "\"' \t");
                    $sv = trim($sv);
                    if ($sv === '') {
                        $mapSubKey = $sk;
                    } else {
                        $mapSubKey = null;
                        $cleanSv = $unquote($sv);
                        if ($mapKey === 'image_by_path') $fm['image_by_path'][$sk][] = $cleanSv;
                        elseif ($mapKey === 'image_alt_by_path') $fm['alt_by_path'][$sk][] = $cleanSv;
                        elseif ($mapKey === 'theme_by_path') $fm['theme_by_path'][$sk] = $cleanSv;
                    }
                    continue;
                }
            }

            if (str_starts_with($line, '-') && $listKey !== null) {
                $item = $unquote(substr($line, 1));
                if ($item === '') continue;
                if ($listKey === 'image' || $listKey === 'images') $fm['images'][] = $item;
                elseif ($listKey === 'image_alt' || $listKey === 'image_alts') $fm['imageAlts'][] = $item;
                elseif (in_array($listKey, ['audio', 'backstage', 'transit'], true)) $fm[$listKey][] = $item;
                continue;
            }

            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $k = trim($k);
                $v = trim($v);
                $mapKey = null;
                $mapSubKey = null;
                if ($v === '') {
                    if (in_array($k, ['image_by_path', 'image_alt_by_path', 'theme_by_path'], true)) {
                        $mapKey = $k;
                        $listKey = null;
                    } else {
                        $listKey = $k;
                    }
                    continue;
                }
                $listKey = null;

                /* Inline YAML array `[a, b]` */
                if (str_starts_with($v, '[') && str_ends_with($v, ']')) {
                    $inner = trim(substr($v, 1, -1));
                    $items = $inner === '' ? [] : array_filter(array_map($unquote, explode(',', $inner)));
                    if ($k === 'image' || $k === 'images') $fm['images'] = array_merge($fm['images'], $items);
                    elseif ($k === 'image_alt' || $k === 'image_alts') $fm['imageAlts'] = array_merge($fm['imageAlts'], $items);
                    elseif (in_array($k, ['audio', 'backstage', 'transit'], true)) $fm[$k] = array_merge($fm[$k], $items);
                    continue;
                }

                $cleanV = $unquote($v);
                if (in_array($k, ['title', 'date', 'realm_time', 'start_time', 'timezone', 'location', 'pov', 'theme'], true)) {
                    $fm[$k] = $cleanV;
                } elseif ($k === 'image' || $k === 'images') {
                    $fm['images'][] = $cleanV;
                } elseif ($k === 'image_alt' || $k === 'image_alts') {
                    $fm['imageAlts'][] = $cleanV;
                } elseif (in_array($k, ['audio', 'backstage', 'transit'], true)) {
                    $fm[$k][] = $cleanV;
                }
            }
        }
    }

    $matchesExpr = static function (string $expr) use ($activeSegmentIdSet): bool {
        foreach (array_filter(array_map('trim', explode(',', $expr))) as $tok) {
            if (str_starts_with($tok, '!')) {
                $neg = trim(substr($tok, 1));
                if ($neg !== '' && empty($activeSegmentIdSet[$neg])) return true;
            } elseif (!empty($activeSegmentIdSet[$tok])) {
                return true;
            }
        }
        return false;
    };

    /* Apply Story Crossroads path-aware frontmatter overrides */
    foreach ($fm['image_by_path'] as $expr => $imgs) {
        if ($matchesExpr((string)$expr) && !empty($imgs)) {
            $fm['images'] = $imgs;
            if (!empty($fm['alt_by_path'][$expr])) {
                $fm['imageAlts'] = $fm['alt_by_path'][$expr];
            }
            break;
        }
    }
    foreach ($fm['theme_by_path'] as $expr => $th) {
        if ($matchesExpr((string)$expr) && $th !== '') {
            $fm['theme'] = (string)$th;
            break;
        }
    }

    /* Evaluate up to 8 nested passes of `@if-path` / `@if-not-path` prose blocks */
    $blockPattern = '/^[ \t]*<!--[ \t]*@(if-path|if-not-path):\s*([^>]+?)[ \t]*-->[ \t]*\R([\s\S]*?)(?:^[ \t]*<!--[ \t]*@else[ \t]*-->[ \t]*\R([\s\S]*?))?^[ \t]*<!--[ \t]*@endif[ \t]*-->[ \t]*\R?/m';
    for ($pass = 0; $pass < 8; $pass++) {
        $count = 0;
        $body = (string)preg_replace_callback(
            $blockPattern,
            static function (array $mm) use ($matchesExpr, &$count): string {
                if (str_contains($mm[3], '@if-path:') || str_contains($mm[3], '@if-not-path:')) {
                    return $mm[0];
                }
                $count++;
                $hit = $matchesExpr($mm[2]);
                $takeThen = ($mm[1] === 'if-not-path') ? !$hit : $hit;
                return $takeThen ? (string)$mm[3] : (string)($mm[4] ?? '');
            },
            $body
        );
        if ($count === 0) break;
    }

    /* Convert inline `[schedule:agency/route|...]` tokens into accessible study-drawer triggers */
    $body = (string)preg_replace_callback(
        '/^\[schedule:([^\]]+)\]$/mi',
        static function (array $sm): string {
            $spec = trim($sm[1]);
            $routeId = strtoupper(trim(explode('|', $spec)[0] ?? 'Transit'));
            $safeSpec = rsBooksV2Esc($spec);
            return '<div class="rs-transit-inline-ticket"><div><strong>Pocket Transit Timetable</strong> • <span>'
                . rsBooksV2Esc($routeId)
                . '</span></div><button type="button" class="bc-btn bc-btn-primary" data-bc-open-transit="'
                . $safeSpec
                . '">View Schedule</button></div>';
        },
        $body
    );

    /* Compile Markdown via `StardustParsedown` */
    require_once $basePath . '/includes/classes/stardust-parsedown.php';
    $parsedown = new StardustParsedown();
    if (method_exists($parsedown, 'setSafeMode')) {
        $parsedown->setSafeMode(false);
    }
    $html = $parsedown->text($body);

    /* Stamp `<p data-bc-para="N">` onto literary paragraphs for exact Book spread resume */
    $paraCounter = 0;
    $html = (string)preg_replace_callback(
        '/<p(\s[^>]*)?>/i',
        static function (array $pm) use (&$paraCounter): string {
            $attrs = $pm[1] ?? '';
            if (str_contains($attrs, 'data-bc-para=')) {
                return $pm[0];
            }
            $idx = $paraCounter++;
            return '<p data-bc-para="' . $idx . '"' . $attrs . '>';
        },
        $html
    );

    /* Resolve frontmatter Hero image(s) with deterministic `?v=` cache-busting */
    $resolvedHeroes = [];
    foreach ($fm['images'] as $i => $rawImg) {
        $url = rsBooksV2AssetUrl((string)$rawImg, $cdnBaseUrl, $basePath);
        if ($url !== '') {
            $resolvedHeroes[] = [
                'src' => $url,
                'alt' => (string)($fm['imageAlts'][$i] ?? ($fm['imageAlts'][0] ?? $fm['title']))
            ];
        }
    }

    $plainWords = str_word_count(strip_tags($html));

    return [
        'frontmatter' => $fm,
        'heroes'      => $resolvedHeroes,
        'html'        => $html,
        'wordCount'   => $plainWords
    ];
}

/**
 * Resolves the dismissible Book-Updated Table of Contents banner payload
 * (`Option 3` when a previous chapter title is known; `Option 1` fallback when
 * unknown) and searches the current `toc.json` hierarchy (including Story
 * Crossroads branches and attached Parallel Perspectives mini-novels) to check
 * if the chapter moved to a new URL.
 */
function rsBooksV2ResolveBookUpdatedNotice(
    array $tocManifest,
    array $effectiveEras,
    string $fromPath,
    string $prevTitle
): array {
    $normKey = static function (string $raw): string {
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $stripped = (string)preg_replace('/^(?:book|episode|era|chapter|part|scene)\s+\d+\s*[:\-–—]\s*/iu', '', trim($decoded));
        $alnum = (string)preg_replace('/[^a-z0-9]+/i', ' ', strtolower($stripped));
        return trim($alnum);
    };

    $extractSlug = static function (string $urlOrPath): string {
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

    $allParts = [];
    $seen = [];
    $collect = static function (array $erasList, string $prefix = '') use (&$allParts, &$seen): void {
        foreach ($erasList as $era) {
            $eName = trim((string)($era['era_title'] ?? ''));
            foreach (($era['chapters'] ?? []) as $chap) {
                $cName = trim((string)($chap['chap_title'] ?? ''));
                $loc = implode(' • ', array_values(array_filter([$prefix, $eName, $cName], static fn($s) => $s !== '')));
                foreach (($chap['parts'] ?? []) as $p) {
                    $fp = (string)($p['file_path'] ?? '');
                    if ($fp === '' || isset($seen[$fp])) {
                        continue;
                    }
                    $seen[$fp] = true;
                    $url = (string)($p['url'] ?? '');
                    if (str_starts_with($url, '/raggiesoft-books/books')) {
                        $url = substr($url, strlen('/raggiesoft-books/books'));
                    }
                    $pTitle = trim(html_entity_decode((string)($p['part_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $allParts[] = [
                        'url'      => $url,
                        'title'    => $pTitle !== '' ? $pTitle : $cName,
                        'location' => $loc,
                    ];
                }
            }
        }
    };

    $collect($effectiveEras);
    if (is_array($tocManifest['eras'] ?? null)) $collect($tocManifest['eras']);
    if (is_array($tocManifest['trunk_eras'] ?? null)) $collect($tocManifest['trunk_eras']);
    foreach (($tocManifest['segments'] ?? []) as $seg) {
        if (is_array($seg['eras'] ?? null)) $collect($seg['eras']);
    }
    foreach (($tocManifest['paths'] ?? []) as $pth) {
        if (is_array($pth['eras'] ?? null)) $collect($pth['eras']);
    }
    foreach (($tocManifest['perspectives'] ?? []) as $grp) {
        foreach (($grp['tracks'] ?? []) as $tr) {
            if (is_array($tr['eras'] ?? null)) {
                $collect($tr['eras'], trim((string)($tr['short_label'] ?? ($tr['label'] ?? ''))));
            }
        }
    }

    $relocated = null;
    $wantKey = $normKey($prevTitle);
    if (strlen($wantKey) >= 4) {
        foreach ($allParts as $cand) {
            if ($normKey($cand['title']) === $wantKey && $cand['url'] !== '') {
                $relocated = $cand;
                break;
            }
        }
    }
    if ($relocated === null && $fromPath !== '') {
        $wantSlug = $extractSlug($fromPath);
        if ($wantSlug !== '') {
            $wantWords = str_replace('-', ' ', $wantSlug);
            foreach ($allParts as $cand) {
                if (($extractSlug($cand['url']) === $wantSlug || $normKey($cand['title']) === $wantWords) && $cand['url'] !== '') {
                    $relocated = $cand;
                    break;
                }
            }
        }
    }

    $cleanPrev = trim($prevTitle);
    $hasTitle = ($cleanPrev !== '');
    return [
        'hasTitle'  => $hasTitle,
        'heading'   => $hasTitle ? 'This Book Was Recently Updated' : 'This Book Has Been Updated',
        'body'      => $hasTitle
            ? "Since your last visit, this book was updated, so “{$cleanPrev}” may have been relocated or removed. Please use the Table of Contents below to find your place."
            : "This book's chapters were recently updated, so the chapter you were reading may have been relocated or removed. Please choose a chapter from the Table of Contents below to continue reading.",
        'relocated' => $relocated,
    ];
}
