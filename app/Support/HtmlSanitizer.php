<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Allowed HTML tags for rich editorial content produced by Quill.
     *
     * @var array<int, string>
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'blockquote', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'a',
    ];

    /**
     * Sanitize rich HTML content using a strict tag and attribute allowlist.
     */
    public static function clean(?string $html, bool $demoteH1 = false): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousState = libxml_use_internal_errors(true);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body) {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);

            return e($html);
        }

        self::sanitizeNodeChildren($body, $demoteH1, $doc);

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        return $output;
    }

    /**
     * Validate and return a safe URL for href attributes, rejecting dangerous schemes.
     */
    public static function safeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Allow fragment links and single-slash relative paths (reject protocol-relative //evil.com)
        if (str_starts_with($trimmed, '#') || (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//'))) {
            return $trimmed;
        }

        // Strip control characters/whitespace before scheme inspection
        $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($trimmed)) ?? '';
        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://') || str_starts_with($normalized, 'mailto:')) {
            return $trimmed;
        }

        return null;
    }

    /**
     * Recursively sanitize DOM child nodes in place.
     */
    private static function sanitizeNodeChildren(DOMNode $parent, bool $demoteH1 = false, ?DOMDocument $doc = null): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (!$node instanceof DOMElement) {
                $parent->removeChild($node);
                continue;
            }

            $tagName = strtolower($node->tagName);

            // Completely drop dangerous containers and their text content
            if (in_array($tagName, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form'], true)) {
                $parent->removeChild($node);
                continue;
            }

            self::sanitizeNodeChildren($node, $demoteH1, $doc);

            if (!in_array($tagName, self::ALLOWED_TAGS, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            if ($demoteH1 && $tagName === 'h1' && $doc) {
                $h2 = $doc->createElement('h2');
                while ($node->firstChild) {
                    $h2->appendChild($node->firstChild);
                }
                $parent->replaceChild($h2, $node);
                continue;
            }

            $attrsToRemove = [];
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->name);
                if ($tagName === 'a' && $attrName === 'href') {
                    $safe = self::safeUrl($attr->value);
                    if ($safe === null) {
                        $attrsToRemove[] = $attr->name;
                    } else {
                        $node->setAttribute('href', $safe);
                    }
                    continue;
                }

                if ($tagName === 'a' && $attrName === 'target' && $attr->value === '_blank') {
                    continue;
                }

                if ($tagName === 'a' && $attrName === 'rel') {
                    continue;
                }

                $attrsToRemove[] = $attr->name;
            }

            foreach ($attrsToRemove as $attrName) {
                $node->removeAttribute($attrName);
            }

            if ($tagName === 'a' && $node->getAttribute('target') === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }
}
