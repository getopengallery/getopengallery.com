<?php

declare(strict_types=1);

namespace Site;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;

/**
 * One version of the `/docs` folder of the OpenGallery repository, read from
 * an extracted release tag. A standalone port of the app's
 * App\Support\Documentation: the same doc keys (path below `/docs` without
 * `.md`), the same ordering by front matter `order`, the same heading anchors,
 * so links into the admin's help and this site point at the same sections.
 */
final class Docs
{
    public const HOME = 'README';

    /** @var array<string, array{key: string, folder: string, title: string, order: int|null, file: string}>|null */
    private ?array $docs = null;

    private ?array $tree = null;

    private ?MarkdownConverter $converter = null;

    private string $current = '';

    /**
     * @param  string  $path  the extracted `docs` folder
     * @param  string  $base  URL path of this version, e.g. `/docs/0.6.0`
     * @param  string  $ref  the git tag, for links to files outside `/docs`
     */
    public function __construct(
        private readonly string $path,
        private readonly string $base,
        private readonly string $ref,
        private readonly string $repository,
    ) {}

    /** @return array<string, array{key: string, folder: string, title: string, order: int|null, file: string}> */
    public function all(): array
    {
        if ($this->docs === null) {
            $this->docs = [];
            $this->tree = $this->scan($this->path, '');
            $this->collect($this->tree);
        }

        return $this->docs;
    }

    public function navigation(): array
    {
        $this->all();

        return $this->tree;
    }

    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /** Site URL of a doc: a README is addressed by its folder. */
    public function url(string $key): string
    {
        $path = basename($key) === 'README' ? dirname($key) : $key;

        return $this->base.'/'.(in_array($path, ['.', ''], true) ? '' : $path.'/');
    }

    /** The guide (top-level folder) a doc belongs to, or null for the start page. */
    public static function guideOf(string $key): ?string
    {
        return str_contains($key, '/') ? explode('/', $key)[0] : null;
    }

    /** @return array{previous: array|null, next: array|null} the docs around $key in reading order, within its guide */
    public function neighbours(string $key): array
    {
        $guide = self::guideOf($key);
        $keys = $guide === null ? [] : array_values(array_filter(array_keys($this->all()), fn (string $other): bool => str_starts_with($other, $guide.'/')));
        $position = array_search($key, $keys, true);

        return [
            'previous' => $position === false || ! isset($keys[$position - 1]) ? null : $this->all()[$keys[$position - 1]],
            'next' => $position === false || ! isset($keys[$position + 1]) ? null : $this->all()[$keys[$position + 1]],
        ];
    }

    /** @return list<array{id: string, title: string}> the `##` sections of rendered HTML */
    public static function outline(string $html): array
    {
        preg_match_all('/<h2[^>]*>(.*?)<a id="([^"]+)"[^>]*class="heading-permalink"/s', $html, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): array => [
            'id' => html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5),
            'title' => trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5)),
        ], $matches);
    }

    /**
     * Splits rendered HTML into the parts the search looks through: the text before the
     * first h2 or h3, then one part per heading.
     *
     * @return list<array{h: string, a: string, x: string}> heading, its anchor and its text
     */
    public static function sections(string $html): array
    {
        $body = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html, LIBXML_NOERROR)->body;

        foreach ($body->querySelectorAll('.missing-image') as $note) {
            $note->remove();
        }

        $sections = [['h' => '', 'a' => '', 'x' => '']];

        for ($node = $body->firstElementChild; $node !== null; $node = $node->nextElementSibling) {
            if (in_array($node->localName, ['h2', 'h3'], true)) {
                $permalink = $node->querySelector('.heading-permalink');
                $permalink?->remove();
                $sections[] = ['h' => trim($node->textContent), 'a' => $permalink?->id ?? '', 'x' => ''];
            } elseif ($node->localName !== 'h1') {
                $sections[array_key_last($sections)]['x'] .= ' '.$node->textContent;
            }
        }

        return array_map(fn (array $section): array => ['x' => trim((string) preg_replace('/\s+/u', ' ', $section['x']))] + $section, $sections);
    }

    /** Renders a doc to HTML with raw HTML stripped and links pointed at this site. */
    public function render(string $key): string
    {
        $this->current = $key;
        [, $markdown] = self::frontMatter((string) file_get_contents($this->find($key)['file']));

        return (string) $this->converter()->convert($markdown);
    }

    /**
     * @return array{0: array<string, string>, 1: string} simple `key: value` front matter and the rest
     */
    public static function frontMatter(string $markdown): array
    {
        if (! preg_match('/\A---[ \t]*\R(?:(.*?)\R)?---[ \t]*(?:\R|\z)/s', $markdown, $match)) {
            return [[], $markdown];
        }

        $meta = [];

        foreach (preg_split('/\R/', $match[1] ?? '') ?: [] as $line) {
            if (preg_match('/^([A-Za-z0-9_-]+)[ \t]*:[ \t]*(.*?)[ \t]*$/', $line, $pair)) {
                $meta[strtolower($pair[1])] = trim($pair[2], '"\'');
            }
        }

        return [$meta, substr($markdown, strlen($match[0]))];
    }

    private function converter(): MarkdownConverter
    {
        if ($this->converter === null) {
            $environment = new Environment([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'heading_permalink' => [
                    'id_prefix' => '',
                    'fragment_prefix' => '',
                    'symbol' => '#',
                    'insert' => 'after',
                    'title' => 'Link to this section',
                ],
            ]);
            $environment->addExtension(new CommonMarkCoreExtension);
            $environment->addExtension(new GithubFlavoredMarkdownExtension);
            $environment->addExtension(new HeadingPermalinkExtension);
            $environment->addEventListener(DocumentParsedEvent::class, fn (DocumentParsedEvent $event) => $this->rewriteLinks($event));
            $this->converter = new MarkdownConverter($environment);
        }

        return $this->converter;
    }

    private function scan(string $directory, string $folder): ?array
    {
        $readme = null;
        $children = [];

        foreach (glob($directory.'/*.md') ?: [] as $file) {
            $doc = $this->doc($file, $folder);

            if (strcasecmp(basename($file), 'README.md') === 0) {
                $readme = $doc;
            } else {
                $children[] = ['type' => 'doc', ...$doc];
            }
        }

        foreach (glob($directory.'/*', GLOB_ONLYDIR) ?: [] as $subdirectory) {
            $child = $this->scan($subdirectory, ltrim($folder.'/'.basename($subdirectory), '/'));

            if ($child !== null) {
                $children[] = $child;
            }
        }

        if ($readme === null && $children === []) {
            return null;
        }

        usort($children, fn (array $a, array $b): int => [$a['order'] ?? PHP_INT_MAX, mb_strtolower($a['title'])]
            <=> [$b['order'] ?? PHP_INT_MAX, mb_strtolower($b['title'])]);

        return [
            'type' => 'folder',
            'key' => $readme['key'] ?? null,
            'folder' => $folder,
            'title' => $readme['title'] ?? ucfirst(str_replace(['-', '_'], ' ', basename($directory))),
            'order' => $readme['order'] ?? null,
            'readme' => $readme,
            'children' => $children,
        ];
    }

    private function doc(string $file, string $folder): array
    {
        [$meta, $markdown] = self::frontMatter((string) file_get_contents($file));
        $name = pathinfo($file, PATHINFO_FILENAME);

        return [
            'key' => ltrim($folder.'/'.$name, '/'),
            'folder' => $folder,
            'title' => preg_match('/^#[ \t]+(.+?)[ \t]*#*[ \t]*$/m', $markdown, $match) ? $match[1] : ($name === 'README' ? 'Overview' : ucfirst(str_replace('-', ' ', $name))),
            'order' => isset($meta['order']) && is_numeric($meta['order']) ? (int) $meta['order'] : null,
            'file' => $file,
        ];
    }

    private function collect(array $folder): void
    {
        if ($folder['readme'] !== null) {
            $this->docs[$folder['readme']['key']] = $folder['readme'];
        }

        foreach ($folder['children'] as $child) {
            if ($child['type'] === 'folder') {
                $this->collect($child);
            } else {
                unset($child['type']);
                $this->docs[$child['key']] = $child;
            }
        }
    }

    /**
     * Relative links between docs go to their page on this site, images to
     * this version's copy of `/docs/assets`, and anything else in the
     * repository (README, CONTRIBUTING, source folders) to GitHub at this tag.
     */
    private function rewriteLinks(DocumentParsedEvent $event): void
    {
        $folder = $this->find($this->current)['folder'];

        // Collected first: replacing nodes while walking the tree would skip some.
        $nodes = array_filter(
            iterator_to_array($event->getDocument()->iterator(), false),
            fn (Node $node): bool => $node instanceof Link || $node instanceof Image,
        );

        $firstImage = true;

        foreach ($nodes as $node) {
            $url = $node->getUrl();

            if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, '/') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
                continue;
            }

            [$path, $fragment] = array_pad(explode('#', $url, 2), 2, null);
            $fragment = $fragment === null ? '' : '#'.$fragment;
            $target = self::normalize($folder, $path);

            if ($target !== null && str_starts_with($target, 'assets/') && is_file($this->path.'/'.$target)) {
                $node->setUrl($this->base.'/'.$target);

                // Known sizes keep the page from jumping while images load; the first one is often in view at once.
                if ($node instanceof Image && ($size = getimagesize($this->path.'/'.$target))) {
                    $node->data->set('attributes', ['width' => (string) $size[0], 'height' => (string) $size[1]] + ($firstImage ? [] : ['loading' => 'lazy']));
                    $firstImage = false;
                }
            } elseif ($node instanceof Image && ($target === null || str_starts_with($target, 'assets/'))) {
                $node->replaceWith($this->missingImage($node));
            } elseif ($target !== null && str_ends_with($target, '.md') && $this->find(substr($target, 0, -3))) {
                $node->setUrl($this->url(substr($target, 0, -3)).$fragment);
            } elseif ($target !== null && $this->find(ltrim($target.'/README', '/'))) {
                $node->setUrl($this->url(ltrim($target.'/README', '/')).$fragment);
            } elseif (($inRepository = self::normalize('docs/'.$folder, $path)) !== null) {
                $node->setUrl($this->repository.'/blob/'.$this->ref.'/'.$inRepository.$fragment);
            }
        }
    }

    private function missingImage(Image $image): Emphasis
    {
        $alt = implode('', array_map(
            fn (Text $node): string => $node->getLiteral(),
            array_filter(iterator_to_array($image->iterator(), false), fn (Node $node): bool => $node instanceof Text),
        ));

        $placeholder = new Emphasis;
        $placeholder->data->set('attributes', ['class' => 'missing-image']);
        $placeholder->appendChild(new Text($alt !== '' ? 'Screenshot missing: '.$alt : 'Screenshot missing'));

        return $placeholder;
    }

    /** Resolves a relative path against a folder; null if it climbs above the root. */
    public static function normalize(string $base, string $relative): ?string
    {
        $parts = [];

        foreach (explode('/', ltrim($base.'/'.$relative, '/')) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($parts === []) {
                    return null;
                }
                array_pop($parts);

                continue;
            }

            $parts[] = $segment;
        }

        return implode('/', $parts);
    }
}
