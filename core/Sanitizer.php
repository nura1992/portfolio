<?php
/**
 * HTML sanitizer for rich text stored by the CMS.
 *
 * The editor lets administrators author formatted content. Stored HTML is
 * cleaned against an allowlist before rendering, so a compromised or careless
 * admin account cannot inject scripts into the public site.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Sanitizer
{
    /** @var array<string, array<int, string>> Allowed tags mapped to allowed attributes. */
    private array $allowed = [
        'p'          => ['class', 'style'],
        'br'         => [],
        'strong'     => [],
        'b'          => [],
        'em'         => [],
        'i'          => [],
        'u'          => [],
        's'          => [],
        'del'        => [],
        'strike'     => [],
        'sub'        => [],
        'sup'        => [],
        'blockquote' => ['class', 'style'],
        'ul'         => ['class'],
        'ol'         => ['class', 'start'],
        'li'         => ['class'],
        'a'          => ['href', 'title', 'target', 'rel', 'class'],
        'h1'         => ['class', 'id', 'style'],
        'h2'         => ['class', 'id', 'style'],
        'h3'         => ['class', 'id', 'style'],
        'h4'         => ['class', 'id', 'style'],
        'h5'         => ['class', 'id', 'style'],
        'h6'         => ['class', 'id', 'style'],
        'span'       => ['class', 'style'],
        'div'        => ['class', 'style'],
        'img'        => ['src', 'alt', 'title', 'width', 'height', 'class', 'loading'],
        'figure'     => ['class'],
        'figcaption' => ['class'],
        'table'      => ['class'],
        'thead'      => [],
        'tbody'      => [],
        'tr'         => [],
        'th'         => ['colspan', 'rowspan'],
        'td'         => ['colspan', 'rowspan'],
        'hr'         => ['class'],
        'code'       => ['class'],
        'pre'        => ['class'],
        'iframe'     => ['src', 'title', 'width', 'height', 'allowfullscreen', 'frameborder', 'allow'],
        'video'      => ['src', 'controls', 'width', 'height', 'poster', 'class'],
        'source'     => ['src', 'type'],
    ];

    /** @var array<int, string> */
    private array $allowedIframeHosts = [
        'www.youtube.com', 'youtube.com', 'player.vimeo.com', 'www.loom.com', 'loom.com',
    ];

    private bool $allowStyle;

    public function __construct(bool $allowStyle = true)
    {
        $this->allowStyle = $allowStyle;
    }

    public function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        if (!class_exists(\DOMDocument::class)) {
            // Defensive fallback: escape everything when DOM is unavailable.
            return nl2br(e(strip_tags($html)));
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="utf-8" ?><div id="sanitize-root">' . $html . '</div>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('sanitize-root') ?? $doc->getElementsByTagName('div')->item(0);
        if (!$root instanceof \DOMElement) {
            return nl2br(e(strip_tags($html)));
        }

        $this->cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private function cleanNode(\DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'option', 'link', 'meta', 'base'], true)) {
                $node->removeChild($child);
                continue;
            }

            if (!isset($this->allowed[$tag])) {
                // Unwrap unknown tags but keep their text content.
                $this->unwrap($child);
                continue;
            }

            $allowedAttrs = $this->allowed[$tag];
            $attributes = [];
            foreach ($child->attributes ?? [] as $attr) {
                $attributes[] = $attr->name;
            }
            foreach ($attributes as $name) {
                $value = $child->getAttribute($name);
                if (!in_array(strtolower($name), $allowedAttrs, true)) {
                    $child->removeAttribute($name);
                    continue;
                }
                if (!$this->attributeIsSafe($tag, strtolower($name), $value)) {
                    $child->removeAttribute($name);
                }
            }

            if ($tag === 'a') {
                $target = $child->getAttribute('target');
                if ($target === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }

            $this->cleanNode($child);
        }
    }

    private function unwrap(\DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }
        while ($element->firstChild !== null) {
            $child = $element->firstChild;
            // Recurse into unwrapped containers so nested scripts are caught.
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                    $element->removeChild($child);
                    continue;
                }
            }
            $parent->insertBefore($child, $element);
        }
        $parent->removeChild($element);
    }

    private function attributeIsSafe(string $tag, string $name, string $value): bool
    {
        $lower = strtolower(trim($value));
        if (in_array($name, ['href', 'src'], true)) {
            if (str_starts_with($lower, 'javascript:') || str_starts_with($lower, 'vbscript:') || str_starts_with($lower, 'data:text/html')) {
                return false;
            }
            if (str_starts_with($lower, 'data:')) {
                // Only allow inline images
                return $tag === 'img' && str_starts_with($lower, 'data:image/');
            }
            if ($tag === 'iframe' && $name === 'src') {
                $host = parse_url($value, PHP_URL_HOST);
                return is_string($host) && in_array(strtolower($host), $this->allowedIframeHosts, true);
            }
            return true;
        }
        if ($name === 'style') {
            if (!$this->allowStyle) {
                return false;
            }
            return !preg_match('/expression\s*\(|javascript\s*:|behaviour\s*:|url\s*\(/i', $value);
        }
        return true;
    }

    /** Plain-text extraction for excerpts. */
    public function strip(string $html): string
    {
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
