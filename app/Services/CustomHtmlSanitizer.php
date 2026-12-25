<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

class CustomHtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean($html): string
    {
        if (!is_string($html) || trim($html) === '') {
            return '';
        }

        if (self::$purifier === null) {

            $config = HTMLPurifier_Config::createDefault();

            $config->set('Core.Encoding', 'UTF-8');

            $config->set('Cache.DefinitionImpl', null);

            $config->set('HTML.Allowed',
                'div[class|style],' .
                'span[class|style],' .
                'p[class|style],' .
                'h1[class|style],' .
                'h2[class|style],' .
                'h3[class|style],' .
                'h4[class|style],' .
                'h5[class|style],' .
                'h6[class|style],' .
                'strong,b,em,i,u,br,hr,' .
                'blockquote[class|style],' .
                'ul[class|style],' .
                'ol[class|style],li,' .
                'a[href|title|class|style],' .
                'img[src|alt|width|height|class|style],' .
                'table[class|style],' .
                'thead,tbody,tfoot,tr,' .
                'th[colspan|rowspan|style],' .
                'td[colspan|rowspan|style]'
            );

            $config->set('CSS.AllowedProperties', [
                'color',
                'background-color',
                'font-size',
                'font-weight',
                'font-style',
                'text-align',
                'text-decoration',
                'line-height',
                'margin',
                'margin-top',
                'margin-bottom',
                'margin-left',
                'margin-right',
                'padding',
                'padding-top',
                'padding-bottom',
                'padding-left',
                'padding-right',
                'border',
                'width',
                'height',
                'max-width'
            ]);

            $config->set('URI.AllowedSchemes', [
                'http' => true,
                'https' => true,
                'mailto' => true,
                'tel' => true
            ]);

            self::$purifier = new HTMLPurifier($config);
        }

        return self::$purifier->purify($html);
    }
}