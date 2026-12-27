<?php

use Site\Docs;

$root = $docs->navigation();
$guides = array_values(array_filter($root['children'], fn (array $child): bool => $child['type'] === 'folder'));
$guideFolder = Docs::guideOf($key) ?? ($guides[0]['folder'] ?? null);
$guide = array_values(array_filter($guides, fn (array $child): bool => $child['folder'] === $guideFolder))[0] ?? null;

$link = fn (array $item, string $class = 'tree-link'): string => sprintf(
    '<a class="%s" href="%s"%s>%s</a>',
    $class,
    e($docs->url($item['key'])),
    $item['key'] === $key ? ' aria-current="page"' : '',
    e($item['title']),
);

$tree = function (array $folder) use (&$tree, $link): string {
    $html = '<ul class="tree">';

    foreach ($folder['children'] as $child) {
        if ($child['type'] === 'doc') {
            $html .= '<li>'.$link($child).'</li>';
        } else {
            $html .= '<li class="tree-section">'.($child['key'] ? $link($child, 'tree-heading') : '<span class="tree-heading">'.e($child['title']).'</span>').$tree($child).'</li>';
        }
    }

    return $html.'</ul>';
};
?>
<div class="container docs">
    <aside class="docs-side">
        <form class="docs-search" role="search" data-index="<?= e($searchIndex) ?>" hidden>
            <label class="visually-hidden" for="docs-search">Search the documentation</label>
            <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><circle cx="7" cy="7" r="4.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10.5 10.5L14 14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            <input id="docs-search" type="search" placeholder="Search the docs" autocomplete="off" spellcheck="false" aria-controls="docs-search-results">
            <kbd aria-hidden="true">/</kbd>
            <p class="visually-hidden" role="status"></p>
            <div id="docs-search-results" class="search-results" hidden></div>
        </form>

        <details class="docs-menu" open>
            <summary>
                <span class="docs-menu-label">Contents</span>
                <span class="docs-menu-current"><?= e($doc['title']) ?></span>
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>

            <nav class="docs-nav" aria-label="Documentation">
                <details class="versions">
                    <summary>
                        Version <?= e($version['label']) ?>
                        <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </summary>
                    <ul>
<?php foreach ($switcher as $other): ?>
                        <li>
                            <a href="<?= e($other['url']) ?>"<?= $other['slug'] === $version['slug'] ? ' aria-current="true"' : '' ?>>
                                <span><?= e($other['label']) ?></span>
                                <?php if ($other['kind'] !== 'old'): ?><span class="version-kind"><?= $other['kind'] === 'latest' ? 'Latest' : 'Development' ?></span><?php endif ?>
                            </a>
                        </li>
<?php endforeach ?>
                    </ul>
                </details>

                <div class="guides">
<?php foreach ($guides as $item): ?>
                    <a href="<?= e($docs->url($item['key'] ?? Docs::HOME)) ?>"<?= $item['folder'] === $guideFolder ? ' aria-current="true"' : '' ?>><?= e($item['title']) ?></a>
<?php endforeach ?>
                </div>

<?php if ($guide !== null): ?>
                <?= $tree(['children' => [...($guide['readme'] ? [['type' => 'doc', ...$guide['readme'], 'title' => 'Overview']] : []), ...$guide['children']]]) ?>
<?php endif ?>
            </nav>
        </details>
    </aside>

    <article class="docs-main">
<?php if ($version['kind'] !== 'latest'): ?>
        <p class="version-note">
            <?= $version['kind'] === 'dev'
                ? 'This is the documentation of the development version '.e($version['label']).', which may describe features that are not released yet.'
                : 'This is the documentation of OpenGallery '.e($version['label']).'.' ?>
            <a href="<?= e($latestUrl) ?>">Read it for <?= e($latest['label']) ?>, the latest release</a>
        </p>
<?php endif ?>

        <div class="prose">
<?= $html ?>
        </div>

<?php if ($neighbours['previous'] || $neighbours['next']): ?>
        <nav class="pager" aria-label="Previous and next page">
<?php foreach (['previous' => 'Previous', 'next' => 'Next'] as $direction => $label): ?>
<?php if ($neighbours[$direction]): ?>
            <a class="pager-<?= $direction ?>" href="<?= e($docs->url($neighbours[$direction]['key'])) ?>" rel="<?= $direction === 'previous' ? 'prev' : 'next' ?>">
                <span class="pager-label"><?= $label ?></span>
                <span class="pager-title"><?= e($neighbours[$direction]['title']) ?></span>
            </a>
<?php endif ?>
<?php endforeach ?>
        </nav>
<?php endif ?>
    </article>

<?php if (count($outline) > 1): ?>
    <nav class="outline" aria-labelledby="outline-title">
        <p id="outline-title" class="outline-title">On this page</p>
        <ul>
<?php foreach ($outline as $section): ?>
            <li><a href="#<?= e(rawurlencode($section['id'])) ?>"><?= e($section['title']) ?></a></li>
<?php endforeach ?>
        </ul>
    </nav>
<?php endif ?>
</div>
