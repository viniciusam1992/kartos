<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;

class SvgSanitizer
{
    /**
     * Remove de um SVG o que pode executar codigo quando o arquivo e aberto
     * direto no navegador. Retorna null quando o XML e invalido.
     */
    public static function clean(string $svg): ?string
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || ! $dom->documentElement) {
            return null;
        }

        $xpath = new DOMXPath($dom);

        $dangerous = '//*[local-name()="script" or local-name()="foreignObject" or local-name()="iframe"'
            .' or local-name()="object" or local-name()="embed" or local-name()="animate"'
            .' or local-name()="animateTransform" or local-name()="set"]';

        foreach ($xpath->query($dangerous) as $node) {
            $node->parentNode?->removeChild($node);
        }

        foreach ($xpath->query('//@*') as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = preg_replace('/\s+/', '', strtolower($attribute->nodeValue ?? ''));

            $isHandler = str_starts_with($name, 'on');
            $isScript = str_contains($value, 'javascript:') || str_starts_with($value, 'data:text/html');
            $isExternalHref = in_array($name, ['href', 'xlink:href'], true) && ! str_starts_with($value, '#');

            if ($isHandler || $isScript || $isExternalHref) {
                $attribute->ownerElement?->removeAttributeNode($attribute);
            }
        }

        return $dom->saveXML() ?: null;
    }
}
