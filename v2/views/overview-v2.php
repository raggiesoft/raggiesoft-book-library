<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/views/overview-v2.php
 * APP:  RaggieSoft Book Reader v0.2 (`https://books.raggiesoft.com`)
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     This view renders the calm human-centered **Book Overview**,
 *     **Table of Contents**, **Bird's-Eye Story Map** (for RaggieSoft Story
 *     Crossroads novels), and **Table of Illustrations** before you open a
 *     novel into its distraction-free Book Window.
 * =============================================================================
 */

$seriesTitle = !empty($toc_manifest['series_title'])
    ? (string)$toc_manifest['series_title']
    : ucwords(str_replace('-', ' ', (string)$seriesSlug));
$seriesDesc = !empty($toc_manifest['series_description_long'])
    ? (string)$toc_manifest['series_description_long']
    : (string)($toc_manifest['series_description'] ?? ($toc_manifest['series_short_description'] ?? ''));
$coverUrl = rsBooksV2AssetUrl(
    (string)($toc_manifest['series_image'] ?? "raggiesoft-books/images/covers/2x3/{$seriesSlug}.jpg"),
    $cdnBaseUrl,
    $basePath
);

$flatParts = rsBooksV2FlattenParts($effectiveTocEras ?? []);
$firstChapterUrl = !empty($flatParts[0]['url']) ? (string)$flatParts[0]['url'] : "/{$seriesSlug}/toc";

$wordStats = $toc_manifest['word_stats'] ?? [];
$wordCount = (int)($wordStats['story_word_count'] ?? 0);
$partCount = (int)($wordStats['part_count'] ?? count($flatParts));
$illusCount = (int)($toc_manifest['illustration_count'] ?? 0);

$actualToken = (string)($pageConfig['filePath'] ?? '__SERIES_LANDING__');
$hasCrossroads = !empty($seriesCrossroadsList);
$perspectivesList = is_array($toc_manifest['perspectives'] ?? null) ? $toc_manifest['perspectives'] : [];
$hasPerspectives = !empty($perspectivesList);

$epubUrl = rtrim($cdnBaseUrl, '/') . "/raggiesoft-books/books/{$seriesSlug}/{$seriesSlug}.epub";
$pdfUrl  = rtrim($cdnBaseUrl, '/') . "/raggiesoft-books/books/{$seriesSlug}/{$seriesSlug}.pdf";

$showUpdatedNoticeV2 = (isset($_GET['updated']) && (string)$_GET['updated'] === '1');
$updatedFromV2 = trim((string)($_GET['from'] ?? ''));
$updatedPrevTitleV2 = trim((string)($_GET['prev_title'] ?? ''));
$updatedNoticeV2 = $showUpdatedNoticeV2
    ? rsBooksV2ResolveBookUpdatedNotice($toc_manifest ?? [], $effectiveTocEras ?? [], $updatedFromV2, $updatedPrevTitleV2)
    : null;
?>
<div style="max-width:1160px;margin:0 auto;padding:clamp(1.25rem,3vw,2.5rem);">
    <div style="margin-bottom:1.1rem;">
        <a href="/library" class="bc-btn bc-btn-ghost">← Back to Bookshelf</a>
    </div>

    <?php if ($updatedNoticeV2 !== null): ?>
        <!-- Dismissible Book-Updated Notice Banner (Option 3 when chapter title is known; Option 1 fallback; + Relocated Chapter Link) -->
        <section
            id="rs-book-updated-banner"
            data-book-updated-banner="1"
            data-book-slug="<?= rsBooksV2Esc($seriesSlug) ?>"
            data-from-path="<?= rsBooksV2Esc($updatedFromV2) ?>"
            data-has-server-title="<?= $updatedNoticeV2['hasTitle'] ? '1' : '0' ?>"
            role="region"
            aria-label="Book update notice"
            style="margin-bottom:1.35rem;padding:1.1rem 1.25rem;border-radius:14px;background:var(--rs-surface);border:1px solid var(--rs-primary);display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;"
        >
            <div style="flex:1;min-width:0;">
                <h2 data-updated-heading style="margin:0 0 0.3rem 0;font-size:1.06rem;font-weight:700;color:var(--rs-heading);">
                    <?= rsBooksV2Esc($updatedNoticeV2['heading']) ?>
                </h2>
                <p data-updated-body style="margin:0;font-size:0.93rem;line-height:1.58;color:var(--rs-text-muted);">
                    <?= rsBooksV2Esc($updatedNoticeV2['body']) ?>
                </p>
                <?php $relocV2 = $updatedNoticeV2['relocated']; ?>
                <div data-updated-relocated-wrap style="margin-top:0.75rem;display:<?= $relocV2 !== null ? 'flex' : 'none' ?>;flex-wrap:wrap;align-items:center;gap:0.65rem;">
                    <a data-updated-relocated-link href="<?= rsBooksV2Esc($relocV2['url'] ?? '#') ?>" class="bc-btn bc-btn-primary">
                        <span data-updated-relocated-label><?= $relocV2 !== null ? rsBooksV2Esc('Go to “' . $relocV2['title'] . '” →') : 'Go to Relocated Chapter →' ?></span>
                    </a>
                    <span data-updated-relocated-loc style="font-size:0.82rem;color:var(--rs-text-muted);">
                        <?= !empty($relocV2['location']) ? rsBooksV2Esc('Moved to ' . $relocV2['location']) : '' ?>
                    </span>
                </div>
            </div>
            <button
                type="button"
                data-dismiss-book-updated
                class="bc-btn bc-btn-ghost"
                aria-label="Dismiss book update notice"
                title="Dismiss notice"
                style="min-width:44px;min-height:44px;padding:0;"
            >✕</button>
        </section>
    <?php endif; ?>

    <!-- Calm Book Hero Banner -->
    <section style="display:grid;grid-template-columns:minmax(160px,220px) 1fr;gap:clamp(1.25rem,3vw,2.25rem);align-items:start;background:var(--rs-surface);border:1px solid var(--rs-border);border-radius:18px;padding:clamp(1.15rem,2.5vw,1.9rem);margin-bottom:1.75rem;">
        <div class="bc-book-cover-wrap" style="border-radius:12px;box-shadow:0 12px 28px rgba(0,0,0,0.16);">
            <img src="<?= rsBooksV2Esc($coverUrl) ?>" alt="<?= rsBooksV2Esc("Cover of {$seriesTitle}") ?>" />
        </div>
        <div>
            <div class="bc-chapter-kicker">
                <?= $hasCrossroads ? 'RaggieSoft Story Crossroads' : ($hasPerspectives ? 'Ocean View Archives • Parallel Perspectives' : 'Ocean View Archives') ?>
            </div>
            <h1 style="margin:0 0 0.55rem 0;font-family:var(--rs-font-family);font-size:clamp(1.55rem,2.6vw,2.25rem);color:var(--rs-heading);">
                <?= rsBooksV2Esc($seriesTitle) ?>
            </h1>
            <div style="font-size:0.86rem;color:var(--rs-text-muted);margin-bottom:0.9rem;">
                <?php if ($wordCount > 0): ?><?= number_format($wordCount) ?> words • <?php endif; ?>
                <?= number_format($partCount) ?> chapters/parts
                <?php if ($illusCount > 0): ?> • <?= number_format($illusCount) ?> scene illustrations<?php endif; ?>
            </div>
            <p style="font-size:0.98rem;line-height:1.68;color:var(--rs-text);margin:0 0 1.25rem 0;">
                <?= nl2br(rsBooksV2Esc($seriesDesc)) ?>
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:0.55rem;">
                <a href="<?= rsBooksV2Esc($firstChapterUrl) ?>" id="bc-overview-read-btn" class="bc-btn bc-btn-primary">Start Reading →</a>
                <a href="<?= rsBooksV2Esc($firstChapterUrl) ?>" target="_blank" rel="noopener" class="bc-btn">Open in New Window ↗</a>
                <button
                    type="button"
                    class="bc-btn"
                    data-bc-save-offline="<?= rsBooksV2Esc($seriesSlug) ?>"
                    data-bc-revision="<?= rsBooksV2Esc((string)($toc_manifest['content_revision'] ?? '')) ?>"
                    data-bc-part-urls="<?= rsBooksV2Esc(json_encode(array_values(array_filter(array_map(static fn($p) => $p['url'] ?? '', $flatParts))))) ?>"
                >
                    Save Offline
                </button>
                <a href="/<?= rsBooksV2Esc($seriesSlug) ?>/toc" class="bc-btn <?= $actualToken === '__TOC__' ? 'bc-btn-primary' : '' ?>">Chapters</a>
                <?php if ($hasCrossroads): ?>
                    <a href="/<?= rsBooksV2Esc($seriesSlug) ?>/story-map" class="bc-btn <?= $actualToken === '__STORY_MAP__' ? 'bc-btn-primary' : '' ?>">Story Map</a>
                <?php endif; ?>
                <?php if ($illusCount > 0): ?>
                    <a href="/<?= rsBooksV2Esc($seriesSlug) ?>/illustrations" class="bc-btn <?= $actualToken === '__ILLUSTRATIONS__' ? 'bc-btn-primary' : '' ?>">Illustrations (<?= $illusCount ?>)</a>
                <?php endif; ?>
                <?php if (!empty($ebookSizes['epub'])): ?>
                    <a href="<?= rsBooksV2Esc($epubUrl) ?>" class="bc-btn">EPUB (<?= rsBooksV2Esc($ebookSizes['epub']) ?>)</a>
                <?php endif; ?>
                <?php if (!empty($ebookSizes['pdf'])): ?>
                    <a href="<?= rsBooksV2Esc($pdfUrl) ?>" class="bc-btn">PDF (<?= rsBooksV2Esc($ebookSizes['pdf']) ?>)</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script>
        /* Upgrade "Start Reading" to "Continue Reading • X%" if progress exists locally */
        document.addEventListener('DOMContentLoaded', function () {
            var store = window.RaggieSoftBookStorage && window.RaggieSoftBookStorage.shared;
            if (!store) return;
            var p = store.getBookProgress(<?= json_encode((string)$seriesSlug) ?>);
            var btn = document.getElementById('bc-overview-read-btn');
            if (p && p.url && btn && Number(p.percentComplete) > 0 && Number(p.percentComplete) < 99) {
                btn.href = p.url;
                btn.textContent = 'Continue Reading (' + p.percentComplete + '%) →';
            }
        });
    </script>

    <?php if ($actualToken === '__STORY_MAP__' && $hasCrossroads): ?>
        <!-- Interactive Bird's-Eye Story Crossroads Map -->
        <section>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1.1rem;">
                <h2 style="margin:0;font-family:var(--rs-font-family);color:var(--rs-heading);">Story Crossroads Map</h2>
                <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
                    <?php if (!empty($toc_manifest['default_path'])): ?>
                        <a href="/<?= rsBooksV2Esc($seriesSlug) ?>/story-map?path=default" class="bc-btn">Original Storyline</a>
                    <?php endif; ?>
                    <a href="/<?= rsBooksV2Esc($seriesSlug) ?>/story-map?path=reset" class="bc-btn">Clear Route Choices</a>
                </div>
            </div>
            <?php foreach ($seriesCrossroadsList as $cx): ?>
                <?php $chosenId = $activeCrossroadsChoices[(string)($cx['id'] ?? '')] ?? ''; ?>
                <div class="bc-decision-card" style="margin:0 0 1.25rem 0;">
                    <div class="bc-decision-kicker">Signpost #<?= (int)($cx['signpost_num'] ?? 1) ?> • <?= rsBooksV2Esc($cx['kicker'] ?? 'Story Crossroads') ?></div>
                    <h3 class="bc-decision-title" style="margin-bottom:0.45rem;"><?= rsBooksV2Esc($cx['title'] ?? '') ?></h3>
                    <p class="bc-decision-prompt"><?= rsBooksV2Esc($cx['prompt'] ?? '') ?></p>
                    <div class="bc-decision-options">
                        <?php foreach (($cx['options'] ?? []) as $opt): ?>
                            <?php
                            $optId = (string)($opt['id'] ?? '');
                            $isChosen = ($optId !== '' && $optId === $chosenId);
                            $entryUrl = !empty($opt['entry_url']) ? (string)$opt['entry_url'] : "/{$seriesSlug}/story-map";
                            $sep = str_contains($entryUrl, '?') ? '&' : '?';
                            $pickUrl = "{$entryUrl}{$sep}path=" . rawurlencode($optId) . '&jump=1';
                            ?>
                            <a href="<?= rsBooksV2Esc($pickUrl) ?>" class="bc-option-card <?= $isChosen ? 'is-selected' : '' ?>">
                                <div>
                                    <span class="bc-option-badge"><?= $isChosen ? 'Active Route' : 'Story Option' ?></span>
                                    <div class="bc-option-title"><?= rsBooksV2Esc($opt['label'] ?? $optId) ?></div>
                                    <p class="bc-option-summary"><?= rsBooksV2Esc($opt['subtitle'] ?? ($opt['summary'] ?? '')) ?></p>
                                </div>
                                <span class="bc-option-cta"><?= $isChosen ? 'Continue This Route →' : 'Choose & Read →' ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

    <?php elseif ($actualToken === '__ILLUSTRATIONS__'): ?>
        <!-- Chronological Table of Illustrations -->
        <section>
            <h2 style="margin:0 0 1.1rem 0;font-family:var(--rs-font-family);color:var(--rs-heading);">Scene Illustrations</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:1.15rem;">
                <?php foreach ($flatParts as $p): if (empty($p['image'])) continue; ?>
                    <?php $imgUrl = rsBooksV2AssetUrl((string)$p['image'], $cdnBaseUrl, $basePath); ?>
                    <article class="bc-book-card">
                        <a href="<?= rsBooksV2Esc($p['url'] ?? '#') ?>" style="display:block;aspect-ratio:16/9;overflow:hidden;background:var(--rs-bg-alt);">
                            <img src="<?= rsBooksV2Esc($imgUrl) ?>" alt="<?= rsBooksV2Esc($p['image_alt'] ?? ($p['part_title'] ?? '')) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;" />
                        </a>
                        <div class="bc-book-card-body">
                            <h3 class="bc-book-card-title"><a href="<?= rsBooksV2Esc($p['url'] ?? '#') ?>"><?= rsBooksV2Esc($p['part_title'] ?? '') ?></a></h3>
                            <?php if (!empty($p['location'])): ?>
                                <p class="bc-book-card-desc" style="margin:0;"><?= rsBooksV2Esc($p['location']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

    <?php else: ?>
        <?php if ($hasPerspectives): ?>
            <!-- Parallel Perspectives Mini-Novel Overview Card -->
            <?php foreach ($perspectivesList as $pp): ?>
                <div class="bc-decision-card" style="margin:0 0 1.5rem 0;">
                    <div class="bc-decision-kicker"><?= rsBooksV2Esc($pp['kicker'] ?? 'RaggieSoft Parallel Perspectives') ?></div>
                    <h2 class="bc-decision-title" style="margin-bottom:0.45rem;"><?= rsBooksV2Esc($pp['title'] ?? '') ?></h2>
                    <p class="bc-decision-prompt"><?= rsBooksV2Esc($pp['prompt'] ?? '') ?></p>
                    <div class="bc-decision-options">
                        <?php foreach (($pp['tracks'] ?? []) as $tr): ?>
                            <a href="<?= rsBooksV2Esc($tr['entry_url'] ?? '#') ?>" class="bc-option-card">
                                <div>
                                    <span class="bc-option-badge"><?= rsBooksV2Esc($tr['badge'] ?? ($tr['pov'] ?? 'Perspective')) ?></span>
                                    <div class="bc-option-title"><?= rsBooksV2Esc($tr['label'] ?? '') ?></div>
                                    <p class="bc-option-summary"><?= rsBooksV2Esc($tr['subtitle'] ?? '') ?></p>
                                </div>
                                <span class="bc-option-cta">Open Perspective →</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Clean Expandable Chapters List -->
        <section>
            <h2 style="margin:0 0 1rem 0;font-family:var(--rs-font-family);color:var(--rs-heading);">Table of Contents</h2>
            <?php foreach (($effectiveTocEras ?? []) as $era): ?>
                <div style="background:var(--rs-surface);border:1px solid var(--rs-border);border-radius:14px;padding:1.15rem 1.35rem;margin-bottom:1.1rem;">
                    <h3 style="margin:0 0 0.85rem 0;font-family:var(--rs-font-family);color:var(--rs-heading);font-size:1.2rem;">
                        <?= rsBooksV2Esc($era['era_title'] ?? 'Book') ?>
                    </h3>
                    <?php foreach (($era['chapters'] ?? []) as $chap): ?>
                        <div style="margin-bottom:0.85rem;">
                            <div style="font-weight:700;font-size:0.94rem;color:var(--rs-primary);margin-bottom:0.35rem;">
                                <?= rsBooksV2Esc($chap['chap_title'] ?? '') ?>
                            </div>
                            <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:0.25rem;">
                                <?php foreach (($chap['parts'] ?? []) as $part): ?>
                                    <li>
                                        <a href="<?= rsBooksV2Esc($part['url'] ?? '#') ?>" style="display:flex;justify-content:space-between;align-items:baseline;gap:0.75rem;padding:0.42rem 0.6rem;border-radius:8px;text-decoration:none;color:var(--rs-text);">
                                            <span style="font-weight:500;"><?= rsBooksV2Esc($part['part_title'] ?? '') ?></span>
                                            <span style="font-size:0.78rem;color:var(--rs-text-muted);white-space:nowrap;">
                                                <?= (int)($part['reading_minutes'] ?? 1) ?> min
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
