<?php
declare(strict_types=1);

namespace App;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Ripulisce le anteprime SVG inviate dal browser: restano solo elementi e
 * attributi grafici, niente script, link esterni o gestori di eventi.
 */
final class SvgSanitizer
{
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'path', 'text', 'tspan', 'title', 'marker', 'pattern', 'clippath', 'lineargradient', 'stop',
    ];
    private const ATTRIBUTES = [
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'd', 'points',
        'transform', 'fill', 'stroke', 'stroke-width', 'stroke-dasharray', 'stroke-linecap', 'stroke-linejoin',
        'opacity', 'fill-opacity', 'stroke-opacity', 'font-family', 'font-size', 'font-weight', 'font-style',
        'text-anchor', 'dominant-baseline', 'text-decoration', 'viewbox', 'xmlns', 'preserveaspectratio', 'id',
        'class', 'offset', 'stop-color', 'markerwidth', 'markerheight', 'refx', 'refy', 'orient',
        'patternunits', 'dx', 'dy', 'letter-spacing', 'version',
    ];

    public static function clean(string $svg, int $maxBytes = 400000): ?string
    {
        if ($svg === '' || strlen($svg) > $maxBytes) {
            return null;
        }
        if (stripos($svg, '<!DOCTYPE') !== false || stripos($svg, '<!ENTITY') !== false) {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            return null;
        }
        self::walk($doc->documentElement);
        $doc->documentElement->setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        $out = $doc->saveXML($doc->documentElement);
        return $out === false ? null : $out;
    }

    private static function walk(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                if (!in_array(strtolower($child->localName), self::ELEMENTS, true)) {
                    $node->removeChild($child);
                    continue;
                }
                $attrs = [];
                foreach ($child->attributes as $attr) {
                    $attrs[] = $attr;
                }
                foreach ($attrs as $attr) {
                    $name = strtolower($attr->nodeName);
                    $value = (string) $attr->nodeValue;
                    if (!in_array($name, self::ATTRIBUTES, true) || preg_match('/url\s*\(|javascript:|expression\s*\(/i', $value)) {
                        $child->removeAttributeNode($attr);
                    }
                }
                self::walk($child);
            } elseif ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                continue;
            } else {
                $node->removeChild($child);
            }
        }
    }
}
