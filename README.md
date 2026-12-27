# getopengallery.com

The website of [OpenGallery](https://github.com/getopengallery/opengallery): a home page, the documentation of every release with a version switcher and search, and the imprint and privacy pages.

`php build.php` writes the whole site as plain files into `public/`. The server needs no PHP: upload `public/` to any static host.

## Building

You need PHP 8.4 with the `dom` extension (on by default) and `gd` with WebP support (for the link preview picture), Composer, git and tar.

```sh
composer install
php build.php
```

The first build clones the repository into `cache/repo.git`. Later builds fetch only new tags. To build from a local clone, without downloading anything:

```sh
OPENGALLERY_REPO=/path/to/opengallery php build.php
```

A local clone also brings in tags you have not pushed, so publish only builds from GitHub.

To preview, run `php -S 127.0.0.1:8790 -t public` and open http://127.0.0.1:8790. The PHP server shows the home page for addresses that do not exist; a real host should serve `404.html` instead (on Apache: `ErrorDocument 404 /404.html`).

The build fails if a link inside the site points at a page or file that was not built.

## Where the docs come from

The docs are read from git tags, never from a working copy, so the site shows only what was released:

- every stable tag `vX.Y.Z` that has a `docs/README.md` becomes a version under `/docs/X.Y.Z/`;
- the newest one is marked Latest, and `/docs/` leads to it;
- a pre-release tag newer than it, such as `v0.7.0-dev.7`, is shown as the development version under `/docs/dev/`.

Rebuild and upload after every release, by hand or from a scheduled job. Nothing else needs to change.

The Markdown is rendered with the same settings as the documentation in the OpenGallery admin, so heading anchors match. Links between docs pages stay within the same version. Links to files outside `docs/` go to that file on GitHub at the same tag. An image a release does not contain is shown as a "Screenshot missing" note.

Each version gets a `search.json` index of its pages, split at every h2 and h3 heading. The search box loads it the first time someone uses it and searches in the browser. Without JavaScript, the search box is not shown.

## Search engines and link previews

The build also writes:

- `sitemap.xml` and `robots.txt`. The sitemap lists the home page and every docs page that is its own canonical, with the date its file last changed in git.
- `assets/social.jpg`, the 1200 × 630 picture shown when someone shares a link. It is cut from the latest release's `site-home.webp` screenshot.
- `.htaccess`. On Apache it shows `404.html` with a real 404 status, and other hosts ignore it. If your host does not allow `ErrorDocument` in `.htaccess`, Apache answers every request with a server error. In that case, delete the file after uploading.

Each page also gets:

- its own title and description; a docs page's description is its first paragraph;
- Open Graph tags;
- structured data: `WebSite` and `SoftwareApplication` on the home page, `TechArticle` and breadcrumbs on docs pages.

A page that also exists in the latest release names that page as its canonical, so search results lead to the current docs. Older versions stay reachable but do not compete with it. A page only an older or the development version has is its own canonical.

All absolute URLs start with `SITE_URL` in `build.php`. Change it if the site moves. After the first upload, add the site in Google Search Console and Bing Webmaster Tools and submit `https://getopengallery.com/sitemap.xml`.

## Files

- `build.php`: the build, step by step
- `src/Docs.php`: reads and renders one version's docs (a copy of `App\Support\Documentation` without Laravel)
- `templates/`: the pages; `layout.php` is the frame around every page
- `templates/shots.php`: the screenshots on the home page, taken from the latest release's `docs/assets`
- `assets/`: styles, the script, the favicon and the Hanken Grotesk font (SIL Open Font License, see `assets/fonts/OFL.txt`)

The look follows OpenGallery's Default theme: the same colours, type, radius and dark mode.

## Before going live

- Fill in the operator's name and address in `templates/imprint.php`, and the hosting provider in `templates/privacy.php` (search for `TODO`).
- Check the home page on each release: the PHP and database requirement, the feature list and the install steps are written by hand in `templates/home.php`.
