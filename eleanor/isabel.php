<?php
/**
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR NEW DEVELOPERS (100-LEVEL JAVASCRIPT / WEB INTRO)
 * =============================================================================
 * File: eleanor/isabel.php
 * App:  RaggieSoft Book Reader (`https://books.raggiesoft.com`)
 *
 * WHAT IS THIS FILE? ("THE FRONT CONTROLLER / MASTER ROUTER")
 *   If you have only built static HTML/JS websites before, you might expect a
 *   URL like `https://books.raggiesoft.com/katie/toc` to correspond to a physical
 *   folder named `/katie/toc/index.html` on the server. Instead, RaggieSoft Book
 *   Reader has over 2,500 URLs—and ZERO database servers!
 *
 *   How does one PHP file serve 2,500+ clean URLs?
 *   1. On the DigitalOcean server, Nginx (the web server software) uses a rule
 *      called `try_files`: if a requested URL matches a real static file on disk
 *      (like `/sw.js`, `/favicon.ico`, or `/scripts/pwa.js`), Nginx serves that
 *      file directly. Otherwise, Nginx forwards EVERY request to THIS single PHP
 *      script: `eleanor/isabel.php`!
 *   2. In web architecture, this pattern is called a **Front Controller** (similar
 *      to `app.get('*', ...)` in an Express.js server). Notice we deliberately avoid
 *      naming it `index.php` so automated bots scanning for WordPress/PHP defaults
 *      don't find predictable entrypoints.
 *   3. In Ocean View Archives lore, the platform modules are named after the four
 *      OVA Siblings:
 *        - **Eleanor** (`eleanor/`): The public-facing web gateway directory.
 *        - **Isabel** (`eleanor/isabel.php`): This Master Router!
 *        - **Sophia** (`sophia/`): The protected vault of page templates (`home.php`,
 *          `catalog.php`, `story-arcs.php`, `sidebar.php`, etc.).
 *        - **Oliver** (`sophia/oliver.php`): The dedicated Markdown novel reader pane.
 *
 * WHAT FEEDS INTO `isabel.php`?
 *   - `$_SERVER['REQUEST_URI']`: The URL path the visitor requested (e.g. `/rachel`).
 *   - `$_GET` & `$_COOKIE`: Query parameters (e.g. `?path=...`) and saved Story
 *     Crossroads choices (`rs_cx_<bookSlug>`).
 *   - Static JSON manifests compiled ahead-of-time by Paige (`paige.php`):
 *       * `data/settings.json` (CDN base URL & site name)
 *       * `data/routes/<seriesSlug>.json` (maps clean URLs -> `.md` file paths)
 *       * `raggiesoft-assets/raggiesoft-books/books/<seriesSlug>/toc.json` (full
 *         table of contents, word counts, illustrations, and Story Crossroads graph)
 *   - Raw `.md` manuscript files (prefetched from local NVMe disk or CDN so SEO
 *     tags in `<head>` can read YAML frontmatter before the body renders).
 *
 * WHAT VISIBLE UI / BEHAVIOR DOES IT PRODUCE?
 *   1. Sends HTTP `301 Moved Permanently` redirects for legacy or trailing-slash
 *      URLs so bookmarks never break and Google never indexes duplicate URLs.
 *   2. Sends a real HTTP `404 Not Found` status code (`http_response_code(404)`)
 *      when a book or chapter doesn't exist.
 *   3. Resolves interactive **Story Crossroads** choices (walking the branching
 *      segment graph from `__root__`) so the sidebar and Next/Previous buttons
 *      reflect the reader's chosen narrative route.
 *   4. Computes unique `<title>`, `<meta name="description">`, and OpenGraph /
 *      Twitter social preview cards (`<= 60` char title, `<= 155` char description).
 *   5. Sandwiches the matching `sophia/` view between `includes/components/headers/header.php`
 *      and `includes/components/footers/footer.php` to output a complete HTML5 page!
 *
 * CRITICAL PHP RULE ("HEADERS ALREADY SENT"):
 *   In HTTP, response headers (`header(...)`, `http_response_code(...)`, `setcookie(...)`)
 *   MUST be sent BEFORE a single byte of HTML or whitespace leaves the server.
 *   That is why `<?php` sits on Line 1, Column 1 with zero spaces above it, and no
 *   `echo` or `require_once header.php` happens until line ~920!
 * =============================================================================
 */

// =============================================================================
// STEP 1: SEND GLOBAL HTTP RESPONSE HEADERS
// =============================================================================
// Tell the browser the response is UTF-8 HTML5.
// Why `Cache-Control: no-cache` instead of `no-store`?
//   - `no-cache` tells the browser: "Check with the server (`304 Not Modified` / fresh HTML)
//     before reusing cached HTML so newly published chapters show up right away,
//     BUT allow the browser's instant Back/Forward Cache (bfcache) to work!"
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

// =============================================================================
// STEP 2: PARSE & CANONICALIZE THE INCOMING URL (`301` PERMANENT REDIRECTS)
// =============================================================================
// `$_SERVER` is a built-in PHP associative array containing web-server environment info.
// `parse_url(..., PHP_URL_PATH)` strips query strings (turning `/katie?arc=foo` into `/katie`),
// just like `new URL(req.url, 'https://...').pathname` in JavaScript!
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestUri = (is_string($rawPath) && $rawPath !== '') ? $rawPath : '/';

// 2A. Redirect `/book/<series>`, `/books/<series>`, or `/raggiesoft-books/<series>` URLs to `/<series>`.
//     HTTP status `301` means "Moved Permanently"—browsers and search engines automatically
//     update their saved URL to the new `Location:` header. `exit;` stops PHP immediately.
if (preg_match('#^/(?:raggiesoft-)?books?/(.+)$#', $requestUri, $legacyBookMatch)) {
    $cleanLegacyTarget = rtrim(ltrim($legacyBookMatch[1], '/'), '/');
    header('Location: /' . $cleanLegacyTarget, true, 301);
    exit;
}

// 2B. Strip trailing slashes on every route except the homepage `/` (`/katie/` -> `/katie`)
//     so search engines never treat `/katie` and `/katie/` as two competing duplicate pages.
if ($requestUri !== '/' && str_ends_with($requestUri, '/')) {
    header('Location: ' . rtrim($requestUri, '/'), true, 301);
    exit;
}

// 2B-2. Redirect any legacy `/luna-leo/the-delores-nightmare...` bookmark to `/luna-leo/the-clarissa-nightmare...`
//       so every pre-rename link resolves seamlessly in one permanent HTTP 301 hop!
if (str_starts_with($requestUri, '/luna-leo/the-delores-nightmare')) {
    $requestUriRenamed = '/luna-leo/the-clarissa-nightmare' . substr($requestUri, strlen('/luna-leo/the-delores-nightmare'));
    header('Location: ' . $requestUriRenamed, true, 301);
    exit;
}

// 2C. Canonicalize friendly or legacy platform aliases to their single official URL.
//     Notice PHP's associative array syntax `['key' => 'value']`—this works just like
//     a JavaScript `const platformAliasRedirects = { '/catalog': '/library', ... }` lookup map!
$platformAliasRedirects = [
    '/index.php'              => '/',
    '/isabel.php'             => '/',
    '/eleanor/isabel.php'     => '/',
    '/catalog'                => '/library',
    '/discover'               => '/library',
    '/crossroads'             => '/story-crossroads',
    '/perspectives'           => '/parallel-perspectives',
    '/table-of-illustrations' => '/illustrations',
    '/word-counts'            => '/stats',
    '/library-stats'          => '/stats',
    '/setup'                  => '/welcome',
];
if (isset($platformAliasRedirects[$requestUri])) {
    header('Location: ' . $platformAliasRedirects[$requestUri], true, 301);
    exit;
}

/**
 * 2D. Legacy Part-Slug Redirect Map (`$legacyPartRedirects`)
 * -----------------------------------------------------------------------------
 * When a chapter Part's YAML `title:` is edited (for example, to remove a real-world
 * street number or replace a real-world university dorm name with an in-universe VDU
 * landmark), `paige.php` generates a new URL slug from the updated title.
 * Mapping `oldSlug => newSlug` here ensures old links and bookmarks 301-redirect
 * in O(1) constant time (`isset(...)` hash lookup) instead of hitting a 404 page!
 */
$legacyPartRedirects = [
    // Katie & Nathaniel (Era 4 legacy slugs redirected to Graduation 2003 & Ten-Campus Summer Tour mainline)
    // Rachel (Parked Story Crossroads & unified Morning Hell / Decompression Day redirects back to linear mainline)
    '/rachel/the-end-of-hell/the-clarity-command-center'
        => '/rachel/the-end-of-hell/morning-hell',
    '/rachel/the-end-of-hell/the-clarity-command-center/part-1-the-broil-s-run-the-corporate-perimeter'
        => '/rachel/the-end-of-hell/morning-hell/part-3-the-broil-s-run-the-corporate-perimeter',
    '/rachel/the-end-of-hell/the-clarity-command-center/part-2-the-clarity-upgrade'
        => '/rachel/the-end-of-hell/morning-hell/part-4-the-clarity-upgrade',
    '/rachel/the-end-of-hell/the-clarity-command-center/part-3-the-software-payload-welcome-home'
        => '/rachel/the-end-of-hell/morning-hell/part-5-the-software-payload-the-physical-evidence',
    '/rachel/the-end-of-hell/the-clarity-command-center/part-4-the-pack-secures-the-perimeter'
        => '/rachel/the-end-of-hell/morning-hell/part-6-the-pack-secures-the-perimeter',
    '/rachel/the-end-of-hell/building-the-fortress/part-3-the-lost-sentinel-the-perimeter-holds'
        => '/rachel/the-end-of-hell/decompression-day/part-3-the-lost-sentinel-the-perimeter-holds',
    '/rachel/delores/the-first-fracture/part-2-the-tactical-hotel-night-the-christmas-flight-that-never-happened'
        => '/rachel/delores/the-first-fracture/part-2-the-tactical-hotel-night-the-christmas-flight-ultimatum',
    '/rachel/delores/the-first-fracture/part-3-the-canceled-flight-the-sixteen-word-lifeline'
        => '/rachel/delores/the-first-fracture/part-2-the-tactical-hotel-night-the-christmas-flight-ultimatum',
    '/rachel/delores/west-main-road/part-1-the-middletown-motel-the-five-foot-seven-tripwire'
        => '/rachel/delores/west-main-road/the-middletown-motel-route-60-north',
    '/rachel/delores/west-main-road/part-2-the-cleared-screen-route-60-north'
        => '/rachel/delores/west-main-road/the-middletown-motel-route-60-north',
    '/rachel/the-end-of-hell/the-pasco-lock/part-3-the-ascent-the-air-mattress-barricade-the-locked-bathroom'
        => '/rachel/the-end-of-hell/the-pasco-lock/part-3-the-ascent-stille-nacht',
    '/rachel/the-end-of-hell/the-pasco-lock/part-4-afraid-of-her-anger-stille-nacht'
        => '/rachel/the-end-of-hell/the-pasco-lock/part-3-the-ascent-stille-nacht',
    '/katie/seventeen-senior-year-greenway-court/drunken-new-year/part-4-purple-gowns-at-the-pavilion-pomp-and-circumstance-one-chance-strictly-for-wesley'
        => '/katie/seventeen-senior-year-greenway-court-the-ten-campus-summer-tour/drunken-new-year/part-5-cautious-ground-rules-wesley-s-cheer-under-the-canopy-staying-in-virginia',
    '/katie/seventeen-senior-year-greenway-court/drunken-new-year/part-4-purple-gowns-at-the-pavilion-pomp-and-circumstance-heather-s-apology'
        => '/katie/seventeen-senior-year-greenway-court-the-ten-campus-summer-tour/drunken-new-year/part-4-purple-gowns-at-the-pavilion-pomp-and-circumstance-heather-s-apology',
    '/katie/seventeen-senior-year-greenway-court/greenway-court-apartment-a6-the-square-closet-sanctuary/part-1-apartment-a6-on-greenway-court-dad-s-microwave-cart-across-the-hall-neighbors'
        => '/katie/seventeen-senior-year-greenway-court-the-ten-campus-summer-tour/apartment-a6-on-greenway-court-familiar-neighbors-across-the-hall/apartment-a6-on-greenway-court-dad-s-microwave-cart-across-the-hall-neighbors',
    '/katie/seventeen-senior-year-greenway-court/greenway-court-apartment-a6-the-square-closet-sanctuary/apartment-a6-on-greenway-court-dads-microwave-cart-across-the-hall-neighbors'
        => '/katie/seventeen-senior-year-greenway-court-the-ten-campus-summer-tour/apartment-a6-on-greenway-court-familiar-neighbors-across-the-hall/apartment-a6-on-greenway-court-dad-s-microwave-cart-across-the-hall-neighbors',
    '/katie/seventeen-senior-year-greenway-court/greenway-court-apartment-a6-the-square-closet-sanctuary/part-3-hurricane-isabel-two-layers-of-sandbags-at-greenway-court-two-weeks-at-dad-s-house-on-arvin-road'
        => '/katie/seventeen-senior-year-greenway-court-the-ten-campus-summer-tour/brenda-in-the-back-alley-the-square-closet-sanctuary-hurricane-isabel/part-2-hurricane-isabel-two-layers-of-sandbags-at-greenway-court-two-weeks-at-dad-s-house-on-arvin-road',

    // Luna & Leo (Era 7, Era 11 & Era 12): Legacy & parked Story Crossroads routes redirected to linear mainline titles
    '/luna-leo/senior-year-and-the-new-beginning/the-four-ticket-map/principal-bernard-s-final-class-the-four-ticket-map-the-npu-envelope'
        => '/luna-leo/senior-year-and-the-new-beginning/the-four-ticket-map/principal-bernard-s-final-class-the-four-ticket-map',
    '/luna-leo/the-end-of-the-line/a-grieving-departure/part-3-the-long-night-begins-the-feast-of-homecoming'
        => '/luna-leo/emerald-endings/king-street-station/part-2-the-long-night-begins-a-sanity-of-a-sponge-bath',
    '/luna-leo/emerald-endings/king-street-station/part-1-the-shattering-at-king-street-station'
        => '/luna-leo/emerald-endings/king-street-station/part-1-the-shattering-a-sanctuary-in-the-storm',
    '/luna-leo/emerald-endings/king-street-station/part-2-the-great-northern-tunnel-a-paper-shield'
        => '/luna-leo/emerald-endings/king-street-station/part-1-the-shattering-a-sanctuary-in-the-storm',
    '/luna-leo/emerald-endings/king-street-station/part-3-the-long-night-begins-a-sanity-of-a-sponge-bath'
        => '/luna-leo/emerald-endings/king-street-station/part-2-the-long-night-begins-a-sanity-of-a-sponge-bath',
    '/luna-leo/the-end-of-the-line/the-return-home/the-shadow-on-the-platform'
        => '/luna-leo/emerald-endings/homecoming-shadows/the-shadow-on-the-platform-luna-moves-into-leo-s-room',
    '/luna-leo/the-clarissa-nightmare/the-tutor/part-2-a-sleepless-resolve-a-fragile-normalcy'
        => '/luna-leo/the-clarissa-nightmare/the-tutor/part-2-a-sleepless-resolve-a-fragile-normalcy-the-forgotten-badge',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-2-printer-rage-guardianship-questions-and-a-forceful-kiss-leftovers-bus-schedules-and-locked-doors'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-2-printer-rage-guardianship-questions-and-the-flute-signal',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-1-the-hijacked-invite-luna-s-guardianship-fury'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-1-the-hijacked-plan-magnabyte-conflict',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-2-the-stolen-front-seat-friday-dinner-the-pull-out-sofa-line'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-1-the-hijacked-plan-magnabyte-conflict',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-3-saturday-kitchen-fury-the-second-guardianship-warning'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-1-the-hijacked-plan-magnabyte-conflict',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-4-saturday-under-siege-olivia-s-call-magnabyte-conflict'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-1-the-hijacked-plan-magnabyte-conflict',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-4-printer-rage-guardianship-questions-and-the-flute-signal'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-2-printer-rage-guardianship-questions-and-the-flute-signal',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-5-printer-rage-guardianship-questions-and-the-flute-signal'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-2-printer-rage-guardianship-questions-and-the-flute-signal',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-5-a-forceful-kiss-locked-doors-tuesday-morning-departure'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-3-a-forceful-kiss-locked-doors-tuesday-morning-departure',
    '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-6-a-forceful-kiss-locked-doors-tuesday-morning-departure'
        => '/luna-leo/the-clarissa-nightmare/the-hijacked-plan/part-3-a-forceful-kiss-locked-doors-tuesday-morning-departure',

    // Katie & Nathaniel (Era 10, Chapter 3, Part 2): Stripped street number from Victoria Boulevard
    '/katie/across-the-rotunda-the-senate-of-virginia/the-accessibility-project-riding-every-bus-across-the-commonwealth-for-the-united-states-senate/part-2-the-jammed-ramp-at-3400-victoria-boulevard-shoreline-transit-across-the-bay-wearing-the-nfa-s-f-grade-in-fairfax'
        => '/katie/across-the-rotunda-the-senate-of-virginia/the-accessibility-project-riding-every-bus-across-the-commonwealth-for-the-united-states-senate/part-2-the-jammed-ramp-on-victoria-boulevard-shoreline-transit-across-the-bay-wearing-the-nfa-s-f-grade-in-fairfax',

    // Nichole (Era 2, Chapter 3, Part 3 & Era 6, Chapter 8, Part 1): Stripped street number from Delaney Street
    '/nichole/middle-school/middle-school-life/part-3-1850-delaney-street-virginia-beach-the-architect-and-the-laborer'
        => '/nichole/middle-school/middle-school-life/part-3-delaney-street-virginia-beach-the-architect-and-the-laborer',
    '/nichole/college-tours/the-gap-year-protocol/part-1-1850-delaney-street-virginia-beach-virginia-the-departure'
        => '/nichole/college-tours/the-gap-year-protocol/part-1-delaney-street-virginia-beach-virginia-the-departure',

    // Nichole (Era 13, Chapter 1, Part 1 — single-part chapter redirects directly to canonical slug)
    '/nichole/the-end/the-synchronized-shutdown/the-master-suite-95-west-main-road-portsmouth-ri-the-legacy'
        => '/nichole/the-end/the-synchronized-shutdown/the-master-suite-west-main-road-portsmouth-ri-the-legacy',
    '/nichole/the-end/the-synchronized-shutdown/part-1-the-master-suite-95-west-main-road-portsmouth-ri-the-legacy'
        => '/nichole/the-end/the-synchronized-shutdown/the-master-suite-west-main-road-portsmouth-ri-the-legacy',

    // Rachel (Era 18, Chapter 4, Part 1 & Era 19, Chapter 1, Part 2): Stripped house numbers from Canadian Arch & Rich Court
    '/rachel/the-shallow-end/the-open-door-sanctuary/part-1-the-keys-to-3701-the-dollar-lease'
        => '/rachel/the-shallow-end/the-open-door-sanctuary/part-1-the-keys-to-canadian-arch-the-dollar-lease',

    // Samantha (Books 1–3 timeline alignment from 1997/1999 to 1998/2000 matching Senior Pit Captain Samantha in Aug 2001 /books/rachel)
    '/samantha/book-1-toby-s-6th-grade/chapter-1-the-father-and-the-uncle-sunday-july-13-1997'
        => '/samantha/book-1-toby-s-6th-grade/chapter-1-the-father-and-the-uncle-sunday-july-12-1998',
    '/samantha/book-1-toby-s-6th-grade/chapter-1-the-father-and-the-uncle-sunday-july-13-1997/the-father-and-the-uncle'
        => '/samantha/book-1-toby-s-6th-grade/chapter-1-the-father-and-the-uncle-sunday-july-12-1998/the-father-and-the-uncle',
    '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-14-1997'
        => '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-13-1998',
    '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-14-1997/part-1-the-night-flight-across-virginia'
        => '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-13-1998/part-1-the-night-flight-across-virginia',
    '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-14-1997/part-2-safe-harbor-in-virginia-beach'
        => '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-13-1998/part-2-safe-harbor-in-virginia-beach',
    '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-14-1997/part-3-the-emergency-room'
        => '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-13-1998/part-3-the-emergency-room',
    '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-14-1997/part-4-pediatric-recovery'
        => '/samantha/book-1-toby-s-6th-grade/chapter-2-the-extraction-monday-july-13-1998/part-4-pediatric-recovery',
    '/samantha/book-1-toby-s-6th-grade/chapter-3-the-night-watch-tuesday-july-15-1997'
        => '/samantha/book-1-toby-s-6th-grade/chapter-3-the-night-watch-tuesday-july-14-1998',
    '/samantha/book-1-toby-s-6th-grade/chapter-3-the-night-watch-tuesday-july-15-1997/the-night-watch'
        => '/samantha/book-1-toby-s-6th-grade/chapter-3-the-night-watch-tuesday-july-14-1998/the-night-watch',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-1-the-matrix-anomaly-tuesday-april-20-1999'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-1-the-matrix-anomaly-tuesday-april-25-2000',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-1-the-matrix-anomaly-tuesday-april-20-1999/the-matrix-anomaly'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-1-the-matrix-anomaly-tuesday-april-25-2000/the-matrix-anomaly',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-2-the-intent-to-enroll-friday-april-23-1999'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-2-the-intent-to-enroll-friday-april-28-2000',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-2-the-intent-to-enroll-friday-april-23-1999/the-intent-to-enroll'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-2-the-intent-to-enroll-friday-april-28-2000/the-intent-to-enroll',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-wednesday-april-28-1999'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-may-3-5-2000',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-wednesday-april-28-1999/the-bureaucratic-disbelief'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-may-3-5-2000/part-1-the-bureaucratic-disbelief',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-wednesday-may-3-2000'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-may-3-5-2000',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-wednesday-may-3-2000/the-bureaucratic-disbelief'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-3-the-bureaucratic-disbelief-may-3-5-2000/part-1-the-bureaucratic-disbelief',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-4-the-morrison-stand-off-thursday-may-6-1999'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-4-the-morrison-stand-off-thursday-may-11-2000',
    '/samantha/book-2-toby-s-8th-grade-year/chapter-4-the-morrison-stand-off-thursday-may-6-1999/the-morrison-stand-off'
        => '/samantha/book-2-toby-s-8th-grade-year/chapter-4-the-morrison-stand-off-thursday-may-11-2000/the-morrison-stand-off',
    '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-tuesday-july-13-1999'
        => '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-july-11-12-2000',
    '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-tuesday-july-13-1999/the-cosmic-collapse'
        => '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-july-11-12-2000/part-1-the-cosmic-collapse',
    '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-tuesday-july-11-2000'
        => '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-july-11-12-2000',
    '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-tuesday-july-11-2000/the-cosmic-collapse'
        => '/samantha/book-3-the-environmental-doctrine/chapter-1-the-cosmic-collapse-july-11-12-2000/part-1-the-cosmic-collapse',
    '/samantha/book-3-the-environmental-doctrine/chapter-3-ten-feet-of-quiet-air-july-18-august-3-2000'
        => '/samantha/book-3-the-environmental-doctrine/chapter-4-ten-feet-of-quiet-air-july-18-august-3-2000',
    '/samantha/book-3-the-environmental-doctrine/chapter-3-ten-feet-of-quiet-air-july-18-august-3-2000/part-1-the-open-loading-bay-three-clicks-on-the-ratchet'
        => '/samantha/book-3-the-environmental-doctrine/chapter-4-ten-feet-of-quiet-air-july-18-august-3-2000/part-1-the-open-loading-bay-three-clicks-on-the-ratchet',
    '/samantha/book-3-the-environmental-doctrine/chapter-3-ten-feet-of-quiet-air-july-18-august-3-2000/part-2-measure-twelve-nothing-special'
        => '/samantha/book-3-the-environmental-doctrine/chapter-4-ten-feet-of-quiet-air-july-18-august-3-2000/part-2-measure-twelve-nothing-special',
    '/samantha/book-3-the-environmental-doctrine/chapter-5-bernard-s-building-tuesday-september-19-2000'
        => '/samantha/book-3-the-environmental-doctrine/chapter-6-bernard-s-building-tuesday-september-19-2000',
    '/samantha/book-3-the-environmental-doctrine/chapter-5-bernard-s-building-tuesday-september-19-2000/just-call-me-bernard'
        => '/samantha/book-3-the-environmental-doctrine/chapter-6-bernard-s-building-tuesday-september-19-2000/just-call-me-bernard',
    '/samantha/book-3-the-environmental-doctrine/chapter-5-fifteen-feet-under-the-blue-awning-august-10-31-2000/part-1-the-blue-awning-the-brass-elevator-key'
        => '/samantha/book-3-the-environmental-doctrine/chapter-5-fifteen-feet-under-the-blue-awning-august-10-31-2000/part-1-the-blue-awning-the-elevator-pass',
    '/rachel/the-eastern-anchor/the-passcode-the-blackwater-extraction/part-2-the-evasive-route-the-1802-perimeter'
        => '/rachel/the-eastern-anchor/the-passcode-the-blackwater-extraction/part-2-the-evasive-route-the-rich-court-perimeter',

    // Rachel (Era 21, Chapter 1, Parts 2 & 3): Replaced real-world ODU `1016 Hampton House` with fictional VDU `Harbor House`
    '/rachel/the-gih-pilot-the-heel-cord-surgery-2015-2016/from-cchr-to-vdu-the-upperclass-gih-pilot-apartment/part-2-move-in-day-at-1016-hampton-house-building-2-the-2-bed-2-bath-floor-plan-alternating-beds'
        => '/rachel/the-gih-pilot-the-heel-cord-surgery-2015-2016/from-cchr-to-vdu-the-upperclass-gih-pilot-apartment/part-2-move-in-day-at-harbor-house-building-2-the-2-bed-2-bath-floor-plan-alternating-beds',
    '/rachel/the-gih-pilot-the-heel-cord-surgery-2015-2016/from-cchr-to-vdu-the-upperclass-gih-pilot-apartment/part-3-the-only-gih-pair-in-building-2-hampton-house-the-ra-s-look-in-the-hallway-the-1st-floor-laundry-room'
        => '/rachel/the-gih-pilot-the-heel-cord-surgery-2015-2016/from-cchr-to-vdu-the-upperclass-gih-pilot-apartment/part-3-the-only-gih-pair-in-building-2-harbor-house-the-ra-s-look-in-the-hallway-the-1st-floor-laundry-room',

    // Rachel (Era 18, Chapter 4, Part 2): Honest Second-Geup Brown Belt placement on return to Lynnhaven
    '/rachel/the-shallow-end/the-open-door-sanctuary/part-2-the-three-room-geometry-the-open-door-policy-the-midnight-blue-belts'
        => '/rachel/the-shallow-end/the-open-door-sanctuary/part-2-the-three-room-geometry-the-open-door-policy-the-second-geup-brown-belts',

    // Alex & Chloé / Beyond Words (Era 12, formerly Era 13): Insulated `Canada Winter Games` trademark to `Winter Ice & Gold`
    '/alex-chloe/canada-winter-games/a-house-divided/part-1-the-matchup-is-set-the-spoils-of-victory'
        => '/alex-chloe/winter-ice-gold/a-house-divided/part-1-the-matchup-is-set-the-overtime-bet',
    '/alex-chloe/canada-winter-games/a-house-divided/part-2-the-uniform-of-defeat-the-preclearance-predicament'
        => '/alex-chloe/winter-ice-gold/a-house-divided/part-3-the-uniform-of-defeat-the-preclearance-predicament',
    '/alex-chloe/canada-winter-games/the-weight-of-care-revisited/the-accident-the-hospital-revelation'
        => '/alex-chloe/winter-ice-gold/the-weight-of-care-revisited/the-accident-the-hospital-revelation',

    // Alex & Chloé / Beyond Words: Retired empty stub eras (`e012` & `e021`), working-title era renames, and deduplicated chapter slugs
    '/alex-chloe/chapter-4-building-the-foundation'
        => '/alex-chloe/forging-a-future',
    '/alex-chloe/book-21-the-turning-point'
        => '/alex-chloe/the-final-chapter',
    '/alex-chloe/book-21-the-turning-point/chapter-1-the-confrontation'
        => '/alex-chloe/the-final-chapter',
    '/alex-chloe/book-21-the-turning-point/chapter-2-the-turning-of-the-tide'
        => '/alex-chloe/the-final-chapter',
    '/alex-chloe/a-fresh-start/a-new-beginning/the-morning-commute-the-breaking-point'
        => '/alex-chloe/a-fresh-start/the-breaking-point/the-morning-commute-the-breaking-point',
    '/alex-chloe/needs-a-name'
        => '/alex-chloe/black-gold-beanies',
    '/alex-chloe/needs-a-name/the-revenge-of-the-brawlers'
        => '/alex-chloe/black-gold-beanies/the-revenge-of-the-brawlers',
    '/alex-chloe/needs-a-name/the-revenge-of-the-brawlers/the-boston-showdown-breakfast-with-the-enemy'
        => '/alex-chloe/black-gold-beanies/the-revenge-of-the-brawlers/the-boston-showdown-breakfast-with-the-enemy',
    '/alex-chloe/covid'
        => '/alex-chloe/when-the-world-stopped',
    '/alex-chloe/covid/the-great-unraveling'
        => '/alex-chloe/when-the-world-stopped/the-great-unraveling',
    '/alex-chloe/covid/the-great-unraveling/part-1-the-world-shuts-down-the-cross-country-problem'
        => '/alex-chloe/when-the-world-stopped/the-great-unraveling/part-1-the-world-shuts-down-the-cross-country-problem',
    '/alex-chloe/covid/the-great-unraveling/part-2-the-long-road-home-a-full-house'
        => '/alex-chloe/when-the-world-stopped/the-great-unraveling/part-2-the-long-road-home-a-full-house',
    '/alex-chloe/covid/the-longest-two-weeks'
        => '/alex-chloe/when-the-world-stopped/the-longest-two-weeks',
    '/alex-chloe/covid/the-longest-two-weeks/the-first-sign-the-fever-breaks'
        => '/alex-chloe/when-the-world-stopped/the-longest-two-weeks/the-first-sign-the-fever-breaks',
    '/alex-chloe/covid/a-world-reopened'
        => '/alex-chloe/when-the-world-stopped/a-world-reopened',
    '/alex-chloe/covid/a-world-reopened/the-new-normal-the-first-venture-out'
        => '/alex-chloe/when-the-world-stopped/a-world-reopened/the-new-normal-the-first-venture-out',
    '/alex-chloe/a-dream-built/the-great-focus/the-call-and-the-land-from-blueprint-to-reality'
        => '/alex-chloe/a-dream-built/breaking-ground/the-call-and-the-land-from-blueprint-to-reality',
    '/alex-chloe/the-long-quiet-working-title'
        => '/alex-chloe/the-long-quiet',
    '/alex-chloe/the-long-quiet-working-title/a-future-in-the-townships'
        => '/alex-chloe/the-long-quiet/a-future-in-the-townships',
    '/alex-chloe/the-long-quiet-working-title/a-future-in-the-townships/a-quiet-question'
        => '/alex-chloe/the-long-quiet/a-future-in-the-townships/part-1-a-quiet-question',
    '/alex-chloe/the-long-quiet/a-future-in-the-townships/a-quiet-question'
        => '/alex-chloe/the-long-quiet/a-future-in-the-townships/part-1-a-quiet-question',
    '/alex-chloe/winter-ice-gold/a-house-divided/part-1-the-matchup-is-set-the-spoils-of-victory'
        => '/alex-chloe/winter-ice-gold/a-house-divided/part-1-the-matchup-is-set-the-overtime-bet',
    '/alex-chloe/winter-ice-gold/a-house-divided/part-2-the-uniform-of-defeat-the-preclearance-predicament'
        => '/alex-chloe/winter-ice-gold/a-house-divided/part-3-the-uniform-of-defeat-the-preclearance-predicament',
    '/alex-chloe/a-dream-built/from-the-ground-up/part-2-the-rejection-the-rejection-letter'
        => '/alex-chloe/a-dream-built/from-the-ground-up/part-2-the-inquiry-from-pinnacle',
    '/alex-chloe/separate-coast-separate-lives/a-community-college-beginning/part-2-how-i-met-her-mother-the-presentation-and-the-aftermath'
        => '/alex-chloe/separate-coast-separate-lives/a-community-college-beginning/part-2-how-i-met-her-mother-a-lifeline-offered',
    '/alex-chloe/alex-s-childhood/elementary-school/part-2-a-quiet-place-in-the-chaos-the-grand-prix'
        => '/alex-chloe/alex-s-childhood/elementary-school/part-2-a-quiet-place-in-the-chaos-late-shifts-at-aunt-karen-s',

    // Alex & Chloé / Beyond Words -> Orchard Light (Separated all Great Beyond & Timekeeper chapters into `/orchard-light`)
    '/alex-chloe/the-final-chapter/forever-yours/part-3-epilogue-the-timekeeper-s-ledger'
        => '/orchard-light/episode-1-grand-concourse-zero-blossom-crescent/the-timekeeper-s-ledger/part-1-checking-in-with-the-timekeeper',
    '/alex-chloe/the-final-chapter/forever-yours/part-4-the-final-word-canadian-edition'
        => '/orchard-light/episode-1-grand-concourse-zero-blossom-crescent/the-timekeeper-s-ledger/part-2-the-final-word-canadian-edition',
    '/alex-chloe/paths/united-states-edition-beanie/the-final-chapter'
        => '/orchard-light/paths/united-states-edition-beanie/episode-1-grand-concourse-zero-blossom-crescent',
    '/alex-chloe/paths/united-states-edition-beanie/the-final-chapter/forever-yours-united-states-edition'
        => '/orchard-light/paths/united-states-edition-beanie/episode-1-grand-concourse-zero-blossom-crescent/the-timekeeper-s-ledger',
    '/alex-chloe/paths/united-states-edition-beanie/the-final-chapter/forever-yours-united-states-edition/part-4-the-final-word-united-states-edition'
        => '/orchard-light/paths/united-states-edition-beanie/episode-1-grand-concourse-zero-blossom-crescent/the-timekeeper-s-ledger/part-2-the-final-word-united-states-edition',
    '/orchard-light/episode-1-first-morning-in-the-blossoms'
        => '/orchard-light/episode-1-grand-concourse-zero-blossom-crescent',
    '/orchard-light/episode-1-first-morning-in-the-blossoms/three-rocking-chairs-on-the-porch'
        => '/orchard-light/episode-1-grand-concourse-zero-blossom-crescent/three-rocking-chairs-on-the-porch',
    '/orchard-light/episode-1-first-morning-in-the-blossoms/three-rocking-chairs-on-the-porch/first-morning-on-blossom-lane'
        => '/orchard-light/episode-1-grand-concourse-zero-blossom-crescent/three-rocking-chairs-on-the-porch/first-morning-on-blossom-lane',

    // Nichole Story Crossroads trigger chapter splits (Sherry's Table, Aunt Carol's Offer, & Portsmouth Bridge Fund)
    '/nichole/college-tours/the-institution/part-4-the-morning-report-the-pivot'
        => '/nichole/college-tours/the-institution/part-4-the-morning-report-sherry-s-table',
    '/nichole/college-tours/an-ocean-of-an-idea/part-2-the-juggernaut-the-ocean-state-option'
        => '/nichole/college-tours/an-ocean-of-an-idea/part-2-the-juggernaut-aunt-carol-s-offer',
    '/nichole/college-tours/an-ocean-of-an-idea/part-3-the-ocean-state-arrival'
        => '/nichole/college-tours/an-ocean-of-an-idea/part-4-the-ocean-state-arrival',
    '/nichole/the-gap-year/the-commuter-protocol/part-2-the-bridge-fund-the-zero-barrier-routine'
        => '/nichole/the-gap-year/the-commuter-protocol/part-2-the-triple-crown-the-bridge-fund',

    // Waystation (Norfolk cab update, Gate Four sweet-voice split, Colby, KS split, & Saturday morning intro Part 1 shift)
    '/waystation/book-one-beyond-the-studio-rift/chapter-1-two-names-on-one-studio-lease/part-10-rolling-out-past-the-lockers-fellow-passengers-and-safe-home-to-emerald-creek'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-12-rolling-out-past-the-lockers-denise-s-turned-off-meter-and-safe-home-to-emerald-creek',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-1-aisle-four-cutback-transfers-and-ready-for-everything'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-2-aisle-four-cutback-transfers-and-ready-for-everything',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-2-missing-every-hint-four-wooden-steps-and-your-older-sister'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-3-missing-every-hint-four-wooden-steps-and-your-older-sister',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-3-booth-fries-blank-sunday-timetables-and-clinic-paperwork-under-the-lamp'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-4-booth-fries-blank-sunday-timetables-and-clinic-paperwork-under-the-lamp',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-4-connecting-day-one-grandpa-s-sunday-pickup-and-straight-a-homework'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-5-connecting-day-one-grandpa-s-sunday-pickup-and-straight-a-homework',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-5-yellow-legal-pads-blank-sunday-columns-and-house-versus-trailer'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-6-yellow-legal-pads-blank-sunday-columns-and-house-versus-trailer',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-6-two-direct-deposit-stubs-one-wobbly-wooden-ramp-and-moving-off-route-13'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-7-two-direct-deposit-stubs-one-wobbly-wooden-ramp-and-moving-out-near-robert-hall',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-7-two-direct-deposit-stubs-one-wobbly-wooden-ramp-and-moving-off-route-13'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-7-two-direct-deposit-stubs-one-wobbly-wooden-ramp-and-moving-out-near-robert-hall',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-7-two-digit-clocks-floppy-disk-backups-and-turning-everything-off-before-midnight'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-8-two-digit-clocks-floppy-disk-backups-and-turning-everything-off-before-midnight',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-8-unspoken-rules-four-nights-back-upstairs-and-clean-work-polos'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-9-unspoken-rules-four-nights-back-upstairs-and-clean-work-polos',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-9-route-13-forty-eight-hours-notice-and-the-locker-alcove-on-monticello'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-11-route-13-forty-eight-hours-notice-and-the-locker-alcove-on-monticello',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-9-protected-memory-store-four-twenty-and-someone-safe-in-the-breakroom'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-10-protected-memory-store-four-twenty-and-someone-safe-in-the-breakroom',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-10-rolling-out-past-the-lockers-denise-s-turned-off-meter-and-safe-home-to-emerald-creek'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-12-rolling-out-past-the-lockers-denise-s-turned-off-meter-and-safe-home-to-emerald-creek',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-10-route-13-forty-eight-hours-notice-and-the-locker-alcove-on-monticello'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-11-route-13-forty-eight-hours-notice-and-the-locker-alcove-on-monticello',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-11-rolling-out-past-the-lockers-denise-s-turned-off-meter-and-safe-home-to-emerald-creek'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-12-rolling-out-past-the-lockers-denise-s-turned-off-meter-and-safe-home-to-emerald-creek',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-12-seventy-five-ohms-fast-busy-lines-and-eden-way-north'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-13-seventy-five-ohms-fast-busy-lines-and-eden-way-north',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-13-second-block-latin-the-german-classroom-and-holding-on-at-home'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-14-second-block-latin-the-german-classroom-and-holding-on-at-home',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-14-eighteen-candles-always-there-for-big-brother-and-ten-raised-seals'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-15-eighteen-candles-always-there-for-big-brother-and-ten-raised-seals',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-15-clocking-out-together-one-car-ride-home-and-crimson-red-outside-the-lobby'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-17-clocking-out-together-one-car-ride-home-and-crimson-red-outside-the-lobby',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-15-moving-into-studio-205-and-quantum-os-2000'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-16-moving-into-studio-205-and-quantum-os-2000',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-16-clocking-out-together-one-car-ride-home-and-crimson-red-outside-the-lobby'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-17-clocking-out-together-one-car-ride-home-and-crimson-red-outside-the-lobby',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-17-coming-back-the-next-day-hot-cocoa-in-studio-205-and-zero-supervisor-pin'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-18-coming-back-the-next-day-hot-cocoa-in-studio-205-and-zero-supervisor-pin',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-18-third-floor-food-court-laced-fingers-and-nothing-left-to-weaponize'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-19-third-floor-food-court-laced-fingers-and-nothing-left-to-weaponize',
    '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-19-eighty-nine-degrees-and-one-rattling-fan'
        => '/waystation/book-one-tidewater-and-studio-205/chapter-1-two-names-on-one-studio-lease/part-20-eighty-nine-degrees-and-one-rattling-fan',
    '/waystation/paths/seattle-pathfinder-exodus/book-one-the-pathfinder-exodus/chapter-1b-ninety-nine-dollars-westbound/part-1-ninety-nine-dollars-loose-legrests-overhead-and-crossing-bristol'
        => '/waystation/paths/seattle-pathfinder-exodus/book-one-the-pathfinder-exodus/chapter-1b-ninety-nine-dollars-westbound/part-1-sweet-voice-at-gate-four-dropped-mask-in-richmond-and-crossing-bristol',
    '/waystation/paths/pasco-early-intercept/book-one-intercept-before-the-restroom/chapter-1b-eden-way-north-us-287-and-five-minutes-to-spare-in-pasco/part-2-colby-truck-stop-us-287-and-crying-into-four-safe-arms-in-pasco'
        => '/waystation/paths/pasco-early-intercept/book-one-intercept-before-the-restroom/chapter-1b-eden-way-north-us-287-and-five-minutes-to-spare-in-pasco/part-2-bitter-wind-in-colby-us-287-and-breaking-skin-in-salt-lake',
    '/waystation/paths/pasco-early-intercept/book-one-intercept-before-the-restroom/chapter-1b-eden-way-north-us-287-and-five-minutes-to-spare-in-pasco/part-3-empty-work-polos-ray-s-personal-number-and-home-in-studio-205'
        => '/waystation/paths/pasco-early-intercept/book-one-intercept-before-the-restroom/chapter-1b-eden-way-north-us-287-and-five-minutes-to-spare-in-pasco/part-4-empty-work-polos-ray-s-personal-number-and-home-in-studio-205',
    '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound/chapter-1b-pasco-puget-sound-general-and-grandpa-walter-s-promise/part-1-colby-salt-lake-skin-breakdown-pasco-and-abandoned-in-seattle'
        => '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound/chapter-1b-pasco-puget-sound-general-and-grandpa-walter-s-promise/part-1-bitter-wind-in-colby-us-287-and-breaking-skin-in-salt-lake',
    '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound/chapter-1b-pasco-puget-sound-general-and-grandpa-walter-s-promise/part-2-puget-sound-general-grounded-skies-and-holding-on-past-october-nineteenth'
        => '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound/chapter-1b-pasco-puget-sound-general-and-grandpa-walter-s-promise/part-3-puget-sound-general-grounded-skies-and-holding-on-past-october-nineteenth',
    '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound/chapter-1b-pasco-puget-sound-general-and-grandpa-walter-s-promise/part-3-crying-into-four-safe-arms-in-seattle-grandpa-s-final-watch-and-studio-205'
        => '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound/chapter-1b-pasco-puget-sound-general-and-grandpa-walter-s-promise/part-4-crying-into-four-safe-arms-in-seattle-grandpa-s-final-watch-and-studio-205',
    // Redirect previous `seattle-full-exodus-rescue` Part 6..10 URLs after expanding dedicated Dec 2001 & Oct 2002 Studio 205 chapters (`p007`, `p008`, `p013`)
    '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-6-eighteen-candles-around-grandpa-s-table-ray-s-home-line-and-studio-205'
        => '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-6-eighteen-candles-around-grandpa-s-table-every-trick-to-save-the-house-and-ray-s-home-line',
    '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-7-the-admiral-center-handcuffs-on-monticello-avenue-and-pleading-not-guilty'
        => '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-9-the-admiral-center-handcuffs-on-monticello-avenue-and-pleading-not-guilty',
    '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-8-eighty-nine-degrees-one-rattling-fan-and-subpoena-tickets-west'
        => '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-10-eighty-nine-degrees-one-rattling-fan-and-subpoena-tickets-west',
    '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-9-department-two-in-pasco-plain-literal-truth-and-guilty-on-all-three-counts'
        => '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-11-department-two-in-pasco-plain-literal-truth-and-guilty-on-all-three-counts',
    '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-10-two-hundred-and-forty-months-at-purdy-watching-the-judge-throw-the-book-at-her'
        => '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home/chapter-1b-pasco-puget-sound-general-and-two-hundred-and-forty-months/part-12-two-hundred-and-forty-months-at-purdy-watching-the-judge-throw-the-book-at-her',
];

// Check if the requested path is in `$legacyPartRedirects` (or matches a renamed Waystation Book One / Book Two / Route prefix) and issue an instant 301 redirect.
$normalizedRequestUri = ($requestUri !== '/') ? rtrim($requestUri, '/') : '/';
$waystationPrefixRedirects = [
    '/waystation/book-one-beyond-the-studio-rift/chapter-2-no-wheelchairs-in-the-star-moss'
        => '/waystation/book-two-vaeloria-beyond-the-studio-rift/chapter-1-no-wheelchairs-in-the-star-moss',
    '/waystation/book-one-beyond-the-studio-rift/chapter-3-the-three-roads-of-the-sunken-milestone'
        => '/waystation/book-two-vaeloria-beyond-the-studio-rift/chapter-2-the-three-roads-of-the-sunken-milestone',
    '/waystation/book-one-beyond-the-studio-rift'
        => '/waystation/book-one-tidewater-and-studio-205',
    '/waystation/paths/norfolk-ticket-counter/book-one-ninety-nine-dollars-at-the-ticket-window'
        => '/waystation/paths/norfolk-ticket-counter/norfolk-terminal-route-ninety-nine-dollars-at-the-ticket-window',
    '/waystation/paths/ticket-snap-refuse-boarding/book-one-turning-around-at-gate-four'
        => '/waystation/paths/ticket-snap-refuse-boarding/gate-four-route-refusing-the-steps-and-denise-s-cab-home',
    '/waystation/paths/seattle-pathfinder-exodus/book-one-the-ninety-nine-dollar-pathfinder'
        => '/waystation/paths/seattle-pathfinder-exodus/pathfinder-westbound-route-from-norfolk-to-missed-shift-one',
    '/waystation/paths/seattle-pathfinder-exodus/book-one-the-pathfinder-exodus'
        => '/waystation/paths/seattle-pathfinder-exodus/pathfinder-westbound-route-from-norfolk-to-missed-shift-one',
    '/waystation/paths/pasco-early-intercept/book-one-intercept-before-the-restroom'
        => '/waystation/paths/pasco-early-intercept/pasco-rescue-route-intercept-before-the-restroom',
    '/waystation/paths/seattle-full-exodus-rescue/book-one-ninety-six-hours-to-puget-sound'
        => '/waystation/paths/seattle-full-exodus-rescue/seattle-rescue-route-puget-sound-general-and-coming-home',
    '/waystation/paths/lantern-barge-canal/book-one-beyond-the-studio-rift/chapter-4-lanterns-on-the-glasswater'
        => '/waystation/paths/lantern-barge-canal/glasswater-canal-route-lanterns-on-the-drift/chapter-3-lanterns-on-the-glasswater',
    '/waystation/paths/lantern-barge-canal/book-one-beyond-the-studio-rift/chapter-5-keepers-hall-and-the-clock-at-nine-fifteen'
        => '/waystation/paths/lantern-barge-canal/glasswater-canal-route-lanterns-on-the-drift/chapter-4-keepers-hall-and-the-clock-at-nine-fifteen',
    '/waystation/paths/whisperwood-moss-road/book-one-beyond-the-studio-rift/chapter-4-the-slow-footed-order-s-road'
        => '/waystation/paths/whisperwood-moss-road/whisperwood-moss-route-road-of-the-slow-footed-order/chapter-3-the-slow-footed-order-s-road',
    '/waystation/paths/whisperwood-moss-road/book-one-beyond-the-studio-rift/chapter-5-keepers-hall-and-the-clock-at-nine-fifteen'
        => '/waystation/paths/whisperwood-moss-road/whisperwood-moss-route-road-of-the-slow-footed-order/chapter-4-keepers-hall-and-the-clock-at-nine-fifteen',
    '/waystation/paths/brass-counterweight-way/book-one-beyond-the-studio-rift/chapter-4-above-the-painted-clouds'
        => '/waystation/paths/brass-counterweight-way/amber-crags-gondola-route-above-the-painted-clouds/chapter-3-above-the-painted-clouds',
    '/waystation/paths/brass-counterweight-way/book-one-beyond-the-studio-rift/chapter-5-keepers-hall-and-the-clock-at-nine-fifteen'
        => '/waystation/paths/brass-counterweight-way/amber-crags-gondola-route-above-the-painted-clouds/chapter-4-keepers-hall-and-the-clock-at-nine-fifteen',
    '/waystation/book-two-vaeloria-beyond-the-studio-rift/chapter-7-sixteen-glowing-archways-and-the-open-horizon'
        => '/waystation/book-two-vaeloria-beyond-the-studio-rift/chapter-8-sixteen-glowing-archways-and-the-open-horizon',
    // Redirect legacy single-part 1999 Waystation early-exit URLs (before splitting 1999 from May 2001 Store #421)
    '/waystation/paths/food-court-hint-panic/era-1'
        => '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first',
    '/waystation/paths/food-court-hint-panic/era-1/chapter-1'
        => '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first/chapter-1b-four-flat-blocks-home-and-store-four-twenty-one',
    '/waystation/paths/food-court-hint-panic/era-1/chapter-1/catching-the-hint-under-the-skylights-saving-every-check-and-mallory-s-corner-table'
        => '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first/chapter-1b-four-flat-blocks-home-and-store-four-twenty-one/part-1-feeling-the-rush-under-the-skylights-and-gwen-s-kitchen-table-promise',
    // Redirect previous Part 1 slug after refining Nolan's literal hand-holding beat and Gwen's kitchen-table promise
    '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first/chapter-1b-four-flat-blocks-home-and-store-four-twenty-one/part-1-catching-the-subtext-under-the-skylights-and-four-flat-blocks-home'
        => '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first/chapter-1b-four-flat-blocks-home-and-store-four-twenty-one/part-1-feeling-the-rush-under-the-skylights-and-gwen-s-kitchen-table-promise',
    '/waystation/paths/clinic-papers-spooked-exit/era-1'
        => '/waystation/paths/clinic-papers-spooked-exit/pinecrest-escape-calling-grandpa-from-the-kitchen-wall',
    '/waystation/paths/clinic-papers-spooked-exit/era-1/chapter-1'
        => '/waystation/paths/clinic-papers-spooked-exit/pinecrest-escape-calling-grandpa-from-the-kitchen-wall/chapter-1b-ten-pm-headlights-and-store-four-twenty-one',
    '/waystation/paths/clinic-papers-spooked-exit/era-1/chapter-1/spooked-by-the-top-drawer-grandpa-s-ten-pm-headlights-and-mallory-s-corner-table'
        => '/waystation/paths/clinic-papers-spooked-exit/pinecrest-escape-calling-grandpa-from-the-kitchen-wall/chapter-1b-ten-pm-headlights-and-store-four-twenty-one/part-1-spooked-by-the-top-drawer-and-grandpa-s-ten-pm-headlights',
    '/waystation/paths/morning-after-second-thoughts/era-1'
        => '/waystation/paths/morning-after-second-thoughts/chesapeake-choice-honest-second-thoughts-around-our-kitchen-table',
    '/waystation/paths/morning-after-second-thoughts/era-1/chapter-1'
        => '/waystation/paths/morning-after-second-thoughts/chesapeake-choice-honest-second-thoughts-around-our-kitchen-table/chapter-1b-sunday-second-thoughts-and-store-four-twenty-one',
    '/waystation/paths/morning-after-second-thoughts/era-1/chapter-1/second-thoughts-around-our-kitchen-table-ending-it-cleanly-and-mallory-s-corner-chair'
        => '/waystation/paths/morning-after-second-thoughts/chesapeake-choice-honest-second-thoughts-around-our-kitchen-table/chapter-1b-sunday-second-thoughts-and-store-four-twenty-one/part-1-second-thoughts-around-our-kitchen-table-and-ending-things-cleanly',
    '/waystation/paths/refuse-trailer-downgrade/era-1'
        => '/waystation/paths/refuse-trailer-downgrade/chesapeake-choice-turning-down-the-trailer-lease-downgrade',
    '/waystation/paths/refuse-trailer-downgrade/era-1/chapter-1'
        => '/waystation/paths/refuse-trailer-downgrade/chesapeake-choice-turning-down-the-trailer-lease-downgrade/chapter-1b-plain-math-across-the-dinette-and-store-four-twenty-one',
    '/waystation/paths/refuse-trailer-downgrade/era-1/chapter-1/turning-down-the-trailer-downgrade-seeing-the-mask-crack-early-and-mallory-s-corner-chair'
        => '/waystation/paths/refuse-trailer-downgrade/chesapeake-choice-turning-down-the-trailer-lease-downgrade/chapter-1b-plain-math-across-the-dinette-and-store-four-twenty-one/part-1-turning-down-the-trailer-downgrade-and-seeing-the-mask-crack-early',
    // Redirect previous Part 2 (May 2001) slugs on all 4 early-rejection branches after expanding 1999–2001 into Parts 2–6
    '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first/chapter-1b-four-flat-blocks-home-and-store-four-twenty-one/part-2-store-four-twenty-one-s-new-supervisor-ring-protected-memory-and-mallory-s-ethical-pin'
        => '/waystation/paths/food-court-hint-panic/emerald-creek-escape-locking-my-own-brakes-first/chapter-1b-four-flat-blocks-home-and-store-four-twenty-one/part-6-ring-protected-memory-the-silver-supervisor-pin-and-easy-summer-lunches',
    '/waystation/paths/clinic-papers-spooked-exit/pinecrest-escape-calling-grandpa-from-the-kitchen-wall/chapter-1b-ten-pm-headlights-and-store-four-twenty-one/part-2-store-four-twenty-one-s-new-supervisor-ring-protected-memory-and-mallory-s-ethical-pin'
        => '/waystation/paths/clinic-papers-spooked-exit/pinecrest-escape-calling-grandpa-from-the-kitchen-wall/chapter-1b-ten-pm-headlights-and-store-four-twenty-one/part-6-ring-protected-memory-the-silver-supervisor-pin-and-easy-summer-lunches',
    '/waystation/paths/morning-after-second-thoughts/chesapeake-choice-honest-second-thoughts-around-our-kitchen-table/chapter-1b-sunday-second-thoughts-and-store-four-twenty-one/part-2-store-four-twenty-one-s-new-supervisor-ring-protected-memory-and-mallory-s-ethical-pin'
        => '/waystation/paths/morning-after-second-thoughts/chesapeake-choice-honest-second-thoughts-around-our-kitchen-table/chapter-1b-sunday-second-thoughts-and-store-four-twenty-one/part-6-ring-protected-memory-the-silver-supervisor-pin-and-easy-summer-lunches',
    '/waystation/paths/refuse-trailer-downgrade/chesapeake-choice-turning-down-the-trailer-lease-downgrade/chapter-1b-plain-math-across-the-dinette-and-store-four-twenty-one/part-2-store-four-twenty-one-s-new-supervisor-ring-protected-memory-and-mallory-s-ethical-pin'
        => '/waystation/paths/refuse-trailer-downgrade/chesapeake-choice-turning-down-the-trailer-lease-downgrade/chapter-1b-plain-math-across-the-dinette-and-store-four-twenty-one/part-6-ring-protected-memory-the-silver-supervisor-pin-and-easy-summer-lunches',
];
if (isset($legacyPartRedirects[$normalizedRequestUri])) {
    $redirDest = $legacyPartRedirects[$normalizedRequestUri];
    foreach ($waystationPrefixRedirects as $oldPfx => $newPfx) {
        if ($redirDest === $oldPfx || str_starts_with($redirDest, $oldPfx . '/')) {
            $redirDest = $newPfx . substr($redirDest, strlen($oldPfx));
            break;
        }
    }
    header('Location: ' . $redirDest, true, 301);
    exit;
}
foreach ($waystationPrefixRedirects as $oldPfx => $newPfx) {
    if ($normalizedRequestUri === $oldPfx || str_starts_with($normalizedRequestUri, $oldPfx . '/')) {
        header('Location: ' . $newPfx . substr($normalizedRequestUri, strlen($oldPfx)), true, 301);
        exit;
    }
}
// Permanently redirect pre-split Rebecca to the Rescue (`Book 1: Sanctuary in the Clouds` -> Books 1–3) URLs & raw coordinates
$rebeccaPrefixRedirects = [
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-1-raised-beds-and-thunder'            => '/rebecca/book-1-raised-beds-and-brass-keys/chapter-1-raised-beds-and-thunder',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-2-lab-partners-to-graduation'         => '/rebecca/book-1-raised-beds-and-brass-keys/chapter-2-lab-partners-to-graduation',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-3-affordable-apartments'              => '/rebecca/book-1-raised-beds-and-brass-keys/chapter-3-affordable-apartments',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-4-plastic-daisies-and-brass-keys'     => '/rebecca/book-2-twelve-months-apart/chapter-1-plastic-daisies-and-brass-keys',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-5-star-recall'                        => '/rebecca/book-2-twelve-months-apart/chapter-2-star-recall',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-6-two-thousand-eight-hundred-fifty-feet' => '/rebecca/book-2-twelve-months-apart/chapter-3-two-thousand-eight-hundred-fifty-feet',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-7-warm-springs-and-joint-authority'   => '/rebecca/book-3-sanctuary-in-the-clouds/chapter-1-warm-springs-and-joint-authority',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-8-the-subpoenaed-ledger-and-the-maiden-name' => '/rebecca/book-3-sanctuary-in-the-clouds/chapter-2-the-subpoenaed-ledger-and-the-maiden-name',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-9-bank-a-to-floor-eight'              => '/rebecca/book-3-sanctuary-in-the-clouds/chapter-3-bank-a-to-floor-eight',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-10-scissor-arm-and-direct-voice'      => '/rebecca/book-3-sanctuary-in-the-clouds/chapter-4-scissor-arm-and-direct-voice',
    '/rebecca/book-1-sanctuary-in-the-clouds/chapter-11-cleft-rock-hall'                   => '/rebecca/book-3-sanctuary-in-the-clouds/chapter-5-cleft-rock-hall',
    '/rebecca/book-1-sanctuary-in-the-clouds'                                              => '/rebecca/book-1-raised-beds-and-brass-keys',
    '/rebecca/e001/c004'                                                                   => '/rebecca/e002/c001',
    '/rebecca/e001/c005'                                                                   => '/rebecca/e002/c002',
    '/rebecca/e001/c006'                                                                   => '/rebecca/e002/c003',
    '/rebecca/e001/c007'                                                                   => '/rebecca/e003/c001',
    '/rebecca/e001/c008'                                                                   => '/rebecca/e003/c002',
    '/rebecca/e001/c009'                                                                   => '/rebecca/e003/c003',
    '/rebecca/e001/c010'                                                                   => '/rebecca/e003/c004',
    '/rebecca/e001/c011'                                                                   => '/rebecca/e003/c005',
];
foreach ($rebeccaPrefixRedirects as $oldPfx => $newPfx) {
    if ($normalizedRequestUri === $oldPfx || str_starts_with($normalizedRequestUri, $oldPfx . '/')) {
        header('Location: ' . $newPfx . substr($normalizedRequestUri, strlen($normalizedRequestUri === $oldPfx ? $oldPfx : $oldPfx)), true, 301);
        exit;
    }
}
// Permanently redirect legacy `/crimson-node/...-ndash-...` chapter/part slugs (generated before `&ndash;` entities were decoded to UTF-8 `–`)
if (str_starts_with($normalizedRequestUri, '/crimson-node/') && str_contains($normalizedRequestUri, '-ndash-')) {
    header('Location: ' . str_replace('-ndash-', '-', $normalizedRequestUri), true, 301);
    exit;
}

// =============================================================================
// STEP 3: RESOLVE FILESYSTEM PATHS & GLOBAL SETTINGS (`data/settings.json`)
// =============================================================================
// Since `isabel.php` lives inside `subdomains/books/eleanor/`, going up one folder (`..`)
// lands at the root of the `subdomains/books` web app! `realpath()` resolves `..` cleanly.
$basePath = realpath(__DIR__ . '/../');

/**
 * Helper Closure: `$truncateSeoText(string $text, int $maxChars): string`
 * -----------------------------------------------------------------------------
 * Search engines and social cards (Discord, iMessage, X/Twitter, LinkedIn) cut off
 * titles longer than ~60 characters and descriptions longer than ~155 characters.
 * This anonymous function strips HTML tags, collapses extra spaces, and trims at the
 * last whole word boundary (`mb_strrpos` = multi-byte UTF-8 `lastIndexOf(' ')`)
 * before appending a clean Unicode ellipsis `…`.
 */
$truncateSeoText = static function (string $text, int $maxChars): string {
    $clean = trim((string)preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    if ($clean === '' || mb_strlen($clean, 'UTF-8') <= $maxChars) {
        return $clean;
    }
    $cut = mb_substr($clean, 0, $maxChars - 1, 'UTF-8');
    $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
    if ($lastSpace !== false && $lastSpace >= (int)floor($maxChars * 0.55)) {
        $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
    }
    return rtrim($cut, " \t\n\r\0\x0B.,;:-—") . '…';
};

// Default configuration array for the current request (will be merged with route JSON data below).
$pageConfig = [
    'theme' => 'raggiesoft-books'
];

// Read `data/settings.json` (`json_decode(..., true)` works like `JSON.parse()` in JS,
// where `true` tells PHP to return associative arrays instead of `stdClass` objects).
$settingsFile = $basePath . '/data/settings.json';
if (file_exists($settingsFile)) {
    $settings = json_decode((string)file_get_contents($settingsFile), true);
    $cdnBaseUrl = !empty($settings['cdnBaseUrl']) ? rtrim($settings['cdnBaseUrl'], '/') : 'https://assets.raggiesoft.com';
    $siteName = !empty($settings['siteName']) ? $settings['siteName'] : 'Ocean View Archives';
} else {
    $cdnBaseUrl = 'https://assets.raggiesoft.com';
    $siteName = 'Ocean View Archives';
}

// Locate the parent server root containing sibling `raggiesoft-assets` on disk:
//   - Local macOS dev: `/Users/michael/Developer/raggiesoft-servers` (3 levels up from `subdomains/books`)
//   - Production DigitalOcean Droplet: `/var/www` (1 level up from `/var/www/raggiesoft-book-library`)
// Reading local NVMe disk first avoids making round-trip HTTPS calls to the CDN during server-side rendering!
$localServerRoot = is_dir(dirname($basePath, 3) . '/raggiesoft-assets')
    ? dirname($basePath, 3)
    : (is_dir(dirname($basePath, 1) . '/raggiesoft-assets') ? dirname($basePath, 1) : dirname($basePath, 3));

// =============================================================================
// STEP 4: MATCH TOP-LEVEL PLATFORM ROUTES FIRST (`/`, `/library`, `/arcs`, ...)
// =============================================================================
// Boolean flags tracking which top-level screen (if any) the visitor requested.
$isCatalog = false;
$isGreatBeyondLibrary = false;
$isStoryCrossroadsLibrary = false;
$isParallelPerspectivesLibrary = false;
$isHome = false;
$isStoryArcs = false;
$isKnox = false;
$isAethelSaga = false;
$isAllIllustrations = false;
$isStats = false;
$isBookmarks = false;
$isSettings = false;
$isAccessibility = false;
$isAbout = false;
$isWelcome = false;
$isPlatformRoute = false;

if ($requestUri === '/') {
    $isHome = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Home';
} elseif ($requestUri === '/arcs' || $requestUri === '/story-arcs') {
    $isStoryArcs = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Story Arcs & Reading Playlists';
} elseif ($requestUri === '/illustrations') {
    $isAllIllustrations = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Library Table of Illustrations';
} elseif ($requestUri === '/stats') {
    $isStats = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Library Word Count & Scale Stats';
} elseif ($requestUri === '/library') {
    $isCatalog = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Library';
} elseif ($requestUri === '/great-beyond') {
    $isCatalog = true;
    $isGreatBeyondLibrary = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'The Great Beyond Library';
} elseif ($requestUri === '/story-crossroads') {
    $isCatalog = true;
    $isStoryCrossroadsLibrary = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'RaggieSoft Story Crossroads Library';
} elseif ($requestUri === '/parallel-perspectives') {
    $isCatalog = true;
    $isParallelPerspectivesLibrary = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'RaggieSoft Parallel Perspectives Library';
} elseif ($requestUri === '/knox') {
    $isKnox = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Project: KNOX';
} elseif ($requestUri === '/aethel-saga') {
    $isAethelSaga = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'The Silver Gauntlet of Aethel';
} elseif ($requestUri === '/bookmarks') {
    $isBookmarks = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Bookmarks';
} elseif ($requestUri === '/settings') {
    $isSettings = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Settings';
} elseif ($requestUri === '/accessibility') {
    $isAccessibility = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Accessibility';
} elseif ($requestUri === '/about') {
    $isAbout = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'About';
} elseif ($requestUri === '/welcome') {
    $isWelcome = true;
    $isPlatformRoute = true;
    $pageConfig['title'] = 'Welcome';
}

// =============================================================================
// STEP 5: RESOLVE NARRATIVE BOOK SERIES ROUTES (`data/routes/<seriesSlug>.json`)
// =============================================================================
// If the URL wasn't a top-level platform page (like `/library`), extract the first
// path segment (`/<seriesSlug>/...`, e.g. `katie`, `rachel`, `stardust-engine`)
// and check whether Paige compiled a route table at `data/routes/<seriesSlug>.json`.
$seriesSlug = '';
$routeData = [];
$hasValidBookSeries = false;
$isNotFound = false;

if (!$isPlatformRoute && preg_match('#^/([^/]+)#', $requestUri, $matches)) {
    $seriesSlug = $matches[1];
    $routeFile = $basePath . '/data/routes/' . $seriesSlug . '.json';
    if (file_exists($routeFile)) {
        $hasValidBookSeries = true;
        $routeData = json_decode((string)file_get_contents($routeFile), true) ?? [];
        // Every route JSON file has a `"common"` block holding shared book defaults
        $common = $routeData['common'] ?? [];

        // If a chapter has only 1 part, Paige collapses `/part-1-<slug>` to `/<slug>`.
        // Redirect any old `/part-1-<slug>` URL to its collapsed canonical URL (`301`).
        if (strpos($requestUri, '/part-1-') !== false) {
            $strippedPart1Uri = preg_replace('#/part-1-([^/]+)$#', '/$1', $requestUri);
            if (is_string($strippedPart1Uri) && !empty($routeData[$strippedPart1Uri])) {
                header('Location: ' . $strippedPart1Uri, true, 301);
                exit;
            }
        }

        // Support friendly `/<series>/sitemap` alias -> canonical `/<series>/story-map` (`301`)
        // for any Story Crossroads book that compiles a `/<series>/story-map` route.
        if ($requestUri === '/' . $seriesSlug . '/sitemap' && !empty($routeData['/' . $seriesSlug . '/story-map'])) {
            header('Location: /' . $seriesSlug . '/story-map', true, 301);
            exit;
        }

        // Merge defaults -> `"common"` -> specific URL entry (`Object.assign({}, pageConfig, common, routeSpecific)` in JS)
        $routeSpecific = $routeData[$requestUri] ?? [];
        $pageConfig = array_merge($pageConfig, $common, $routeSpecific);
        if (empty($routeSpecific['filePath'])) {
            // Canonical 301 Redirect for Filesystem-Style Chapter/Part Links:
            // Whenever Backstage dossiers, update dispatches, or internal notes link to a stable
            // filesystem path like `/rebecca/e003/c005/p004` or
            // `/rebecca/perspectives/rebecca-year-outside/e001/c001/p001`, match its `.md`
            // `filePath` inside `$routeData` and redirect (`301 Permanent`) straight to the
            // compiled human-readable slug URL!
            $rawSubPath = ltrim(substr($requestUri, strlen('/' . $seriesSlug)), '/');
            if ($rawSubPath !== '' && preg_match('#^(?:(?:perspectives|paths)/[a-z0-9-]+/)?e\d{3}/c\d{3}/[ps]\d{3}(?:\.md)?$#i', $rawSubPath)) {
                $wantMdPath = preg_replace('/\.md$/i', '', $rawSubPath) . '.md';
                foreach ($routeData as $candKey => $candVal) {
                    if ($candKey !== 'common' && is_array($candVal) && strcasecmp((string)($candVal['filePath'] ?? ''), $wantMdPath) === 0) {
                        header('Location: ' . $candKey, true, 301);
                        exit;
                    }
                }
            }

            // If Story Crossroads are parked for this series (`crossroads.json` absent),
            // gracefully 301-redirect any retired `/<series>/paths/...` or `/<series>/story-map` URL
            // to `/<series>` while automatically yielding to live Crossroads routes whenever active.
            if (
                str_starts_with($requestUri, '/' . $seriesSlug . '/paths/')
                || $requestUri === '/' . $seriesSlug . '/story-map'
                || $requestUri === '/' . $seriesSlug . '/sitemap'
            ) {
                header('Location: /' . $seriesSlug, true, 301);
                exit;
            }

            // If this is a valid book series (`$hasValidBookSeries === true`) and the requested
            // chapter/part URL no longer exists because the book's chapters were updated, split,
            // relocated, or removed, send the reader straight to the book's Table of Contents
            // (`/<series>/toc?updated=1&from=...`) so Book Reader displays a calm, dismissible
            // update notice (and a direct link to the chapter's new home when moved)!
            if (!empty($routeData['/' . $seriesSlug . '/toc']) && $requestUri !== '/' . $seriesSlug . '/toc') {
                $redirectTarget = '/' . $seriesSlug . '/toc?updated=1&from=' . rawurlencode($requestUri);
                header('Location: ' . $redirectTarget, true, 302);
                exit;
            }

            // Fallback if `/<series>/toc` itself is absent -> HTTP 404!
            $isNotFound = true;
        }
    } else {
        // First URL segment matched neither a platform route nor any `data/routes/<slug>.json` -> HTTP 404!
        $isNotFound = true;
    }
} elseif (!$isPlatformRoute) {
    $isNotFound = true;
}

// Send a genuine HTTP `404 Not Found` status header (prevents Google "Soft-404" penalties
// while still letting us render a friendly, themed Not Found screen inside Oliver!).
if ($isNotFound) {
    http_response_code(404);
}

// Determine which CSS theme file `header.php` should load (`raggiesoft-books` -> `theme-oceanview.min.css`)
$currentPageTheme = $pageConfig['theme'] ?? 'raggiesoft-books';

// =============================================================================
// STEP 6: LOAD BOOK TABLE OF CONTENTS (`toc.json`) & EBOOK DOWNLOAD SIZES
// =============================================================================
$toc_manifest = null;
$ebookSizes = [
    'epub' => '',
    'pdf' => '',
    'text_epub' => '',
    'text_pdf' => ''
];
if ($hasValidBookSeries && $seriesSlug !== '') {
    // Prefer instant local NVMe read if `raggiesoft-assets` sits beside this repo; fall back to CDN URL.
    // Note: `@` before `file_get_contents` suppresses PHP warnings if a file/URL fails to open,
    // letting us check truthiness cleanly on the next line.
    $localTocPath = $localServerRoot . '/raggiesoft-assets/raggiesoft-books/books/' . $seriesSlug . '/toc.json';
    if (is_file($localTocPath)) {
        $toc_manifestContent = @file_get_contents($localTocPath);
    } else {
        $toc_manifestUrl = $cdnBaseUrl . '/raggiesoft-books/books/' . $seriesSlug . '/toc.json';
        $toc_manifestContent = @file_get_contents($toc_manifestUrl);
    }
    $toc_manifest = $toc_manifestContent ? json_decode($toc_manifestContent, true) : null;

    // Resolve human-readable file sizes (e.g. `"14.2 MB"`) for the free EPUB/PDF download buttons
    if (!empty($routeData['common']['ebook_sizes']) && is_array($routeData['common']['ebook_sizes'])) {
        $ebookSizes = array_merge($ebookSizes, $routeData['common']['ebook_sizes']);
    } else {
        $localSizesFile = $basePath . '/data/ebook-sizes.json';
        if (file_exists($localSizesFile)) {
            $allLocalSizes = json_decode((string)@file_get_contents($localSizesFile), true);
            if (!empty($allLocalSizes[$seriesSlug]) && is_array($allLocalSizes[$seriesSlug])) {
                $ebookSizes = array_merge($ebookSizes, $allLocalSizes[$seriesSlug]);
            }
        }
    }
    if (empty($ebookSizes['epub']) && !empty($toc_manifest['ebook_sizes']) && is_array($toc_manifest['ebook_sizes'])) {
        $ebookSizes = array_merge($ebookSizes, $toc_manifest['ebook_sizes']);
    }
}

/**
 * =============================================================================
 * STEP 7: MULTI-CROSSROADS NARRATIVE GRAPH & DYNAMIC ACTIVE-PATH TOC RESOLVER
 * =============================================================================
 * Plain-English Explanation:
 *   Some novels under the **RaggieSoft Story Crossroads** imprint are interactive
 *   branching narratives where the reader makes a pivotal decision at one or more
 *   "Crossroads" points, unlocking different story routes (`segments`).
 *
 *   How do we remember which route a reader picked without user accounts or a database?
 *   1. We store a tiny JSON map in a browser cookie named `rs_cx_<seriesSlug>`
 *      (e.g. `{"crossroads_1": "option_b"}`).
 *   2. If a reader clicks an option link (`?path=<optId>`), resets (`?path=reset`),
 *      or opens a shared deep-link directly into a branch (`$pageConfig['requiredChoices']`),
 *      we update `$activeCrossroadsChoices` and persist the updated cookie via `setcookie()`.
 *   3. Finally, a `while` loop walks the directed graph of story segments starting at
 *      `"__root__"`, merging Eras/Chapters along the reader's chosen options until it
 *      either reaches the end of the novel or stops at the next unchosen Crossroads
 *      (`$pendingFrontierCrossroads`)!
 */
$seriesCrossroadsList      = is_array($toc_manifest['crossroads'] ?? null) ? $toc_manifest['crossroads'] : [];
$seriesPathsMap            = is_array($toc_manifest['paths'] ?? null) ? $toc_manifest['paths'] : [];
$seriesSegmentsMap         = is_array($toc_manifest['segments'] ?? null) ? $toc_manifest['segments'] : [];
$activeCrossroadsChoices   = [];
$activeCrossroadsChain     = [];
$tocWalkSteps              = [];
$pendingFrontierCrossroads = null;
$activeSegmentIdSet        = ['__root__' => true];
$activeStoryPathId         = null;
$activeStoryPathObj        = null;
$effectiveTocEras          = is_array($toc_manifest['eras'] ?? null) ? $toc_manifest['eras'] : [];

if ($hasValidBookSeries && $seriesSlug !== '' && !empty($seriesCrossroadsList) && !empty($seriesSegmentsMap)) {
    $safeBookCookieSlug = preg_replace('/[^a-z0-9_-]/i', '_', $seriesSlug);
    $cxMapCookieName    = 'rs_cx_' . $safeBookCookieSlug;
    $legacyCookieName   = 'rs_path_' . $safeBookCookieSlug;

    // Index Crossroads definitions by `id` for fast lookup
    $crossroadsById = [];
    foreach ($seriesCrossroadsList as $cxDef) {
        if (!empty($cxDef['id'])) {
            $crossroadsById[(string)$cxDef['id']] = $cxDef;
        }
    }

    // 7A. Load saved multi-crossroads choices map from `$_COOKIE` (with backwards-compatible fallback)
    if (!empty($_COOKIE[$cxMapCookieName])) {
        $decodedCookie = json_decode((string)$_COOKIE[$cxMapCookieName], true);
        if (is_array($decodedCookie)) {
            foreach ($decodedCookie as $k => $v) {
                if (is_string($k) && is_string($v) && isset($crossroadsById[$k]) && isset($seriesPathsMap[$v])) {
                    $activeCrossroadsChoices[$k] = $v;
                }
            }
        }
    } elseif (!empty($_COOKIE[$legacyCookieName]) && isset($seriesPathsMap[(string)$_COOKIE[$legacyCookieName]])) {
        $legOpt = $seriesPathsMap[(string)$_COOKIE[$legacyCookieName]];
        if (!empty($legOpt['required_choices']) && is_array($legOpt['required_choices'])) {
            foreach ($legOpt['required_choices'] as $rk => $rv) {
                $activeCrossroadsChoices[(string)$rk] = (string)$rv;
            }
        } elseif (!empty($legOpt['crossroads_id'])) {
            $activeCrossroadsChoices[(string)$legOpt['crossroads_id']] = (string)$legOpt['id'];
        }
    }

    // 7B. Apply explicit URL query (`?path=<optId>`, `?path=default`, `?path=reset`, or `?choices=<cx:opt,...>`)
    //     OR auto-hydrate ancestor `requiredChoices` when landing directly on a deep branch URL!
    $reqPathParam    = isset($_GET['path']) ? trim((string)$_GET['path']) : '';
    $reqCxParam      = isset($_GET['cx']) ? trim((string)$_GET['cx']) : '';
    $reqJumpParam    = !empty($_GET['jump']);
    $reqChoicesParam = isset($_GET['choices']) ? trim((string)$_GET['choices']) : '';
    $defaultPathSpec = is_array($toc_manifest['default_path'] ?? null) ? $toc_manifest['default_path'] : null;
    $defaultChoicesMap = is_array($defaultPathSpec['choices'] ?? null) ? $defaultPathSpec['choices'] : [];
    $cookieDirty     = false;

    if ($reqChoicesParam !== '') {
        // Cross-device shareable Story Map link (`?choices=cx1:opt1,cx2:opt2` or URL-encoded JSON object):
        // Lets a reader moving from one computer to a phone or tablet load their full route in one tap!
        $parsedShareMap = [];
        if (str_starts_with($reqChoicesParam, '{')) {
            $decJson = json_decode($reqChoicesParam, true);
            if (is_array($decJson)) {
                $parsedShareMap = $decJson;
            }
        } else {
            foreach (explode(',', $reqChoicesParam) as $pairToken) {
                $pairParts = explode(':', trim($pairToken), 2);
                if (count($pairParts) === 2) {
                    $parsedShareMap[trim($pairParts[0])] = trim($pairParts[1]);
                }
            }
        }
        $validatedShare = [];
        foreach ($parsedShareMap as $sk => $sv) {
            if (is_string($sk) && is_string($sv) && isset($crossroadsById[$sk]) && isset($seriesPathsMap[$sv])) {
                $validatedShare[$sk] = $sv;
            }
        }
        if (!empty($validatedShare)) {
            $activeCrossroadsChoices = $validatedShare;
            $cookieDirty = true;
        }
    } elseif ($reqPathParam === 'reset') {
        if ($reqCxParam !== '' && isset($activeCrossroadsChoices[$reqCxParam])) {
            unset($activeCrossroadsChoices[$reqCxParam]);
        } else {
            $activeCrossroadsChoices = [];
        }
        $cookieDirty = true;
    } elseif ($reqPathParam === 'default' && !empty($defaultChoicesMap)) {
        // 1-click "Select Original Storyline" preset for originally linear novels with bolted-on Crossroads!
        $activeCrossroadsChoices = [];
        foreach ($defaultChoicesMap as $dk => $dv) {
            if (isset($crossroadsById[(string)$dk]) && isset($seriesPathsMap[(string)$dv])) {
                $activeCrossroadsChoices[(string)$dk] = (string)$dv;
            }
        }
        $cookieDirty = true;
    } elseif ($reqPathParam !== '' && isset($seriesPathsMap[$reqPathParam])) {
        $targetSeg = $seriesPathsMap[$reqPathParam];
        // When `$reqJumpParam` (`?jump=1`) is set from a collapsed Sub-Branch Drawer on `/story-map`,
        // use `fallback_choices` so any partial-rejoin upstream turns needed to unlock that sub-branch
        // activate cleanly; otherwise use strict `required_choices` so earlier diamond choices stay intact.
        $ancSourceKey = ($reqJumpParam && !empty($targetSeg['fallback_choices']) && is_array($targetSeg['fallback_choices']))
            ? 'fallback_choices'
            : 'required_choices';
        if (!empty($targetSeg[$ancSourceKey]) && is_array($targetSeg[$ancSourceKey])) {
            foreach ($targetSeg[$ancSourceKey] as $rk => $rv) {
                $activeCrossroadsChoices[(string)$rk] = (string)$rv;
            }
        }
        if (!empty($targetSeg['crossroads_id'])) {
            $activeCrossroadsChoices[(string)$targetSeg['crossroads_id']] = $reqPathParam;
        }
        $cookieDirty = true;
    } elseif (!empty($pageConfig['requiredChoices']) && is_array($pageConfig['requiredChoices'])) {
        foreach ($pageConfig['requiredChoices'] as $rk => $rv) {
            if (($activeCrossroadsChoices[(string)$rk] ?? null) !== (string)$rv) {
                $activeCrossroadsChoices[(string)$rk] = (string)$rv;
                $cookieDirty = true;
            }
        }
    } elseif (!empty($pageConfig['pathId']) && isset($seriesPathsMap[(string)$pageConfig['pathId']])) {
        $pSeg = $seriesPathsMap[(string)$pageConfig['pathId']];
        if (!empty($pSeg['crossroads_id']) && ($activeCrossroadsChoices[(string)$pSeg['crossroads_id']] ?? null) !== (string)$pSeg['id']) {
            $activeCrossroadsChoices[(string)$pSeg['crossroads_id']] = (string)$pSeg['id'];
            $cookieDirty = true;
        }
    }

    // Save or clear the `Set-Cookie` HTTP header BEFORE applying ephemeral `defaultChoices`!
    // Why BEFORE `defaultChoices`?
    //   When a cold visitor deep-links to a shared post-rejoin chapter (e.g., Part 15),
    //   `defaultChoices` fills missing Crossroads keys IN MEMORY ONLY so `@if-path` blocks
    //   render coherently on that single scene—WITHOUT permanently polluting `rs_cx_<book>`
    //   cookies as if the reader had already played through Splits 1..N on the Table of Contents!
    if ($cookieDirty && !headers_sent()) {
        if (empty($activeCrossroadsChoices)) {
            setcookie($cxMapCookieName, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax']);
            setcookie($legacyCookieName, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax']);
        } else {
            setcookie($cxMapCookieName, json_encode($activeCrossroadsChoices, JSON_UNESCAPED_SLASHES), [
                'expires'  => time() + 31536000,
                'path'     => '/',
                'samesite' => 'Lax',
            ]);
        }
    }

    // Ephemeral in-memory fallback for shared post-convergence scene URLs ONLY (`!str_starts_with($currentFilePath, '__')`)
    if (
        $reqPathParam !== 'reset' &&
        !empty($currentFilePath) &&
        strpos((string)$currentFilePath, '__') !== 0 &&
        !empty($pageConfig['defaultChoices']) &&
        is_array($pageConfig['defaultChoices'])
    ) {
        foreach ($pageConfig['defaultChoices'] as $dk => $dv) {
            if (!isset($activeCrossroadsChoices[(string)$dk])) {
                $activeCrossroadsChoices[(string)$dk] = (string)$dv;
            }
        }
    }

    // 7C. Walk the Multi-Crossroads Segment Graph starting from `__root__`, stitching Eras/Chapters
    //     together seamlessly along the reader's active choices.
    $mergeSegmentEras = static function (array $baseEras, array $addEras): array {
        $merged = $baseEras;
        foreach ($addEras as $pEra) {
            $pEraNum = (int)($pEra['era_num'] ?? 0);
            $pEraScope = (string)($pEra['era_url'] ?? '');
            $matchedEraIdx = null;
            foreach ($merged as $mIdx => $mEra) {
                // Merge into the same Era card when two consecutive inline segments share `era_num` & `era_url`
                if ((int)($mEra['era_num'] ?? -1) === $pEraNum && (string)($mEra['era_url'] ?? '') === $pEraScope) {
                    $matchedEraIdx = $mIdx;
                    break;
                }
            }
            if ($matchedEraIdx === null) {
                $merged[] = $pEra;
            } else {
                foreach (($pEra['chapters'] ?? []) as $pChap) {
                    $pChapNum = (int)($pChap['chap_num'] ?? 0);
                    $matchedChapIdx = null;
                    foreach (($merged[$matchedEraIdx]['chapters'] ?? []) as $mcIdx => $mChap) {
                        if ((int)($mChap['chap_num'] ?? -1) === $pChapNum) {
                            $matchedChapIdx = $mcIdx;
                            break;
                        }
                    }
                    if ($matchedChapIdx === null) {
                        $merged[$matchedEraIdx]['chapters'][] = $pChap;
                    } else {
                        $merged[$matchedEraIdx]['chapters'][$matchedChapIdx]['parts'] = array_merge(
                            $merged[$matchedEraIdx]['chapters'][$matchedChapIdx]['parts'] ?? [],
                            $pChap['parts'] ?? []
                        );
                        $merged[$matchedEraIdx]['chapters'][$matchedChapIdx]['word_count'] =
                            (int)($merged[$matchedEraIdx]['chapters'][$matchedChapIdx]['word_count'] ?? 0)
                            + (int)($pChap['word_count'] ?? 0);
                        $merged[$matchedEraIdx]['chapters'][$matchedChapIdx]['illustration_count'] =
                            (int)($merged[$matchedEraIdx]['chapters'][$matchedChapIdx]['illustration_count'] ?? 0)
                            + (int)($pChap['illustration_count'] ?? 0);
                    }
                }
                $merged[$matchedEraIdx]['word_count'] =
                    (int)($merged[$matchedEraIdx]['word_count'] ?? 0) + (int)($pEra['word_count'] ?? 0);
                $merged[$matchedEraIdx]['illustration_count'] =
                    (int)($merged[$matchedEraIdx]['illustration_count'] ?? 0) + (int)($pEra['illustration_count'] ?? 0);
            }
        }
        return $merged;
    };

    $walkEras = [];
    $cursorSegId = (string)($toc_manifest['root_segment_id'] ?? '__root__');
    $visitedSegs = []; // Cycle-prevention set so a malformed JSON graph can never loop infinitely

    while ($cursorSegId !== '' && isset($seriesSegmentsMap[$cursorSegId]) && !isset($visitedSegs[$cursorSegId])) {
        $visitedSegs[$cursorSegId] = true;
        $activeSegmentIdSet[$cursorSegId] = true;
        $segDef = $seriesSegmentsMap[$cursorSegId];
        if ($cursorSegId !== '__root__') {
            $activeStoryPathId  = $cursorSegId;
            $activeStoryPathObj = $segDef;
        }
        $segEras = is_array($segDef['eras'] ?? null) ? $segDef['eras'] : [];
        $walkEras = $mergeSegmentEras($walkEras, $segEras);

        $nextCxId = isset($segDef['next_crossroads_id']) ? trim((string)$segDef['next_crossroads_id']) : '';
        if ($nextCxId === '' || !isset($crossroadsById[$nextCxId])) {
            $tocWalkSteps[] = [
                'segment_id'    => $cursorSegId,
                'eras'          => $segEras,
                'crossroads'    => null,
                'chosen_option' => null,
            ];
            break;
        }

        $cxObj = $crossroadsById[$nextCxId];
        $chosenOptId = $activeCrossroadsChoices[$nextCxId] ?? '';
        $matchedOptObj = null;
        if ($chosenOptId !== '') {
            foreach (($cxObj['options'] ?? []) as $candOpt) {
                if ((string)($candOpt['id'] ?? '') === $chosenOptId) {
                    $matchedOptObj = $candOpt;
                    break;
                }
            }
        }

        if ($matchedOptObj === null || !isset($seriesSegmentsMap[$chosenOptId])) {
            // Reader has not chosen at `$nextCxId` yet — stop here and surface `$cxObj` right after `$segEras`!
            $pendingFrontierCrossroads = $cxObj;
            $tocWalkSteps[] = [
                'segment_id'    => $cursorSegId,
                'eras'          => $segEras,
                'crossroads'    => $cxObj,
                'chosen_option' => null,
            ];
            break;
        }

        $activeCrossroadsChain[] = [
            'crossroads'    => $cxObj,
            'chosen_option' => $matchedOptObj,
        ];
        $tocWalkSteps[] = [
            'segment_id'    => $cursorSegId,
            'eras'          => $segEras,
            'crossroads'    => $cxObj,
            'chosen_option' => $matchedOptObj,
        ];
        $cursorSegId = $chosenOptId;
    }

    $effectiveTocEras = $walkEras;
}

// =============================================================================
// STEP 8: COMPUTE CANONICAL URL, ROBOTS DIRECTIVE, & SOCIAL PREVIEW METADATA
// =============================================================================
// Every indexable page gets a unique `<title>`, `<meta name="description">`,
// OpenGraph (`og:*`), and Twitter Card (`twitter:*`) payload consumed by `header.php`.
// Utility/personal screens (`404`, `/bookmarks`, `/settings`, `/welcome`) get `noindex, follow`
// so search engines follow their outbound links without indexing empty user-local screens.
$canonicalUrl = 'https://books.raggiesoft.com' . ($requestUri === '/' ? '/' : rtrim($requestUri, '/'));
$ogUrl = $canonicalUrl;
$isNoIndexRoute = ($isNotFound || $isBookmarks || $isSettings || $isWelcome);
$robotsMeta = $isNoIndexRoute
    ? 'noindex, follow'
    : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
$ogType = 'website';
$ogImage = $cdnBaseUrl . '/raggiesoft-books/images/og/oceanview-archives.jpg';
$ogImageAlt = 'Ocean View Archives — RaggieSoft Book Reader';
$metaDescription = '';
$ogDescription = '';
$ogTitle = 'Ocean View Archives';

// Resolve route-specific titles, unique descriptions (<= 155 chars), OpenGraph types, and artwork
if ($isNotFound) {
    $siteName = 'Page Not Found | Ocean View Archives';
    $ogTitle = 'Page Not Found | Ocean View Archives';
    $ogDescription = 'This page could not be found in the Ocean View Archives. Browse the full library catalog or return to the homepage.';
    if ($hasValidBookSeries && $seriesSlug !== '') {
        $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/' . $seriesSlug . '.jpg';
    }
} elseif ($isHome) {
    $siteName = 'RaggieSoft Book Reader — Ocean View Archives';
    $ogTitle = 'RaggieSoft Book Reader — Ocean View Archives';
    $ogDescription = 'Read free serialized novels, interactive Story Crossroads editions, and illustrated lore from Ocean View Archives in Book Reader.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/og/oceanview-archives.jpg';
    $ogImageAlt = 'Ocean View Archives — RaggieSoft Media literary imprint and RaggieSoft Book Reader';
} elseif ($isCatalog && $isGreatBeyondLibrary) {
    $siteName = 'The Great Beyond Library | RaggieSoft Book Reader';
    $ogTitle = 'The Great Beyond Library | RaggieSoft Book Reader';
    $ogDescription = 'Read stories set inside The Great Beyond and Grand Concourse Zero, each linked back to the book where those characters lived in life.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/orchard-light.jpg';
    $ogImageAlt = 'The Great Beyond Library inside RaggieSoft Book Reader';
} elseif ($isCatalog && $isStoryCrossroadsLibrary) {
    $siteName = 'Story Crossroads Library | RaggieSoft Book Reader';
    $ogTitle = 'Story Crossroads Library | RaggieSoft Book Reader';
    $ogDescription = 'Browse interactive RaggieSoft Story Crossroads novels curated by Rowan and Iris Hawthorne—every route coequal, free in Book Reader.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/story-crossroads-imprint.jpg';
    $ogImageAlt = 'RaggieSoft Story Crossroads interactive novel bookshelf inside RaggieSoft Book Reader';
} elseif ($isCatalog && $isParallelPerspectivesLibrary) {
    $siteName = 'Parallel Perspectives Library | RaggieSoft Book Reader';
    $ogTitle = 'Parallel Perspectives Library | RaggieSoft Book Reader';
    $ogDescription = 'Read Ocean View Archives novels with attached Parallel Perspectives character mini-novels—following major separations that reunite.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/rebecca.jpg';
    $ogImageAlt = 'RaggieSoft Parallel Perspectives multi-viewpoint novel shelf inside RaggieSoft Book Reader';
} elseif ($isCatalog) {
    $siteName = 'Fiction Library Catalog | Ocean View Archives';
    $ogTitle = 'Fiction Library Catalog | Ocean View Archives';
    $ogDescription = 'Browse all serialized novels, sagas, and illustrated volumes in the Ocean View Archives library with free EPUB and PDF editions.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/og/contemporary_v2.jpg';
    $ogImageAlt = 'Ocean View Archives Contemporary Fiction Library catalog';
} elseif ($isAllIllustrations) {
    $siteName = 'Scene Illustrations Gallery | Ocean View Archives';
    $ogTitle = 'Scene Illustrations Gallery | Ocean View Archives';
    $ogDescription = 'Explore 450+ illustrated story scenes across The Rachel Narrative, The Eleventh Child, The Uncharted Waystation, and Ocean View Archives.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/rachel.jpg';
    $ogImageAlt = 'Scene Illustrations Gallery across Ocean View Archives novels';
} elseif ($isStats) {
    $siteName = 'Manuscript Word Counts & Scale | Ocean View Archives';
    $ogTitle = 'Manuscript Word Counts & Scale | Ocean View Archives';
    $ogDescription = 'Explore live manuscript word counts, page estimates, and reading times across every novel in the Ocean View Archives library.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/rachel.jpg';
    $ogImageAlt = 'Manuscript word counts and publishing scale across Ocean View Archives';
} elseif ($isKnox) {
    $siteName = 'Project: KNOX Universe | Ocean View Archives';
    $ogTitle = 'Project: KNOX Universe | Ocean View Archives';
    $ogDescription = 'On a high-gravity frontier world in the Telsan Gap, twins Anya and Kael Rostova evade the monolithic Axiom Archival Division.';
    $ogImage = $cdnBaseUrl . '/engine-room-records/artists/the-stardust-engine/2017-knox-ost/social-preview.jpg';
    $ogImageAlt = 'Project: KNOX science-fiction universe banner';
} elseif ($isAethelSaga) {
    $siteName = 'The Silver Gauntlet of Aethel | Ocean View Archives';
    $ogTitle = 'The Silver Gauntlet of Aethel | Ocean View Archives';
    $ogDescription = 'Two twins. One broken world. Follow Kaelan and Kaela across the four mythic eras of Aethel inside the Ocean View Archives.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/aethel/images/aethel-hero.jpg';
    $ogImageAlt = 'The Silver Gauntlet of Aethel epic fantasy saga banner';
} elseif ($isAbout) {
    $siteName = 'About Ocean View Archives | RaggieSoft Book Reader';
    $ogTitle = 'About Ocean View Archives | RaggieSoft Book Reader';
    $ogDescription = 'Learn about Ocean View Archives, the literary imprint created by Michael P. Ragsdale featuring free CC BY-SA 4.0 novels and lore.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/og/oceanview-archives.jpg';
    $ogImageAlt = 'About Ocean View Archives and RaggieSoft Book Reader';
} elseif ($isAccessibility) {
    $siteName = 'Accessibility Statement | RaggieSoft Book Reader';
    $ogTitle = 'Accessibility Statement | RaggieSoft Book Reader';
    $ogDescription = 'Read how RaggieSoft Book Reader supports screen readers, keyboard navigation, customizable typography, and comfortable reading modes.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/katie.jpg';
    $ogImageAlt = 'RaggieSoft Book Reader accessibility features';
} elseif ($isBookmarks) {
    $siteName = 'Saved Bookmarks | RaggieSoft Book Reader';
    $ogTitle = 'Saved Bookmarks | RaggieSoft Book Reader';
    $ogDescription = 'Jump back into your saved chapters and reading progress in the RaggieSoft Book Reader.';
} elseif ($isSettings) {
    $siteName = 'Reading Settings | RaggieSoft Book Reader';
    $ogTitle = 'Reading Settings | RaggieSoft Book Reader';
    $ogDescription = 'Customize fonts, text spacing, and light or dark reading themes in the RaggieSoft Book Reader.';
} elseif ($isWelcome) {
    $siteName = 'Welcome | RaggieSoft Book Reader';
    $ogTitle = 'Welcome | RaggieSoft Book Reader';
    $ogDescription = 'Set up your preferred reading experience in the RaggieSoft Book Reader.';
} elseif ($isStoryArcs) {
    $siteName = 'Story Arcs & Reading Playlists | Ocean View Archives';
    $ogTitle = 'Story Arcs & Reading Playlists | Ocean View Archives';
    $ogDescription = 'Follow curated chapter-by-chapter Story Arcs across Ocean View Archives novels, complete with behind-the-scenes bonus scenes.';
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/scenes/katie/b004/jun_2003_pavilion_accepted_apology_wesley_cheering_hug.jpg';
    $ogImageAlt = 'Story Arcs and Reading Playlists in the RaggieSoft Book Reader';
} elseif ($hasValidBookSeries && $seriesSlug !== '') {
    // Inside a specific novel (`/<seriesSlug>`, `/<seriesSlug>/toc`, `/<seriesSlug>/illustrations`,
    // Era overview, Chapter overview, or individual Manuscript Part `eXXX/cXXX/pXXX.md`).
    $seriesTitle = !empty($toc_manifest['series_title'])
        ? trim((string)$toc_manifest['series_title'])
        : ucwords(str_replace('-', ' ', $seriesSlug));
    $seriesShortDesc = !empty($toc_manifest['series_short_description'])
        ? trim((string)$toc_manifest['series_short_description'])
        : (!empty($toc_manifest['series_description']) ? trim((string)$toc_manifest['series_description']) : "Read {$seriesTitle} free in the RaggieSoft Book Reader on Ocean View Archives.");
    $ogImage = $cdnBaseUrl . '/raggiesoft-books/images/covers/og/' . $seriesSlug . '.jpg';
    $ogImageAlt = "Cover artwork and title card for {$seriesTitle}";

    // Paige sets special sentinel tokens (`__SERIES_LANDING__`, `__TOC__`, `__ILLUSTRATIONS__`,
    // `__ERA_TOC__|...`, `__CHAP_TOC__|...`) in `filePath` for index views, and relative `.md`
    // paths (`e001/c001/p001.md`) for actual story chapters.
    $actualFilePath = (string)($pageConfig['filePath'] ?? '');
    $seriesWordStats = $toc_manifest['word_stats'] ?? ($routeData['common']['word_stats'] ?? []);
    $seriesStoryWords = (int)($seriesWordStats['story_word_count'] ?? 0);
    $seriesEraCount   = (int)($seriesWordStats['era_count'] ?? count($toc_manifest['eras'] ?? []));
    $seriesChapCount  = (int)($seriesWordStats['chapter_count'] ?? 0);
    $seriesPartCount  = (int)($seriesWordStats['part_count'] ?? 0);
    $seriesIllusCount = (int)($toc_manifest['illustration_count'] ?? ($routeData['common']['illustration_count'] ?? 0));

    // Closure (`use ($cdnBaseUrl)` captures `$cdnBaseUrl` from the outer scope, which is explicit in PHP!)
    $resolveManifestImg = static function (string $rawImg) use ($cdnBaseUrl): string {
        $trimmed = trim($rawImg);
        if ($trimmed === '') return '';
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }
        return $cdnBaseUrl . '/' . ltrim($trimmed, '/');
    };

    if ($actualFilePath === '__SERIES_LANDING__') {
        $ogType = 'book';
        $siteName = "{$seriesTitle} | Ocean View Archives";
        $ogTitle = $truncateSeoText("{$seriesTitle} | Ocean View Archives", 60);
        $ogDescription = $truncateSeoText($seriesShortDesc, 155);
    } elseif ($actualFilePath === '__TOC__') {
        $siteName = "Table of Contents — {$seriesTitle} | Ocean View Archives";
        $ogTitle = $truncateSeoText("Table of Contents — {$seriesTitle}", 60);
        $tocDescRaw = "Browse all {$seriesEraCount} story eras, {$seriesChapCount} chapters, and {$seriesPartCount} parts of {$seriesTitle}"
            . ($seriesStoryWords > 0 ? ' (' . number_format($seriesStoryWords) . ' story words) — ' . $seriesShortDesc : ' — ' . $seriesShortDesc);
        $ogDescription = $truncateSeoText($tocDescRaw, 155);
    } elseif ($actualFilePath === '__STORY_MAP__') {
        $cxCountSeo = count(is_array($toc_manifest['crossroads'] ?? null) ? $toc_manifest['crossroads'] : []);
        $siteName = "Full Story Map — {$seriesTitle} | RaggieSoft Story Crossroads";
        $ogTitle = $truncateSeoText("Full Story Map — {$seriesTitle}", 60);
        $mapDescRaw = "Explore all {$cxCountSeo} Story Crossroads signposts, branching routes, and chapters across {$seriesTitle} — {$seriesShortDesc}";
        $ogDescription = $truncateSeoText($mapDescRaw, 155);
    } elseif ($actualFilePath === '__ILLUSTRATIONS__') {
        $siteName = "Table of Illustrations — {$seriesTitle} | Ocean View Archives";
        $ogTitle = $truncateSeoText("Illustrations ({$seriesIllusCount}) — {$seriesTitle}", 60);
        $ogDescription = $truncateSeoText(
            $seriesIllusCount > 0
                ? "Explore all {$seriesIllusCount} illustrated story scenes from {$seriesTitle} in chronological reading order on Ocean View Archives."
                : "Browse scene illustrations for {$seriesTitle} on Ocean View Archives.",
            155
        );
        // Promote first illustrated scene plate in the book if available (`break 3` exits all 3 nested `foreach` loops!)
        if (!empty($toc_manifest['eras']) && is_array($toc_manifest['eras'])) {
            foreach ($toc_manifest['eras'] as $eItem) {
                foreach (($eItem['chapters'] ?? []) as $cItem) {
                    foreach (($cItem['parts'] ?? []) as $pItem) {
                        if (!empty($pItem['image'])) {
                            $ogImage = $resolveManifestImg((string)$pItem['image']);
                            if (!empty($pItem['image_alt'])) {
                                $ogImageAlt = (string)$pItem['image_alt'];
                            }
                            break 3;
                        }
                    }
                }
            }
        }
    } elseif (str_starts_with($actualFilePath, '__ERA_TOC__|')) {
        $eraTokenParts = explode('|', $actualFilePath);
        if (count($eraTokenParts) >= 3) {
            $tokenPathId = $eraTokenParts[1];
            $eraIdx = (int)$eraTokenParts[2];
            $eraObj = $seriesPathsMap[$tokenPathId]['eras'][$eraIdx] ?? null;
        } else {
            $eraIdx = (int)($eraTokenParts[1] ?? 0);
            $eraObj = $toc_manifest['eras'][$eraIdx] ?? null;
        }
        $eraTitle = !empty($eraObj['era_title']) ? trim((string)$eraObj['era_title']) : trim((string)($pageConfig['title'] ?? 'Story Era'));
        $eraChaps = is_array($eraObj['chapters'] ?? null) ? $eraObj['chapters'] : [];
        $firstEraPart = $eraChaps[0]['parts'][0] ?? null;
        $eraBaseDesc = !empty($eraObj['era_description'])
            ? trim((string)$eraObj['era_description'])
            : ("Read {$eraTitle} (" . count($eraChaps) . ' ' . (count($eraChaps) === 1 ? 'chapter' : 'chapters') . ") in {$seriesTitle}: " . ($firstEraPart['excerpt'] ?? $seriesShortDesc));
        $siteName = "{$eraTitle} — {$seriesTitle} | Ocean View Archives";
        $ogTitle = $truncateSeoText("{$eraTitle} | {$seriesTitle}", 60);
        $ogDescription = $truncateSeoText($eraBaseDesc, 155);
        foreach ($eraChaps as $cItem) {
            foreach (($cItem['parts'] ?? []) as $pItem) {
                if (!empty($pItem['image'])) {
                    $ogImage = $resolveManifestImg((string)$pItem['image']);
                    if (!empty($pItem['image_alt'])) {
                        $ogImageAlt = (string)$pItem['image_alt'];
                    }
                    break 2;
                }
            }
        }
    } elseif (str_starts_with($actualFilePath, '__CHAP_TOC__|')) {
        $idxParts = explode('|', $actualFilePath);
        if (count($idxParts) >= 4) {
            $tokenPathId = $idxParts[1];
            $eraIdx = (int)$idxParts[2];
            $chapIdx = (int)$idxParts[3];
            $eraObj = $seriesPathsMap[$tokenPathId]['eras'][$eraIdx] ?? null;
        } else {
            $eraIdx = (int)($idxParts[1] ?? 0);
            $chapIdx = (int)($idxParts[2] ?? 0);
            $eraObj = $toc_manifest['eras'][$eraIdx] ?? null;
        }
        $chapObj = $eraObj['chapters'][$chapIdx] ?? null;
        $chapTitle = html_entity_decode(
            !empty($chapObj['chap_title']) ? trim((string)$chapObj['chap_title']) : trim((string)($pageConfig['title'] ?? 'Chapter')),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
        $chapParts = is_array($chapObj['parts'] ?? null) ? $chapObj['parts'] : [];
        $firstChapPart = $chapParts[0] ?? null;
        $chapBaseDesc = "Read {$chapTitle} (" . count($chapParts) . ' ' . (count($chapParts) === 1 ? 'part' : 'parts') . ") in {$seriesTitle}: " . ($firstChapPart['excerpt'] ?? $seriesShortDesc);
        $siteName = "{$chapTitle} — {$seriesTitle} | Ocean View Archives";
        $ogTitle = $truncateSeoText("{$chapTitle} | {$seriesTitle}", 60);
        $ogDescription = $truncateSeoText($chapBaseDesc, 155);
        foreach ($chapParts as $pItem) {
            if (!empty($pItem['image'])) {
                $ogImage = $resolveManifestImg((string)$pItem['image']);
                if (!empty($pItem['image_alt'])) {
                    $ogImageAlt = (string)$pItem['image_alt'];
                }
                break;
            }
        }
    } else {
        // Deep Manuscript Part (`eXXX/cXXX/pXXX.md` or `paths/<id>/eXXX/cXXX/pXXX.md`)
        $ogType = 'article';
        $partTitle = trim((string)($pageConfig['title'] ?? 'Chapter'));
        $matchedTocPart = null;
        $matchedEraTitle = '';
        $matchedChapTitle = '';
        $allSearchableEras = is_array($toc_manifest['eras'] ?? null) ? $toc_manifest['eras'] : [];
        foreach ($seriesPathsMap as $spDef) {
            if (!empty($spDef['eras']) && is_array($spDef['eras'])) {
                $allSearchableEras = array_merge($allSearchableEras, $spDef['eras']);
            }
        }
        foreach ($allSearchableEras as $eItem) {
            foreach (($eItem['chapters'] ?? []) as $cItem) {
                foreach (($cItem['parts'] ?? []) as $pItem) {
                    if (($pItem['file_path'] ?? '') === $actualFilePath) {
                        $matchedTocPart = $pItem;
                        $matchedEraTitle = html_entity_decode((string)($eItem['era_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $matchedChapTitle = html_entity_decode((string)($cItem['chap_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        break 3;
                    }
                }
            }
        }
        if (!empty($matchedTocPart['part_title'])) {
            $partTitle = trim((string)$matchedTocPart['part_title']);
        }
        $siteName = "{$partTitle} | {$seriesTitle}";
        $ogTitle = $truncateSeoText("{$partTitle} | {$seriesTitle}", 60);
        if (!empty($matchedTocPart['excerpt'])) {
            $ogDescription = $truncateSeoText((string)$matchedTocPart['excerpt'], 155);
        } else {
            $ogDescription = $truncateSeoText($seriesShortDesc, 155);
        }
        if (!empty($matchedTocPart['image'])) {
            $ogImage = $resolveManifestImg((string)$matchedTocPart['image']);
            if (!empty($matchedTocPart['image_alt'])) {
                $ogImageAlt = (string)$matchedTocPart['image_alt'];
            } else {
                $ogImageAlt = "{$partTitle} — {$seriesTitle}";
            }
        }
    }
}

// =============================================================================
// STEP 9: PREFETCH LIVE MARKDOWN MANUSCRIPT & PARSE YAML FRONTMATTER OVERRIDES
// =============================================================================
// Why prefetch the `.md` file here in `isabel.php` BEFORE `header.php` runs?
//   1. `<head>` (emitted by `header.php`) needs any frontmatter `image:`, `image_alt:`,
//      `og_title:`, or `og_description:` overrides BEFORE `sophia/oliver.php` renders `<body>`.
//   2. Storing the string in `$prefetchedMdContent` lets `sophia/oliver.php` reuse it
//      immediately without reading the disk or CDN a second time!
//   3. If the `.md` file is missing everywhere, we can still set `http_response_code(404)`
//      cleanly before any HTML headers have been sent!
$prefetchedMdContent = null;
if ($hasValidBookSeries && !empty($pageConfig['filePath'])) {
    $actualFilePath = (string)$pageConfig['filePath'];
    $isSpecial = in_array($actualFilePath, ['__SERIES_LANDING__', '__TOC__', '__STORY_MAP__', '__ILLUSTRATIONS__'], true)
        || str_starts_with($actualFilePath, '__ERA_TOC__|')
        || str_starts_with($actualFilePath, '__CHAP_TOC__|');

    if (!$isSpecial) {
        $localAssetMdPath = $localServerRoot . '/raggiesoft-assets/raggiesoft-books/books/' . $seriesSlug . '/' . ltrim($actualFilePath, '/');
        $localNarrMdPath  = $localServerRoot . '/raggiesoft-narratives/books/' . $seriesSlug . '/' . ltrim($actualFilePath, '/');
        if (is_file($localAssetMdPath)) {
            $prefetchedContent = @file_get_contents($localAssetMdPath);
        } elseif (is_file($localNarrMdPath)) {
            $prefetchedContent = @file_get_contents($localNarrMdPath);
        } else {
            $mdUrl = $cdnBaseUrl . '/raggiesoft-books/books/' . $seriesSlug . '/' . ltrim($actualFilePath, '/');
            $prefetchedContent = @file_get_contents($mdUrl);
        }

        if ($prefetchedContent !== false) {
            // Expand `{{CDN}}` and `{{cms}}` asset macros right away
            $prefetchedMdContent = str_replace(['{{CDN}}', '{{cms}}'], $cdnBaseUrl, $prefetchedContent);

            // Lightweight YAML frontmatter parser: matches everything between the opening `---`
            // on line 1 and the closing `---` delimiter. Supports scalar `key: value` lines,
            // multi-line YAML lists (`images:\n  - path/to/scene.jpg`), AND Story Crossroads
            // path-aware maps (`image_by_path:`, `image_alt_by_path:`, `theme_by_path:`)!
            if (preg_match('/^---\s*[\r\n]+(.*?)[\r\n]+---\s*[\r\n]+/s', $prefetchedMdContent, $matches)) {
                $rawFrontmatter = $matches[1];
                $lines = explode("\n", $rawFrontmatter);
                $fmTitle = '';
                $fmOgTitle = '';
                $fmOgDesc = '';
                $fmImage = '';
                $fmImageAlt = '';
                $fmImageIfPath = '';
                $fmMatchedImage = '';
                $fmMatchedImageAlt = '';
                $fmImageByPath = [];
                $fmImageAltByPath = [];
                $fmOgImage = '';
                $currentFmArrayKey = null;
                $currentFmMapKey = null;
                $currentFmMapSubKey = null;

                // Unquotes a single YAML frontmatter scalar and unescapes inner `\"`, `\'`, and `\$` sequences
                $unquoteIsabelYaml = static function (string $rawVal): string {
                    $v = trim($rawVal);
                    if ((str_starts_with($v, '"') && str_ends_with($v, '"')) ||
                        (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                        $v = substr($v, 1, -1);
                    }
                    return str_replace(['\"', "\'", '\$'], ['"', "'", '$'], $v);
                };

                foreach ($lines as $rawFmLine) {
                    $isIndented = ($rawFmLine !== '' && ($rawFmLine[0] === ' ' || $rawFmLine[0] === "\t"));
                    $line = trim($rawFmLine);
                    if ($line === '' || str_starts_with($line, '#')) continue;

                    // Handle 2-level YAML map entries under `image_by_path:`, `image_alt_by_path:`, or `theme_by_path:`
                    if ($isIndented && $currentFmMapKey !== null) {
                        if (str_starts_with($line, '-') && $currentFmMapSubKey !== null) {
                            $itemVal = $unquoteIsabelYaml(substr($line, 1));
                            if ($itemVal !== '') {
                                if ($currentFmMapKey === 'image_by_path' && !isset($fmImageByPath[$currentFmMapSubKey])) {
                                    $fmImageByPath[$currentFmMapSubKey] = $itemVal;
                                } elseif ($currentFmMapKey === 'image_alt_by_path' && !isset($fmImageAltByPath[$currentFmMapSubKey])) {
                                    $fmImageAltByPath[$currentFmMapSubKey] = $itemVal;
                                }
                            }
                            continue;
                        }
                        if (strpos($line, ':') !== false) {
                            list($subK, $subV) = explode(':', $line, 2);
                            $subK = trim($subK, "\"' \t");
                            $subV = trim($subV);
                            if ($subV === '') {
                                $currentFmMapSubKey = $subK;
                            } else {
                                $currentFmMapSubKey = null;
                                $cleanSubV = $unquoteIsabelYaml($subV);
                                if ($cleanSubV !== '') {
                                    if ($currentFmMapKey === 'image_by_path' && !isset($fmImageByPath[$subK])) {
                                        $fmImageByPath[$subK] = $cleanSubV;
                                    } elseif ($currentFmMapKey === 'image_alt_by_path' && !isset($fmImageAltByPath[$subK])) {
                                        $fmImageAltByPath[$subK] = $cleanSubV;
                                    }
                                }
                            }
                            continue;
                        }
                    }

                    // Handle 1-level YAML list item (`- "scene.jpg"`) belonging to the previous `key:` line
                    if (str_starts_with($line, '-') && $currentFmArrayKey !== null) {
                        $itemVal = $unquoteIsabelYaml(substr($line, 1));
                        if (($currentFmArrayKey === 'image' || $currentFmArrayKey === 'images') && $fmImage === '' && $itemVal !== '') {
                            $fmImage = $itemVal;
                        } elseif (($currentFmArrayKey === 'image_alt' || $currentFmArrayKey === 'image_alts') && $fmImageAlt === '' && $itemVal !== '') {
                            $fmImageAlt = $itemVal;
                        } elseif ($currentFmArrayKey === 'image_when_matched' && $fmMatchedImage === '' && $itemVal !== '') {
                            $fmMatchedImage = $itemVal;
                        } elseif ($currentFmArrayKey === 'image_alt_when_matched' && $fmMatchedImageAlt === '' && $itemVal !== '') {
                            $fmMatchedImageAlt = $itemVal;
                        }
                        continue;
                    }

                    // Handle top-level `key: value` scalar line (or `key:` header starting a YAML list or map)
                    if (strpos($line, ':') !== false) {
                        list($key, $val) = explode(':', $line, 2);
                        $key = trim($key);
                        $val = trim($val);
                        $currentFmMapKey = null;
                        $currentFmMapSubKey = null;
                        if ($val === '') {
                            if (in_array($key, ['image_by_path', 'image_alt_by_path', 'theme_by_path'], true)) {
                                $currentFmMapKey = $key;
                                $currentFmArrayKey = null;
                            } else {
                                $currentFmArrayKey = $key;
                            }
                            continue;
                        }
                        $currentFmArrayKey = null;
                        $val = $unquoteIsabelYaml($val);

                        if ($key === 'title' && $val !== '') $fmTitle = $val;
                        if ($key === 'og_title' && $val !== '') $fmOgTitle = $val;
                        if (($key === 'og_description' || $key === 'summary') && $val !== '') $fmOgDesc = $val;
                        if (($key === 'image' || $key === 'images') && $val !== '' && $fmImage === '') $fmImage = $val;
                        if (($key === 'image_alt' || $key === 'image_alts') && $val !== '' && $fmImageAlt === '') $fmImageAlt = $val;
                        if ($key === 'image_if_path' && $val !== '') $fmImageIfPath = $val;
                        if ($key === 'image_when_matched' && $val !== '' && $fmMatchedImage === '') $fmMatchedImage = $val;
                        if ($key === 'image_alt_when_matched' && $val !== '' && $fmMatchedImageAlt === '') $fmMatchedImageAlt = $val;
                        if ($key === 'og_image' && $val !== '') $fmOgImage = $val;
                    } else {
                        $currentFmArrayKey = null;
                        $currentFmMapKey = null;
                        $currentFmMapSubKey = null;
                    }
                }

                // 1. Evaluate `image_by_path:` / `image_alt_by_path:` map against `$activeSegmentIdSet`
                foreach ($fmImageByPath as $candPathKey => $candImgVal) {
                    $pathMatched = false;
                    foreach (array_filter(array_map('trim', explode(',', (string)$candPathKey))) as $tok) {
                        if (str_starts_with($tok, '!')) {
                            $negId = trim(substr($tok, 1));
                            if ($negId !== '' && empty($activeSegmentIdSet[$negId])) { $pathMatched = true; break; }
                        } elseif (!empty($activeSegmentIdSet[$tok])) {
                            $pathMatched = true; break;
                        }
                    }
                    if ($pathMatched && $candImgVal !== '') {
                        $fmImage = $candImgVal;
                        if (!empty($fmImageAltByPath[$candPathKey])) {
                            $fmImageAlt = $fmImageAltByPath[$candPathKey];
                        }
                        break;
                    }
                }

                // 2. Also support scalar `image_if_path` + `image_when_matched` alias if present
                if ($fmImageIfPath !== '' && $fmMatchedImage !== '') {
                    $ifTokens = array_filter(array_map('trim', explode(',', $fmImageIfPath)));
                    $condMatched = false;
                    foreach ($ifTokens as $tok) {
                        if (str_starts_with($tok, '!')) {
                            $negId = trim(substr($tok, 1));
                            if ($negId !== '' && empty($activeSegmentIdSet[$negId])) {
                                $condMatched = true;
                                break;
                            }
                        } elseif (!empty($activeSegmentIdSet[$tok])) {
                            $condMatched = true;
                            break;
                        }
                    }
                    if ($condMatched) {
                        $fmImage = $fmMatchedImage;
                        if ($fmMatchedImageAlt !== '') {
                            $fmImageAlt = $fmMatchedImageAlt;
                        }
                    }
                }

                // Resolve scene illustration URL for `<meta property="og:image">`
                $resolvedSceneOgImage = ($fmOgImage !== '') ? $fmOgImage : $fmImage;
                if ($resolvedSceneOgImage !== '') {
                    $resolvedSceneOgImage = preg_replace('/#.*$/', '', $resolvedSceneOgImage);
                    if (!str_starts_with((string)$resolvedSceneOgImage, 'http')) {
                        $cleanImgPath = ltrim((string)$resolvedSceneOgImage, '/');
                        if (!str_starts_with($cleanImgPath, 'raggiesoft-books/') && !str_starts_with($cleanImgPath, 'engine-room-records/') && !str_starts_with($cleanImgPath, 'raggiesoft-lore/') && !str_starts_with($cleanImgPath, 'stardust-engine/images/')) {
                            $cleanImgPath = 'raggiesoft-books/images/scenes/' . preg_replace('#^scenes/#', '', $cleanImgPath);
                        }
                        $ogImage = $cdnBaseUrl . '/' . $cleanImgPath;
                    } else {
                        $ogImage = (string)$resolvedSceneOgImage;
                    }
                }
                if ($fmImageAlt !== '') {
                    $ogImageAlt = $fmImageAlt;
                }
                if ($fmOgTitle !== '') {
                    $ogTitle = $truncateSeoText($fmOgTitle, 60);
                }
                if ($fmOgDesc !== '') {
                    $ogDescription = $truncateSeoText($fmOgDesc, 155);
                } elseif ($ogDescription === '' || $ogDescription === $truncateSeoText($seriesShortDesc ?? '', 155)) {
                    // Fallback: extract opening plain-text prose from the live manuscript if `toc.json` excerpt was empty,
                    // resolving `<!-- @if-path: ... -->` / `<!-- @if-not-path: ... -->` blocks to their default branch first!
                    $liveBody = substr($prefetchedMdContent, strlen($matches[0]));
                    $liveBody = preg_replace_callback(
                        '/^[ \t]*<!--[ \t]*@(if-path|if-not-path):\s*([^>]+?)[ \t]*-->[ \t]*\R([\s\S]*?)(?:^[ \t]*<!--[ \t]*@else[ \t]*-->[ \t]*\R([\s\S]*?))?^[ \t]*<!--[ \t]*@endif[ \t]*-->[ \t]*\R?/m',
                        static fn($m) => $m[1] === 'if-not-path' ? (string)$m[3] : (isset($m[4]) ? (string)$m[4] : ''),
                        (string)$liveBody
                    );
                    $liveBody = preg_replace_callback(
                        '/^[ \t]*:::if-path\[([^\]]+)\][ \t]*\R([\s\S]*?)(?:^[ \t]*:::else[ \t]*\R([\s\S]*?))?^[ \t]*:::endif[ \t]*\R?/m',
                        static fn($m) => isset($m[3]) ? $m[3] : '',
                        (string)$liveBody
                    );
                    $liveBody = preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', (string)$liveBody);
                    $liveBody = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', (string)$liveBody);
                    $liveBody = preg_replace('/^#+\s+.*$/m', '', (string)$liveBody);
                    $liveBody = preg_replace('/^---+\s*$/m', '', (string)$liveBody);
                    $liveBody = preg_replace('/[*_`~>]/', '', strip_tags((string)$liveBody));
                    $liveExcerpt = $truncateSeoText((string)$liveBody, 155);
                    if ($liveExcerpt !== '') {
                        $ogDescription = $liveExcerpt;
                    }
                }
            }
        } else {
            // Physical manuscript missing from both disk and CDN -> mark 404 before `<head>` renders
            $isNotFound = true;
            http_response_code(404);
            $robotsMeta = 'noindex, follow';
            $siteName = 'Manuscript Part Not Found | Ocean View Archives';
        }
    }
}

$metaDescription = $ogDescription;

// =============================================================================
// STEP 9B: RESOLVE EXACT OPENGRAPH IMAGE DIMENSIONS & MIME TYPE FOR FACEBOOK
// =============================================================================
// Why declare `og:image:width`, `og:image:height`, `og:image:type`, and
// `og:image:secure_url` explicitly inside `<head>`?
//   According to Meta / Facebook's Sharing Crawler documentation (`facebookexternalhit`),
//   the very first time a brand-new URL is pasted into a Facebook Group or post,
//   Facebook refuses to block the composer box waiting for an asynchronous image
//   download unless the exact pixel `width` and `height` are already declared in
//   `<meta property="og:image:width">` and `<meta property="og:image:height">`!
//
//   PHP's built-in `getimagesize()` inspects only the tiny binary header at the
//   very start of a local `.jpg`, `.png`, or `.webp` file on disk (taking < 0.1 ms
//   without decoding pixels into RAM) to give us exact dimensions like `1200x675`
//   for `waystation.jpg` or `1200x630` for `stardust-engine.jpg`.
$ogImageWidth  = 1200;
$ogImageHeight = 630;
$cleanOgPathForMime = strtolower((string)parse_url($ogImage, PHP_URL_PATH));
if (str_ends_with($cleanOgPathForMime, '.png')) {
    $ogImageType = 'image/png';
} elseif (str_ends_with($cleanOgPathForMime, '.webp')) {
    $ogImageType = 'image/webp';
} elseif (str_ends_with($cleanOgPathForMime, '.gif')) {
    $ogImageType = 'image/gif';
} elseif (str_ends_with($cleanOgPathForMime, '.svg')) {
    $ogImageType = 'image/svg+xml';
} else {
    $ogImageType = 'image/jpeg';
}

if (!empty($ogImage)) {
    // Strip any cache-busting query string (`?v=...`) before mapping the URL to a local file on disk.
    $ogUrlNoQuery = (string)preg_replace('/[?#].*$/', '', $ogImage);
    $candidateLocalOgFile = '';
    if (str_starts_with($ogUrlNoQuery, $cdnBaseUrl . '/')) {
        $relOgAsset = ltrim(substr($ogUrlNoQuery, strlen($cdnBaseUrl)), '/');
        $candidateLocalOgFile = $localServerRoot . '/raggiesoft-assets/' . $relOgAsset;
    } elseif (str_starts_with($ogUrlNoQuery, 'https://books.raggiesoft.com/')) {
        $relLocalBookAsset = ltrim(substr($ogUrlNoQuery, strlen('https://books.raggiesoft.com')), '/');
        $candidateLocalOgFile = $basePath . '/' . $relLocalBookAsset;
    }

    if ($candidateLocalOgFile !== '' && is_file($candidateLocalOgFile)) {
        $imgSizeInfo = @getimagesize($candidateLocalOgFile);
        if (is_array($imgSizeInfo) && !empty($imgSizeInfo[0]) && !empty($imgSizeInfo[1])) {
            $ogImageWidth  = (int)$imgSizeInfo[0];
            $ogImageHeight = (int)$imgSizeInfo[1];
            if (!empty($imgSizeInfo['mime']) && is_string($imgSizeInfo['mime'])) {
                $ogImageType = $imgSizeInfo['mime'];
            }
        }
    }
}

// =============================================================================
// STEP 10: DISPATCH TO RAGGIESOFT BOOK READER v0.2 (`v2/dispatch.php`)
// =============================================================================
// Teaching note: Steps 1–9 above handled 100% of our HTTP `301` redirects, HTTP
// `404` status codes, `paige.php` route manifest lookups, Story Crossroads graph
// walks, and OpenGraph / Twitter social card image dimensions. Now `v2/dispatch.php`
// renders our human-first `v0.2` Paper-Calm Library, Book Overview, or Dedicated
// Book Window powered by the shared `@raggiesoft/book-canvas` `v0.2` engine!
if (!empty($_SERVER['RS_LOCAL_CDN_BASE_URL']) && is_string($_SERVER['RS_LOCAL_CDN_BASE_URL'])) {
    $cdnBaseUrl = $_SERVER['RS_LOCAL_CDN_BASE_URL'];
}
require_once $basePath . '/v2/dispatch.php';
?>