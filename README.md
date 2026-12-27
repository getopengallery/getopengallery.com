# getopengallery.com

The website of [OpenGallery](https://github.com/getopengallery/opengallery): a home page, the documentation of every release with a version switcher and search, and the imprint and privacy pages.

`php build.php` writes the whole site as plain files into `public/`. The server needs no PHP: upload `public/` to any static host.

## Building

You need PHP 8.4 (with the `dom` extension, which is on by default), Composer, git and tar.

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
