---
title: "The public website builds its docs from each release tag, so the first paragraph and relative links of a docs page matter"
author: Foxel05
date: 2026-12-27
branch: main
cost: { minutes: 32, tokens: 473945 }
id: l-ec374879
scope: repo
status: active
src: agent
touches:
  - src/Docs.php
  - build.php
  - templates/shots.php
  - templates/layout.php
  - templates/home.php
  - templates/doc.php
  - assets/site.css
  - assets/site.js
  - README.md
---

## Decided
- getopengallery.com is a separate static site, kept in its own folder and git repo next to this one (no remote yet). One PHP build writes plain files, so the host needs no PHP.
- It shows docs only from release tags: every stable vX.Y.Z that has docs/README.md, plus the newest pre-release as the "dev" version when it is newer than the latest stable. It never reads the working tree, so docs show up there only once they are tagged.
- The Markdown is rendered with the same CommonMark settings as the admin's documentation page, so heading anchors are the same in both places.
- The first paragraph of each docs page becomes its description in search results. A page that also exists in the latest release names that copy as its canonical.
- Search runs in the browser over one index per version; there is no server side.

## Tried and ruled out
- A 301 redirect from /docs/ to the latest version: browsers keep a 301 forever and the target changes with every release, so the instant meta refresh page stays.
- Reading the Hanken Grotesk font from this repo's node_modules was refused by the permission check; the font files came from the npm registry package instead.

## Watch out
- Keep links and images in docs relative (assets/..., other .md files). The website rewrites them per version. Links to files outside docs/ go to GitHub at the tag, and an image a tag lacks shows as "Screenshot missing".
- The home page's PHP requirement, feature list and install steps are written by hand there; check them on each release.

In the code: OpenGalleryWebsite/build.php (versions, canonical, sitemap), OpenGalleryWebsite/src/Docs.php (a Laravel-free copy of app/Support/Documentation.php), SITE_URL = https://getopengallery.com. Build with `php build.php`; OPENGALLERY_REPO=<local clone> builds without downloading.
