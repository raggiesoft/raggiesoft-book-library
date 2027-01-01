<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/views/library-v2.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     Modeled directly after Apple's Human Interface Guidelines (Book Library
 *     Library Window), this view presents a calm, clutter-free bookshelf with a
 *     flush-left (`left: 0`) collection sidebar and an airy `2:3` cover grid.
 *
 *   Which URLs does this single modular view serve cleanly?
 *     - `/` and `/library`          (All Mortal-Earth Ocean View Archives Books)
 *     - `/story-crossroads`         (RaggieSoft Story Crossroads Interactive Imprint)
 *     - `/parallel-perspectives`    (Novels with Attached Character Mini-Novels)
 *     - `/great-beyond`             (The Great Beyond & Grand Concourse Zero Shelf)
 *     - `/arcs`                     (Curated Multi-Chapter Story Arcs & Playlists)
 *     - `/illustrations` & `/stats` (Artwork Overview & Word-Count Totals)
 *     - `/bookmarks` & `/settings`  (Saved Spots, Backup JSON v2 & `Aa` Comfort)
 *     - `/about`, `/accessibility`, `/knox`, `/aethel-saga`, `/welcome` & `404`
 * =============================================================================
 */

$rawCatalog = rsBooksV2LoadAssetJson('raggiesoft-books/books/catalog.json', $localServerRoot, $cdnBaseUrl);
$allBooks = [];
$greatBeyondBooks = [];

foreach ($rawCatalog as $b) {
    if (!is_array($b) || !empty($b['hide']) || empty($b['slug'])) {
        continue;
    }
    $lib = strtolower((string)($b['library'] ?? 'ocean-view-archives'));
    if ($lib === 'great-beyond') {
        $greatBeyondBooks[] = $b;
    } else {
        $allBooks[] = $b;
    }
}

/* Determine which shelf collection is active based on `$requestUri` flags from `isabel.php` */
$activeNav = 'all';
$shelfHeading = 'Ocean View Archives Library';
$shelfSubtitle = 'Choose any novel to open it in a calm, distraction-free reading window—free to read online or save offline.';
$booksToRender = $allBooks;

if (!empty($isHome)) {
    $activeNav = 'home';
    $shelfHeading = 'Reading Now & Library';
} elseif (!empty($isStoryCrossroadsLibrary)) {
    $activeNav = 'crossroads';
    $shelfHeading = 'RaggieSoft Story Crossroads';
    $shelfSubtitle = 'Interactive branching novels curated by Rowan and Iris Hawthorne—every route coequal, with full Story Maps and saved walkthrough slots.';
    $booksToRender = array_values(array_filter($allBooks, static fn($b) => !empty($b['is_crossroads'])));
} elseif (!empty($isParallelPerspectivesLibrary)) {
    $activeNav = 'perspectives';
    $shelfHeading = 'RaggieSoft Parallel Perspectives';
    $shelfSubtitle = 'Novels featuring attached character-perspective mini-novels during major canonical separations that reunite downstream.';
    $booksToRender = array_values(array_filter($allBooks, static fn($b) => !empty($b['is_perspectives']) || ((int)($b['perspective_count'] ?? 0) > 0)));
} elseif (!empty($isGreatBeyondLibrary)) {
    $activeNav = 'great-beyond';
    $shelfHeading = 'The Great Beyond Library';
    $shelfSubtitle = 'Stories set inside The Great Beyond and Grand Concourse Zero with The Timekeeper—kept thoughtfully separate from mortal-Earth novels.';
    $booksToRender = $greatBeyondBooks;
} elseif (!empty($isStoryArcs)) {
    $activeNav = 'arcs';
    $shelfHeading = 'Story Arcs & Reading Playlists';
    $shelfSubtitle = 'Follow curated chapter-by-chapter playlists uniting storylines across eras with behind-the-scenes Backstage stops.';
} elseif (!empty($isStats)) {
    $activeNav = 'stats';
    $shelfHeading = 'Library Word Counts & Reading Time';
    $shelfSubtitle = 'Live manuscript totals, chapter counts, and estimated reading hours across every book in the library.';
} elseif (!empty($isAllIllustrations)) {
    $activeNav = 'illustrations';
    $shelfHeading = 'Scene Illustrations Gallery';
    $shelfSubtitle = 'Explore illustrated novels across Ocean View Archives—jump into any book\'s chronological scene gallery.';
} elseif (!empty($isBookmarks)) {
    $activeNav = 'bookmarks';
    $shelfHeading = 'Saved Bookmarks & Portable Reading Backup';
    $shelfSubtitle = 'Your reading spots, bookmarks, highlights, and Story Crossroads routes live privately on your device—export or restore anytime.';
} elseif (!empty($isSettings) || !empty($isWelcome)) {
    $activeNav = 'settings';
    $shelfHeading = 'Reading Comfort & Appearance';
    $shelfSubtitle = 'Choose your favorite typeface, text size, paper color, and page layout across all books.';
} elseif (!empty($isAbout) || !empty($isAccessibility) || !empty($isKnox) || !empty($isAethelSaga)) {
    $activeNav = 'about';
    $shelfHeading = !empty($isAccessibility)
        ? 'Reading Comfort & Accessibility Statement'
        : (!empty($isKnox) ? 'Project: KNOX Universe' : (!empty($isAethelSaga) ? 'The Silver Gauntlet of Aethel' : 'About RaggieSoft Book Reader v0.2'));
    $shelfSubtitle = 'Built around calm paper pages, clear typography, keyboard and screen-reader support, and zero required user accounts.';
} elseif (!empty($isNotFound)) {
    $shelfHeading = 'We Couldn\'t Find That Page';
    $shelfSubtitle = 'That chapter link may have moved—choose any novel below to jump right back into your reading.';
}
?>
<div class="bc-library-shell">
    <!-- Flush-Left (`left: 0`) Book Library Collection Sidebar -->
    <aside class="bc-library-sidebar" aria-label="Library Collections">
        <div>
            <div class="bc-sidebar-group-label">Library</div>
            <ul class="bc-sidebar-nav">
                <li><a href="/" class="bc-sidebar-link <?= $activeNav === 'home' ? 'is-active' : '' ?>" <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>><span>Reading Now</span></a></li>
                <li><a href="/library" class="bc-sidebar-link <?= $activeNav === 'all' ? 'is-active' : '' ?>" <?= $activeNav === 'all' ? 'aria-current="page"' : '' ?>><span>All Books</span><span><?= count($allBooks) ?></span></a></li>
                <li><a href="/story-crossroads" class="bc-sidebar-link <?= $activeNav === 'crossroads' ? 'is-active' : '' ?>"><span>Story Crossroads</span></a></li>
                <li><a href="/parallel-perspectives" class="bc-sidebar-link <?= $activeNav === 'perspectives' ? 'is-active' : '' ?>"><span>Parallel Perspectives</span></a></li>
                <li><a href="/arcs" class="bc-sidebar-link <?= $activeNav === 'arcs' ? 'is-active' : '' ?>"><span>Story Arcs</span></a></li>
                <li><a href="/great-beyond" class="bc-sidebar-link <?= $activeNav === 'great-beyond' ? 'is-active' : '' ?>"><span>The Great Beyond</span><span><?= count($greatBeyondBooks) ?></span></a></li>
            </ul>
        </div>

        <div>
            <div class="bc-sidebar-group-label">Your Reading</div>
            <ul class="bc-sidebar-nav">
                <li><a href="/bookmarks" class="bc-sidebar-link <?= $activeNav === 'bookmarks' ? 'is-active' : '' ?>"><span>Bookmarks &amp; Backup</span></a></li>
                <li><a href="/settings" class="bc-sidebar-link <?= $activeNav === 'settings' ? 'is-active' : '' ?>"><span>Text &amp; Color Comfort</span></a></li>
                <li><a href="/illustrations" class="bc-sidebar-link <?= $activeNav === 'illustrations' ? 'is-active' : '' ?>"><span>Scene Illustrations</span></a></li>
                <li><a href="/stats" class="bc-sidebar-link <?= $activeNav === 'stats' ? 'is-active' : '' ?>"><span>Library Totals</span></a></li>
                <li><a href="/about" class="bc-sidebar-link <?= $activeNav === 'about' ? 'is-active' : '' ?>"><span>About &amp; Comfort Guide</span></a></li>
            </ul>
        </div>
    </aside>

    <!-- Main Shelf Surface -->
    <section class="bc-library-main">
        <div class="bc-library-header">
            <div>
                <h1 class="bc-library-title"><?= rsBooksV2Esc($shelfHeading) ?></h1>
                <p class="bc-library-subtitle"><?= rsBooksV2Esc($shelfSubtitle) ?></p>
            </div>
            <?php if (in_array($activeNav, ['home', 'all', 'crossroads', 'perspectives', 'great-beyond'], true)): ?>
            <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
                <label for="bc-library-search" class="visually-hidden">Filter books</label>
                <input type="search" id="bc-library-search" class="bc-input" placeholder="Search titles or stories…" style="min-width:230px;" />
            </div>
            <?php endif; ?>
        </div>

        <?php if ($activeNav === 'arcs'): ?>
            <?php
            $arcsData = rsBooksV2LoadAssetJson('raggiesoft-books/json/story-arcs.json', $localServerRoot, $cdnBaseUrl);
            $arcsList = isset($arcsData['arcs']) && is_array($arcsData['arcs']) ? $arcsData['arcs'] : $arcsData;
            ?>
            <div class="bc-decision-options">
                <?php foreach ($arcsList as $arc): if (!is_array($arc)) continue; ?>
                    <?php
                    $arcBook = (string)($arc['book_slug'] ?? ($arc['series_slug'] ?? ''));
                    $arcSlug = (string)($arc['slug'] ?? '');
                    $firstStopUrl = (string)($arc['first_url'] ?? ($arcBook !== '' ? "/{$arcBook}?arc=" . rawurlencode($arcSlug) : '/library'));
                    ?>
                    <a href="<?= rsBooksV2Esc($firstStopUrl) ?>" class="bc-option-card">
                        <div>
                            <span class="bc-option-badge"><?= rsBooksV2Esc($arc['series_title'] ?? ucwords(str_replace('-', ' ', $arcBook))) ?></span>
                            <h2 class="bc-option-title"><?= rsBooksV2Esc($arc['title'] ?? '') ?></h2>
                            <?php if (!empty($arc['subtitle'])): ?>
                                <div style="font-size:0.78rem;color:var(--rs-primary);margin-bottom:0.4rem;"><?= rsBooksV2Esc($arc['subtitle']) ?></div>
                            <?php endif; ?>
                            <p class="bc-option-summary"><?= rsBooksV2Esc($arc['description'] ?? '') ?></p>
                        </div>
                        <span class="bc-option-cta">Start Story Arc →</span>
                    </a>
                <?php endforeach; ?>
            </div>

        <?php elseif ($activeNav === 'stats'): ?>
            <?php
            $totalWords = 0;
            $totalParts = 0;
            $totalIllus = 0;
            foreach ($allBooks as $b) {
                $ws = $b['word_stats'] ?? [];
                $totalWords += (int)($ws['story_word_count'] ?? 0);
                $totalParts += (int)($ws['part_count'] ?? 0);
                $totalIllus += (int)($b['illustration_count'] ?? 0);
            }
            ?>
            <div class="bc-decision-options" style="margin-bottom:1.5rem;">
                <div class="bc-option-card" style="cursor:default;"><span class="bc-option-badge">Books</span><div class="bc-option-title" style="font-size:1.75rem;"><?= count($allBooks) ?></div><div class="bc-option-summary" style="margin:0;">Serialized novels &amp; interactive volumes</div></div>
                <div class="bc-option-card" style="cursor:default;"><span class="bc-option-badge">Story Words</span><div class="bc-option-title" style="font-size:1.75rem;"><?= number_format($totalWords) ?></div><div class="bc-option-summary" style="margin:0;">Across <?= number_format($totalParts) ?> published chapters &amp; parts</div></div>
                <div class="bc-option-card" style="cursor:default;"><span class="bc-option-badge">Illustrations</span><div class="bc-option-title" style="font-size:1.75rem;"><?= number_format($totalIllus) ?></div><div class="bc-option-summary" style="margin:0;">16:9 story plates &amp; set-piece scenes</div></div>
            </div>
            <div style="overflow-x:auto;background:var(--rs-surface);border:1px solid var(--rs-border);border-radius:12px;">
                <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--rs-border);text-align:left;">
                            <th style="padding:0.75rem 1rem;">Book</th>
                            <th style="padding:0.75rem 1rem;">Words</th>
                            <th style="padding:0.75rem 1rem;">Chapters / Parts</th>
                            <th style="padding:0.75rem 1rem;">Illustrations</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allBooks as $b): $ws = $b['word_stats'] ?? []; ?>
                        <tr style="border-bottom:1px solid var(--rs-border);">
                            <td style="padding:0.7rem 1rem;font-weight:600;"><a href="/<?= rsBooksV2Esc($b['slug']) ?>" style="color:var(--rs-primary);text-decoration:none;"><?= rsBooksV2Esc($b['title'] ?? $b['slug']) ?></a></td>
                            <td style="padding:0.7rem 1rem;"><?= number_format((int)($ws['story_word_count'] ?? 0)) ?></td>
                            <td style="padding:0.7rem 1rem;"><?= number_format((int)($ws['part_count'] ?? 0)) ?></td>
                            <td style="padding:0.7rem 1rem;"><?= number_format((int)($b['illustration_count'] ?? 0)) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($activeNav === 'bookmarks'): ?>
            <div class="bc-decision-card" style="margin:0 0 1.5rem 0;">
                <h2 class="bc-decision-title" style="margin-bottom:0.5rem;">Portable Reading Backup</h2>
                <p class="bc-decision-prompt">Save all of your reading spots, bookmarks, highlights, personal notes, Story Crossroads decisions, and Parallel Perspectives progress to a single file you can carry between devices, browsers, Mac, iPhone, iPad, and Windows.</p>
                <div style="display:flex;gap:0.65rem;flex-wrap:wrap;">
                    <button type="button" id="bc-backup-export-btn" class="bc-btn bc-btn-primary">Download Reading Backup (.json)</button>
                    <label class="bc-btn" style="cursor:pointer;">
                        <span>Restore From Backup File…</span>
                        <input type="file" id="bc-backup-import-input" accept="application/json,.json" hidden />
                    </label>
                    <span id="bc-backup-msg" aria-live="polite" style="align-self:center;font-size:0.86rem;color:var(--rs-primary);font-weight:600;"></span>
                </div>
            </div>
            <div class="bc-decision-card" style="margin:0;">
                <h2 class="bc-decision-title" style="margin-bottom:0.75rem;">Saved Bookmarks</h2>
                <div id="bc-bookmarks-list-view"><p style="color:var(--rs-text-muted);">Loading your saved bookmarks…</p></div>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var store = window.RaggieSoftBookStorage && window.RaggieSoftBookStorage.shared;
                    if (!store) return;
                    var listEl = document.getElementById('bc-bookmarks-list-view');
                    var renderBm = function () {
                        var bms = store.getBookmarks();
                        if (!bms.length) {
                            listEl.innerHTML = '<p style="color:var(--rs-text-muted);">You have not saved any bookmarks yet. Tap Bookmark inside any chapter to save a spot.</p>';
                            return;
                        }
                        listEl.innerHTML = bms.map(function (b) {
                            var esc = window.RaggieSoftBookMarkdown.escapeHtml;
                            return '<div style="display:flex;justify-content:space-between;align-items:center;padding:0.65rem 0;border-bottom:1px solid var(--rs-border);gap:0.75rem;">' +
                                '<a href="' + esc(b.url || '/') + '" style="color:var(--rs-heading);font-weight:600;text-decoration:none;">' + esc(b.title || b.url) + '</a>' +
                                '<button type="button" class="bc-btn" data-rm-bm="' + esc(b.id) + '">Remove</button></div>';
                        }).join('');
                        listEl.querySelectorAll('[data-rm-bm]').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                store.removeBookmark(btn.getAttribute('data-rm-bm'));
                                renderBm();
                            });
                        });
                    };
                    renderBm();
                    document.getElementById('bc-backup-export-btn').addEventListener('click', function () {
                        var blob = new Blob([JSON.stringify(store.exportBackupPayload(), null, 2)], { type: 'application/json' });
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = 'raggiesoft-reading-backup.json';
                        a.click();
                    });
                    document.getElementById('bc-backup-import-input').addEventListener('change', function (ev) {
                        var f = ev.target.files && ev.target.files[0];
                        if (!f) return;
                        f.text().then(function (txt) {
                            store.importBackupPayload(JSON.parse(txt));
                            document.getElementById('bc-backup-msg').textContent = 'Reading backup restored!';
                            renderBm();
                        }).catch(function () {
                            document.getElementById('bc-backup-msg').textContent = 'Could not read that backup file.';
                        });
                    });
                });
            </script>

        <?php elseif ($activeNav === 'settings'): ?>
            <div class="bc-decision-card" style="margin:0;max-width:740px;">
                <h2 class="bc-decision-title" style="margin-bottom:0.85rem;">Default Reading Comfort</h2>
                <div class="bc-aa-section">
                    <span class="bc-aa-label">Paper Color</span>
                    <div class="bc-theme-swatch-row">
                        <button type="button" class="bc-theme-chip" onclick="RaggieSoftBookStorage.shared.savePreferences({theme:'light'})">Daylight</button>
                        <button type="button" class="bc-theme-chip" onclick="RaggieSoftBookStorage.shared.savePreferences({theme:'sepia'})">Warm Sepia</button>
                        <button type="button" class="bc-theme-chip" onclick="RaggieSoftBookStorage.shared.savePreferences({theme:'dark-sepia'})">Warm Night</button>
                        <button type="button" class="bc-theme-chip" onclick="RaggieSoftBookStorage.shared.savePreferences({theme:'dark'})">Midnight</button>
                        <button type="button" class="bc-theme-chip" onclick="RaggieSoftBookStorage.shared.savePreferences({theme:'auto'})"><span>Match Device</span></button>
                        <button type="button" class="bc-theme-chip" onclick="RaggieSoftBookStorage.shared.savePreferences({theme:'sepia-system'})"><span>Sepia Auto</span></button>
                    </div>
                </div>
                <div class="bc-aa-section">
                    <span class="bc-aa-label">Typeface</span>
                    <div class="bc-font-grid">
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({fontFamily:'georgia'})">Georgia Serif</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({fontFamily:'lora'})">Lora Book</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({fontFamily:'system'})">Clean Sans</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({fontFamily:'inter'})">Inter</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({fontFamily:'atkinson'})">Atkinson Hyperlegible</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({fontFamily:'opendyslexic'})">OpenDyslexic</button>
                    </div>
                </div>
                <div class="bc-aa-section">
                    <span class="bc-aa-label">Page Flow</span>
                    <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({readingFlow:'paged',pageSpread:'auto'})">Two-Page Book Spread</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({readingFlow:'paged',pageSpread:'single'})">Single Centered Page</button>
                        <button type="button" class="bc-btn" onclick="RaggieSoftBookStorage.shared.savePreferences({readingFlow:'scroll'})">Continuous Scroll</button>
                    </div>
                </div>
            </div>

        <?php elseif ($activeNav === 'about'): ?>
            <div class="bc-decision-card" style="margin:0;max-width:820px;">
                <h2 class="bc-decision-title" style="margin-bottom:0.65rem;">Designed for Calm, Comfortable Reading</h2>
                <p class="bc-decision-prompt">
                    RaggieSoft Book Reader v0.2 pairs the quiet simplicity of a dedicated e-reader with thoughtful accessibility and interactive storytelling across the Web, Mac, iPhone, iPad, and Windows:
                </p>
                <ul style="line-height:1.75;padding-left:1.25rem;margin:0 0 1rem 0;">
                    <li><strong>Distraction-Free Book Pages:</strong> Turn pages naturally with keyboard arrows, mouse scroll wheel, two-finger trackpad swipes, or outer-margin taps while toolbars gently step aside.</li>
                    <li><strong>Readable Typefaces &amp; Paper Palettes:</strong> Six high-contrast palettes (including Warm Sepia and Warm Night) and six typefaces including Atkinson Hyperlegible and OpenDyslexic.</li>
                    <li><strong>Interactive Imprints:</strong> Full Story Maps and walkthrough slots for <em>RaggieSoft Story Crossroads</em>, plus seamless character perspectives for <em>RaggieSoft Parallel Perspectives</em>.</li>
                    <li><strong>Side-by-Side Study Drawer &amp; Audio:</strong> Explore Backstage dossiers and Pocket Transit timetables right alongside your book, or listen with a cozy Sleep Timer.</li>
                </ul>
                <a href="/library" class="bc-btn bc-btn-primary">Browse the Bookshelf →</a>
            </div>

        <?php else: ?>
            <!-- Airy Book Library `2:3` Cover Grid -->
            <?php if ($activeNav === 'home'): ?>
            <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:1.25rem;">
                <button type="button" class="bc-btn is-active" data-bc-shelf-filter="all">All Books</button>
                <button type="button" class="bc-btn" data-bc-shelf-filter="reading">Reading Now &amp; Up Next</button>
                <button type="button" class="bc-btn" data-bc-shelf-filter="crossroads">Story Crossroads</button>
                <button type="button" class="bc-btn" data-bc-shelf-filter="perspectives">Parallel Perspectives</button>
            </div>
            <?php endif; ?>

            <div class="bc-book-grid">
                <?php foreach ($booksToRender as $book): ?>
                    <?php
                    $slug = (string)($book['slug'] ?? '');
                    $title = (string)($book['title'] ?? $slug);
                    $shortDesc = (string)($book['short_description'] ?? ($book['description'] ?? ''));
                    $coverUrl = rsBooksV2AssetUrl(
                        (string)($book['image'] ?? "raggiesoft-books/images/covers/2x3/{$slug}.jpg"),
                        $cdnBaseUrl,
                        $basePath
                    );
                    $firstRoute = !empty($book['first_route']) ? (string)$book['first_route'] : "/{$slug}";
                    $overviewHref = ($activeNav === 'illustrations') ? "/{$slug}/illustrations" : "/{$slug}";
                    $tags = ['all'];
                    if (!empty($book['is_crossroads'])) $tags[] = 'crossroads';
                    if (!empty($book['is_perspectives']) || ((int)($book['perspective_count'] ?? 0) > 0)) $tags[] = 'perspectives';
                    $ws = $book['word_stats'] ?? [];
                    $hours = (int)($ws['reading_hours'] ?? 0);
                    $mins = (int)($ws['reading_minutes'] ?? 0);
                    $timeLabel = $hours > 0 ? "{$hours} hr read" : ($mins > 0 ? "{$mins} min read" : '');
                    ?>
                    <article
                        class="bc-book-card"
                        data-bc-book-card="<?= rsBooksV2Esc($slug) ?>"
                        data-bc-tags="<?= rsBooksV2Esc(implode(',', $tags)) ?>"
                        data-bc-search="<?= rsBooksV2Esc($title . ' ' . $shortDesc) ?>"
                    >
                        <a href="<?= rsBooksV2Esc($overviewHref) ?>" class="bc-book-cover-wrap">
                            <img src="<?= rsBooksV2Esc($coverUrl) ?>" alt="<?= rsBooksV2Esc("Cover of {$title}") ?>" loading="lazy" />
                            <span class="bc-cover-badge" data-bc-progress-badge hidden></span>
                        </a>
                        <div class="bc-book-card-body">
                            <h2 class="bc-book-card-title">
                                <a href="<?= rsBooksV2Esc($overviewHref) ?>"><?= rsBooksV2Esc($title) ?></a>
                            </h2>
                            <?php if ($timeLabel !== ''): ?>
                                <div style="font-size:0.75rem;color:var(--rs-primary);font-weight:600;margin-bottom:0.35rem;">
                                    <?= rsBooksV2Esc($timeLabel) ?>
                                    <?php if (!empty($book['is_crossroads'])): ?> • Story Crossroads<?php endif; ?>
                                    <?php if (!empty($book['is_perspectives'])): ?> • Parallel Perspectives<?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <p class="bc-book-card-desc"><?= rsBooksV2Esc($shortDesc) ?></p>
                            <div class="bc-book-card-actions">
                                <a href="<?= rsBooksV2Esc($firstRoute) ?>" class="bc-btn bc-btn-primary" data-bc-read-cta style="flex:1;">Read</a>
                                <a href="<?= rsBooksV2Esc($overviewHref) ?>" class="bc-btn" title="Book Overview &amp; Chapters">Details</a>
                                <a href="<?= rsBooksV2Esc($firstRoute) ?>" target="_blank" rel="noopener" class="bc-btn bc-btn-ghost" title="Open book in a new window" aria-label="Open <?= rsBooksV2Esc($title) ?> in a new window">↗</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
