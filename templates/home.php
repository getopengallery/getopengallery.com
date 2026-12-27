<?php
$docs = '/docs/'.$latest['slug'];
$hero = '/docs/'.$latest['slug'].'/assets/site-home.webp';
?>
<section class="container hero">
    <h1 class="display">A photo gallery for your own web space</h1>
    <p class="lead">Share albums with family, friends, a club or the whole world, and decide for each album who may see it. OpenGallery runs on ordinary PHP hosting: no Docker, no Redis, no Node.js and no background worker.</p>
    <div class="actions">
        <a class="btn btn-primary" href="<?= REPOSITORY ?>/releases/latest">Download <?= e($latest['label']) ?></a>
        <a class="btn btn-secondary" href="<?= $docs ?>/">Read the documentation</a>
    </div>
    <p class="fine">Free and open source. Needs PHP 8.4.1 or newer and a MySQL or MariaDB database.</p>
</section>

<div class="container">
    <div class="stack">
        <button class="print hero-print" type="button" data-zoom="<?= $hero ?>" data-caption="The home page of a gallery with its albums.">
            <img src="<?= $hero ?>" width="1600" height="1000" alt="The home page of a gallery with four albums: Best of 2026, Landscapes, City nights and Forest trails." fetchpriority="high">
        </button>
    </div>
</div>

<section class="container section" aria-labelledby="features">
    <h2 id="features" class="section-title">What OpenGallery does</h2>
    <dl class="features">
        <div>
            <dt>Sharing</dt>
            <dd>Every album has one of five levels: public, unlisted (link only), all members, chosen people and groups, or private. Add a password or a date when sharing ends. People without an account get a personal link by e-mail and confirm it with a 6-digit code.</dd>
        </div>
        <div>
            <dt>Viewing</dt>
            <dd>A photo viewer with a slideshow, the date taken and camera details, and downloads of single photos or whole albums, each of which you can turn off. Members mark favorites and find them again on their own page.</dd>
        </div>
        <div>
            <dt>Organizing</dt>
            <dd>Albums and sub-albums, tags, a license per photo, and a media library with filters and bulk editing. A photo can be in several albums without copying the file.</dd>
        </div>
        <div>
            <dt>Uploading</dt>
            <dd>Uploads go in chunks, so large photos work with small PHP upload limits. Thumbnails and camera data are made automatically, for JPEG, PNG, WebP, GIF, HEIC and AVIF. New uploads can be scaled down or compressed.</dd>
        </div>
        <div>
            <dt>People</dt>
            <dd>Built-in roles and your own, with fine-grained permissions. Groups such as “Family” or “Scout leaders” decide who sees what. Invite others to work on an album with you; two-factor sign-in is there for everyone who wants it.</dd>
        </div>
        <div>
            <dt>Running it</dt>
            <dd>Updates install from the admin with a signature check, a database backup and automatic rollback. The activity log stores no IP addresses or browser details, and AI crawlers are asked to stay away. English and German are included.</dd>
        </div>
        <div>
            <dt>Making it yours</dt>
            <dd>Two themes are included: the plain Default and Scrapbook, with white prints and handwritten captions. <a href="<?= $docs ?>/dev/extending/themes/">Themes</a> are a folder with a <code>theme.json</code>; <a href="<?= $docs ?>/dev/extending/plugins/">plugins</a> add features such as sign-in with Keycloak, Microsoft Entra ID, Google or GitHub.</dd>
        </div>
    </dl>
</section>

<section class="container section" aria-labelledby="screenshots">
    <h2 id="screenshots" class="section-title">Screenshots</h2>
    <ul class="justified">
<?php foreach ($shots as $shot): ?>
        <li style="--r: <?= round($shot['width'] / $shot['height'], 4) ?>">
            <button class="print" type="button" data-zoom="<?= e($shot['url']) ?>" data-caption="<?= e($shot['caption']) ?>">
                <img src="<?= e($shot['url']) ?>" width="<?= $shot['width'] ?>" height="<?= $shot['height'] ?>" alt="<?= e($shot['caption']) ?>" loading="lazy">
            </button>
        </li>
<?php endforeach ?>
    </ul>
</section>

<section class="container section install" aria-labelledby="install">
    <h2 id="install" class="section-title">Installing</h2>
    <ol class="steps">
        <li>Download <code>opengallery-<?= e($latest['label']) ?>.zip</code> from the <a href="<?= REPOSITORY ?>/releases/latest">latest release</a>. The “Source code” archives lack the built styles and scripts.</li>
        <li>Unpack it, upload the <code>opengallery</code> folder and point your domain’s document root at its <code>public</code> folder.</li>
        <li>Make <code>storage</code>, <code>bootstrap/cache</code> and the <code>opengallery</code> folder writable by the web server.</li>
        <li>Create a database in your hosting panel and note its server, name, user name and password.</li>
        <li>Open your gallery’s address and follow the setup in your browser straight away: until it is finished, anyone who opens the address could do so.</li>
    </ol>
    <div class="install-aside">
        <p>Shared-hosting details, the command-line install and upgrading are in <a href="<?= $docs ?>/user/getting-started/installation/">Installing and upgrading</a>.</p>
        <p class="note">OpenGallery is in early development (version 0.x). Back up your gallery before every upgrade.</p>
    </div>
</section>
