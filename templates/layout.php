<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try { var mode = localStorage.getItem('appearance'); if (mode === 'light' || mode === 'dark') document.documentElement.classList.add(mode); } catch (e) {}</script>
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
<?php if ($noindex): ?>
    <meta name="robots" content="noindex">
<?php else: ?>
    <link rel="canonical" href="<?= e(SITE_URL.$canonical) ?>">
<?php endif ?>
    <meta property="og:type" content="<?= e($type) ?>">
    <meta property="og:site_name" content="OpenGallery">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e(SITE_URL.$canonical) ?>">
    <meta property="og:image" content="<?= e(SITE_URL) ?>/assets/social.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="The home page of a gallery made with OpenGallery, showing four albums.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#1b1b1b" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="/assets/fonts/hanken-grotesk-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/site.css?v=<?= $assetVersion ?>">
    <script src="/assets/site.js?v=<?= $assetVersion ?>" defer></script>
<?php if ($schema): ?>
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
<?php endif ?>
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header">
        <div class="container site-header-row">
            <a class="brand" href="/">
                <svg class="brand-mark" viewBox="14 14 92 92" aria-hidden="true"><path d="M96 20H24v80h56" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="square"/><circle cx="52" cy="56" r="12" fill="currentColor"/><path d="M24 80h56" stroke="currentColor" stroke-width="8"/></svg>
                <span>OpenGallery</span>
            </a>

            <nav class="site-nav" aria-label="Main">
                <a href="/docs/"<?= $section === 'docs' ? ' aria-current="page"' : '' ?>>Docs</a>
                <a class="hide-narrow" href="<?= REPOSITORY ?>/releases">Releases</a>
                <a href="<?= REPOSITORY ?>">GitHub</a>
                <button class="mode-toggle" type="button" aria-label="Switch between light and dark mode" hidden>
                    <svg class="sun" viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="10" cy="10" r="3.5"/><path d="M10 1.75v2M10 16.25v2M1.75 10h2M16.25 10h2M4.17 4.17l1.41 1.41M14.42 14.42l1.41 1.41M4.17 15.83l1.41-1.41M14.42 5.58l1.41-1.41"/></svg>
                    <svg class="moon" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M16.5 12.2A7 7 0 0 1 7.8 3.5a7 7 0 1 0 8.7 8.7z" fill="currentColor"/></svg>
                </button>
            </nav>
        </div>
    </header>

    <main id="main">
<?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container site-footer-row">
            <p>OpenGallery is free software under the GNU Affero General Public License v3.0 or later.</p>

            <nav aria-label="Footer">
                <ul>
                    <li><a href="<?= REPOSITORY ?>">Source code</a></li>
                    <li><a href="<?= REPOSITORY ?>/issues">Report a bug</a></li>
                    <li><a href="<?= REPOSITORY ?>/security/policy">Security</a></li>
                    <li><a href="/imprint/">Imprint</a></li>
                    <li><a href="/privacy/">Privacy</a></li>
                </ul>
            </nav>
        </div>
    </footer>

    <dialog class="zoom" id="zoom" aria-label="Enlarged image">
        <form method="dialog">
            <button class="zoom-close" type="submit" aria-label="Close">
                <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
            </button>
        </form>
        <figure>
            <img alt="">
            <figcaption></figcaption>
        </figure>
    </dialog>
</body>
</html>
