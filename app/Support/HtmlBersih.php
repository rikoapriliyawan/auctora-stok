<?php

namespace App\Support;

class HtmlBersih
{
    private const BOLEH = ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'del', 's', 'a', 'h1', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'span'];

    private const BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'img', 'video', 'audio', 'canvas', 'frame', 'frameset', 'applet'];

    public static function bersihkan(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $dom = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $akar = $dom->getElementsByTagName('div')->item(0);
        if (! $akar) {
            return '';
        }

        self::telusuri($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return trim($hasil);
    }

    private static function telusuri(\DOMNode $induk): void
    {
        foreach (iterator_to_array($induk->childNodes) as $anak) {
            if ($anak instanceof \DOMText) {
                continue;
            }
            if (! $anak instanceof \DOMElement) {
                $induk->removeChild($anak);
                continue;
            }

            $tag = strtolower($anak->nodeName);

            if (in_array($tag, self::BUANG, true)) {
                $induk->removeChild($anak);
                continue;
            }

            self::telusuri($anak);

            if (! in_array($tag, self::BOLEH, true)) {
                while ($anak->firstChild) {
                    $induk->insertBefore($anak->firstChild, $anak);
                }
                $induk->removeChild($anak);
                continue;
            }

            self::bersihkanAtribut($anak, $tag);
        }
    }

    private static function bersihkanAtribut(\DOMElement $el, string $tag): void
    {
        $href = $tag === 'a' ? trim($el->getAttribute('href')) : '';

        foreach (iterator_to_array($el->attributes) as $atribut) {
            $el->removeAttributeNode($atribut);
        }

        if ($tag === 'a' && $href !== '') {
            $bersih = preg_replace('/[\x00-\x20\x7f]+/', '', $href) ?? '';
            if (preg_match('#^(https?://|mailto:|tel:)#i', $bersih)) {
                $el->setAttribute('href', $bersih);
                $el->setAttribute('target', '_blank');
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }
}
