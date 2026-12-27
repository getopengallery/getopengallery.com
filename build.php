<?php

/*
 * Builds the getopengallery.com website into public/ as plain static files.
 *
 *   php build.php
 *
 * The documentation comes from the `docs` folder of every stable release tag
 * of the OpenGallery repository (plus the newest pre-release, as the
 * development version), so the site never shows docs that are not tagged.
 * Set OPENGALLERY_REPO to a local clone to build without downloading.
 */

declare(strict_types=1);

use Site\Docs;

require __DIR__.'/vendor/autoload.php';

const SITE_URL = 'https://getopengallery.com';
const REPOSITORY = 'https://github.com/getopengallery/opengallery';

$source = getenv('OPENGALLERY_REPO') ?: REPOSITORY.'.git';
$cache = __DIR__.'/cache';
$out = __DIR__.'/public';
$mirror = $cache.'/repo.git';

function run(string $command): string
{
    exec($command.' 2>&1', $output, $status);

    if ($status !== 0) {
        fwrite(STDERR, "Failed: $command\n".implode("\n", $output)."\n");
        exit(1);
    }

    return implode("\n", $output);
}

function git(string ...$arguments): string
{
    global $mirror;

    return run('git -C '.escapeshellarg($mirror).' '.implode(' ', array_map('escapeshellarg', $arguments)));
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5);
}

/** Renders templates/$name.php with $data as its variables. */
function view(string $name, array $data = []): string
{
    extract($data);
    ob_start();
    require __DIR__.'/templates/'.$name.'.php';

    return (string) ob_get_clean();
}

function write(string $path, string $html): void
{
    global $out;

    $file = $out.$path.(str_ends_with($path, '/') ? 'index.html' : '');
    is_dir(dirname($file)) || mkdir(dirname($file), 0777, true);
    file_put_contents($file, $html);
}

/** The start of a text, cut after a sentence or else at a word, so it fits the snippet under a search result. */
function excerpt(string $text, int $length = 155): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    $cut = mb_substr($text, 0, $length);
    $sentence = mb_strrpos($cut, '. ');

    if ($sentence !== false && $sentence >= 70) {
        return mb_substr($cut, 0, $sentence + 1);
    }

    return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.;:(–-').'…';
}

function copyFolder(string $from, string $to): void
{
    is_dir($to) || mkdir($to, 0777, true);

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $to.'/'.substr($item->getPathname(), strlen($from) + 1);
        $item->isDir() ? (is_dir($target) || mkdir($target)) : copy($item->getPathname(), $target);
    }
}

// 1. A bare copy of the repository: cloned once, then only new tags are fetched.
is_dir($cache) || mkdir($cache, 0777, true);

if (! is_dir($mirror)) {
    run('git clone --bare --quiet '.escapeshellarg($source).' '.escapeshellarg($mirror));
} else {
    git('fetch', '--quiet', '--force', '--prune', $source, '+refs/tags/*:refs/tags/*');
}

// 2. Versions: stable tags with docs, newest first, and a newer pre-release as "dev".
$tags = array_values(array_filter(
    explode("\n", trim(git('tag', '--list', 'v*'))),
    fn (string $tag): bool => $tag !== '' && exec('git -C '.escapeshellarg($mirror).' cat-file -e '.escapeshellarg($tag.':docs/README.md').' 2>/dev/null', result_code: $status) !== false && $status === 0,
));
usort($tags, fn (string $a, string $b): int => version_compare(ltrim($b, 'v'), ltrim($a, 'v')));
$stable = array_values(array_filter($tags, fn (string $tag): bool => (bool) preg_match('/^v\d+\.\d+\.\d+$/', $tag)));

if ($stable === []) {
    fwrite(STDERR, "No stable release with a docs folder was found.\n");
    exit(1);
}

$latest = $stable[0];
$versions = [];

if ($tags[0] !== $latest) {
    $versions[] = ['slug' => 'dev', 'tag' => $tags[0], 'label' => ltrim($tags[0], 'v'), 'kind' => 'dev'];
}

foreach ($stable as $tag) {
    $versions[] = ['slug' => ltrim($tag, 'v'), 'tag' => $tag, 'label' => ltrim($tag, 'v'), 'kind' => $tag === $latest ? 'latest' : 'old'];
}

// 3. A clean output folder with the site's own assets.
run('rm -rf '.escapeshellarg($out));
copyFolder(__DIR__.'/assets', $out.'/assets');
$assetVersion = substr(md5((string) file_get_contents(__DIR__.'/assets/site.css').file_get_contents(__DIR__.'/assets/site.js')), 0, 8);

$layout = fn (array $page): string => view('layout', $page + [
    'assetVersion' => $assetVersion,
    'section' => null,
    'noindex' => false,
    'type' => 'website',
    'schema' => null,
]);

// Only pages that are their own canonical go into the sitemap, with the date they last changed.
$sitemap = [];

// 4. Each version's docs, extracted from its tag and copied with its images.
foreach ($versions as &$version) {
    $folder = $cache.'/docs/'.$version['tag'];
    run('rm -rf '.escapeshellarg($folder).' && mkdir -p '.escapeshellarg($folder));
    run('git -C '.escapeshellarg($mirror).' archive '.escapeshellarg($version['tag']).' docs | tar -x -C '.escapeshellarg($folder));
    $version['docs'] = new Docs($folder.'/docs', '/docs/'.$version['slug'], $version['tag'], REPOSITORY);
    $version['docs']->all();

    if (is_dir($folder.'/docs/assets')) {
        copyFolder($folder.'/docs/assets', $out.'/docs/'.$version['slug'].'/assets');
    }
}
unset($version);

$current = array_values(array_filter($versions, fn (array $version): bool => $version['kind'] === 'latest'))[0];

// A 1200 × 630 picture for link previews, cut from the top of the latest home page screenshot
// with a little of its empty side margins trimmed, so the albums fill more of it.
$screenshot = imagecreatefromwebp($out.'/docs/'.$current['slug'].'/assets/site-home.webp');
$margin = (int) round(imagesx($screenshot) / 16);
$width = imagesx($screenshot) - 2 * $margin;
$social = imagecreatetruecolor(1200, 630);
imagecopyresampled($social, $screenshot, 0, 0, $margin, 0, 1200, 630, $width, (int) round($width * 630 / 1200));
imagejpeg($social, $out.'/assets/social.jpg', 85);

foreach ($versions as $version) {
    /** @var Docs $docs */
    $docs = $version['docs'];
    $guides = array_column(array_filter($docs->navigation()['children'], fn (array $child): bool => $child['type'] === 'folder'), null, 'folder');
    $rendered = [];
    $sections = [];
    $index = [];

    foreach ($docs->all() as $key => $doc) {
        $rendered[$key] = $docs->render($key);
        $sections[$key] = Docs::sections($rendered[$key]);
        $index[] = ['t' => $doc['title'], 'u' => $docs->url($key), 'g' => $guides[Docs::guideOf($key) ?? '']['title'] ?? '', 's' => $sections[$key]];
    }

    // The search reads this index in the browser; the hash makes a rebuilt index load fresh.
    $json = json_encode($index, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    write('/docs/'.$version['slug'].'/search.json', $json);
    $searchIndex = '/docs/'.$version['slug'].'/search.json?v='.substr(md5($json), 0, 8);

    // The date each docs file last changed in this release.
    $changed = [];

    foreach (explode("\n", git('log', '--format=date:%cs', '--name-only', $version['tag'], '--', 'docs')) as $line) {
        if (str_starts_with($line, 'date:')) {
            $date = substr($line, 5);
        } elseif ($line !== '') {
            $changed[$line] ??= $date;
        }
    }

    $name = $version['kind'] === 'latest' ? 'OpenGallery' : 'OpenGallery '.$version['label'];

    foreach ($docs->all() as $key => $doc) {
        $html = $rendered[$key];
        $self = $docs->url($key);
        $same = fn (array $other): string => $other['docs']->find($key) ? $other['docs']->url($key) : $other['docs']->url(Docs::HOME);
        // Search engines are pointed at the latest release's copy of a page; a page it lacks stands for itself.
        $canonical = $current['docs']->find($key) ? $current['docs']->url($key) : $self;
        $lastmod = $changed[substr($doc['file'], strlen($cache.'/docs/'.$version['tag'].'/'))] ?? null;
        $intro = array_values(array_filter(array_column($sections[$key], 'x')))[0] ?? '';
        $description = $intro !== '' ? excerpt($intro) : 'OpenGallery documentation: '.$doc['title'].'.';
        $guide = $guides[Docs::guideOf($key) ?? ''] ?? null;
        $crumbs = array_values(array_filter([
            ['Documentation', $docs->url(Docs::HOME)],
            $guide !== null && $guide['key'] !== null && $guide['key'] !== $key ? [$guide['title'], $docs->url($guide['key'])] : null,
            $key !== Docs::HOME ? [$doc['title'], $self] : null,
        ]));

        if ($canonical === $self) {
            $sitemap[$self] = $lastmod;
        }

        write($self, $layout([
            'title' => $key === Docs::HOME ? $name.' documentation' : $doc['title'].' – '.$name.' docs',
            'description' => $description,
            'canonical' => $canonical,
            'section' => 'docs',
            'type' => 'article',
            'schema' => ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([
                ['@type' => 'TechArticle', 'headline' => $doc['title'], 'description' => $description, 'url' => SITE_URL.$self, 'inLanguage' => 'en', 'version' => $version['label']] + ($lastmod ? ['dateModified' => $lastmod] : []),
                count($crumbs) > 1 ? ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(
                    fn (array $crumb, int $position): array => ['@type' => 'ListItem', 'position' => $position + 1, 'name' => $crumb[0], 'item' => SITE_URL.$crumb[1]],
                    $crumbs,
                    array_keys($crumbs),
                )] : null,
            ]))],
            'content' => view('doc', [
                'docs' => $docs,
                'key' => $key,
                'doc' => $doc,
                'html' => $html,
                'outline' => Docs::outline($html),
                'neighbours' => $docs->neighbours($key),
                'version' => $version,
                'searchIndex' => $searchIndex,
                'latest' => $current,
                'latestUrl' => $same($current),
                'switcher' => array_map(fn (array $other): array => $other + ['url' => $same($other)], $versions),
            ]),
        ]));
    }
}

// 5. The other pages.
$shots = array_map(function (array $shot) use ($out, $current): array {
    $url = '/docs/'.$current['slug'].'/assets/'.$shot['file'];
    [$width, $height] = getimagesize($out.$url);

    return $shot + ['url' => $url, 'width' => $width, 'height' => $height];
}, require __DIR__.'/templates/shots.php');

$homeDescription = 'OpenGallery is a free, self-hosted photo gallery for families, clubs and organisations. It runs on ordinary PHP hosting.';
$sitemap = ['/' => null] + $sitemap;

write('/', $layout([
    'title' => 'OpenGallery – a photo gallery for your own web space',
    'description' => $homeDescription,
    'canonical' => '/',
    'section' => 'home',
    'schema' => ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebSite', 'name' => 'OpenGallery', 'url' => SITE_URL.'/'],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'OpenGallery',
            'description' => $homeDescription,
            'url' => SITE_URL.'/',
            'image' => SITE_URL.'/assets/social.jpg',
            'applicationCategory' => 'MultimediaApplication',
            'operatingSystem' => 'Any',
            'softwareRequirements' => 'PHP 8.4.1 or newer, MySQL or MariaDB',
            'softwareVersion' => $current['label'],
            'downloadUrl' => REPOSITORY.'/releases/latest',
            'license' => 'https://www.gnu.org/licenses/agpl-3.0.html',
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'sameAs' => [REPOSITORY],
        ],
    ]],
    'content' => view('home', ['latest' => $current, 'shots' => $shots]),
]));

write('/docs/', view('redirect', ['to' => '/docs/'.$current['slug'].'/']));

foreach (['imprint' => 'Imprint', 'privacy' => 'Privacy'] as $slug => $title) {
    write('/'.$slug.'/', $layout([
        'title' => $title.' – OpenGallery',
        'description' => $title.' of getopengallery.com.',
        'canonical' => '/'.$slug.'/',
        'content' => view($slug),
    ]));
}

write('/404.html', $layout([
    'title' => 'Page not found – OpenGallery',
    'description' => 'This page does not exist.',
    'canonical' => '/404.html',
    'noindex' => true,
    'content' => view('404', ['latest' => $current]),
]));

$urls = '';

foreach ($sitemap as $path => $lastmod) {
    $urls .= '  <url><loc>'.htmlspecialchars(SITE_URL.$path, ENT_XML1).'</loc>'.($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '')."</url>\n";
}

write('/sitemap.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n".$urls."</urlset>\n");
write('/robots.txt', "User-agent: *\nDisallow:\n\nSitemap: ".SITE_URL."/sitemap.xml\n");
// Apache hosts then show the site's own page, with a real 404 status; other hosts ignore the file.
write('/.htaccess', "ErrorDocument 404 /404.html\n");

// 6. Every link and image within the site must point at a file that was built.
$broken = [];

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out, FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() !== 'html') {
        continue;
    }

    preg_match_all('/\s(?:href|src)="(\/(?!\/)[^"#?]*)/', (string) file_get_contents($file->getPathname()), $matches);

    foreach (array_unique($matches[1]) as $link) {
        $target = $out.rawurldecode($link).(str_ends_with($link, '/') ? 'index.html' : '');

        if (! is_file($target)) {
            $broken[] = substr($file->getPathname(), strlen($out)).' links to '.$link;
        }
    }
}

if ($broken !== []) {
    fwrite(STDERR, "Broken links:\n  ".implode("\n  ", $broken)."\n");
    exit(1);
}

$pages = array_sum(array_map(fn (array $version): int => count($version['docs']->all()), $versions));
echo 'Built '.$pages.' doc pages for '.implode(', ', array_column($versions, 'label'))." into public/\n";
