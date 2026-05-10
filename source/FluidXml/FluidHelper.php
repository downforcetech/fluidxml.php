<?php

namespace FluidXml;

class FluidHelper
{
        public static function domNodeToArray(\DOMElement $node): mixed
        {
                $result = [];

                if ($node->hasAttributes()) {
                        foreach ($node->attributes as $attr) {
                                $result['@' . $attr->name] = $attr->value;
                        }
                }

                // Capture namespace declarations introduced on this element (not inherited).
                $xpath    = new \DOMXPath($node->ownerDocument);
                $parentNs = [];

                if ($node->parentNode instanceof \DOMElement) {
                        foreach ($xpath->query('namespace::*', $node->parentNode) as $ns) {
                                $parentNs[$ns->nodeName] = $ns->nodeValue;
                        }
                }

                foreach ($xpath->query('namespace::*', $node) as $ns) {
                        if ($ns->localName === 'xml') {
                                continue;
                        }
                        if (! isset($parentNs[$ns->nodeName]) || $parentNs[$ns->nodeName] !== $ns->nodeValue) {
                                $result['@' . $ns->nodeName] = $ns->nodeValue;
                        }
                }

                $childElements = [];

                foreach ($node->childNodes as $child) {
                        if ($child instanceof \DOMCDATASection) {
                                $result['@:cdata'] = $child->nodeValue;
                        } elseif ($child instanceof \DOMText) {
                                $text = \trim($child->nodeValue);
                                if ($text !== '') {
                                        $result['@'] = ($result['@'] ?? '') . $text;
                                }
                        } elseif ($child instanceof \DOMComment) {
                                $result['@:comment'] = $child->nodeValue;
                        } elseif ($child instanceof \DOMElement) {
                                $childElements[] = $child;
                        }
                }

                $names     = \array_map(fn($el) => $el->nodeName, $childElements);
                $hasRepeat = \count($names) !== \count(\array_unique($names));

                if ($hasRepeat) {
                        foreach ($childElements as $child) {
                                $result[] = [$child->nodeName => static::domNodeToArray($child)];
                        }
                } else {
                        foreach ($childElements as $child) {
                                $result[$child->nodeName] = static::domNodeToArray($child);
                        }
                }

                // Simplify text-only element to a plain string
                if (\array_keys($result) === ['@']) {
                        return $result['@'];
                }

                return empty($result) ? null : $result;
        }

        public static function arrayToObject(array $array): \stdClass
        {
                $obj = new \stdClass();

                foreach ($array as $k => $v) {
                        $obj->$k = \is_array($v)
                                ? (\array_is_list($v)
                                        ? \array_map(fn($i) => \is_array($i) ? static::arrayToObject($i) : $i, $v)
                                        : static::arrayToObject($v))
                                : $v;
                }

                return $obj;
        }

        public static function isAnXmlString($string): bool
        {
                // Removes any empty new line at the beginning,
                // otherwise the first character check may fail.
                $string = \ltrim((string) $string);

                return $string && $string[0] === '<';
        }

        public static function exportNode(\DOMDocument $dom, \DOMNode $node, $html = false, int $options = 0): array|bool|string|null
        {
                // $delegate = $html ? 'saveHTML' : 'saveXML';
                // return $dom->$delegate($node);

                if ($html) {
                        return static::domnodeToHtml($node);
                }

                return $dom->saveXML($node, $options);
        }

        public static function domdocumentToStringWithoutHeaders(\DOMDocument $dom, $html = false, int $options = 0): bool|array|string|null
        {
                return static::exportNode($dom, $dom->documentElement, $html, $options);
        }

        public static function domnodelistToString(\DOMNodeList $nodelist, $html = false, int $options = 0): string
        {
                $nodes = [];

                // Algorithm 1:
                foreach ($nodelist as $n) {
                        $nodes[] = $n;
                }

                // Algorithm 2:
                // $nodes = \iterator_to_array($nodelist);

                // Algorithm 1 is faster than Algorithm 2.

                return static::domnodesToString($nodes, $html, $options);
        }

        public static function domnodesToString(array $nodes, $html = false, int $options = 0): string
        {
                $dom = $nodes[0]->ownerDocument;
                $xml = '';

                foreach ($nodes as $n) {
                        $xml .= static::exportNode($dom, $n, $html, $options) . PHP_EOL;
                }

                return \rtrim($xml);
        }

        public static function simplexmlToStringWithoutHeaders(\SimpleXMLElement $element, $html = false): bool|array|string|null
        {
                $dom = \dom_import_simplexml($element);

                return static::exportNode($dom->ownerDocument, $dom, $html);
        }

        public static function domdocumentToHtml($dom, $clone = true): array|string|null
        {
                if ($clone) {
                        $dom = $dom->cloneNode(true);
                }

                $voids = ['area',
                          'base',
                          'br',
                          'col',
                          'colgroup',
                          'command',
                          'embed',
                          'hr',
                          'img',
                          'input',
                          'keygen',
                          'link',
                          'meta',
                          'param',
                          'source',
                          'track',
                          'wbr'];

                // Every empty node. There is no reason to match nodes with content inside.
                $query = '//*[not(node())]';
                $nodes = (new \DOMXPath($dom))->query($query);

                foreach ($nodes as $n) {
                        if (! \in_array($n->nodeName, $voids)) {
                                // If it is not a void/empty tag,
                                // we need to leave the tag open.
                                $n->appendChild(new \DOMProcessingInstruction('X-NOT-VOID'));
                        }
                }

                $html = static::domdocumentToStringWithoutHeaders($dom);

                // Let's remove the placeholder.
                $html = \preg_replace('/\s*<\?X-NOT-VOID\?>\s*/', '', (string) $html);

                return $html;
        }

        public static function domnodeToHtml(\DOMNode $node): array|string|null
        {
                $dom = new \DOMDocument();
                $dom->formatOutput       = true;
                $dom->preserveWhiteSpace = false;
                $node = $dom->importNode($node, true);
                $dom->appendChild($node);

                return static::domdocumentToHtml($dom, false);
        }
}
