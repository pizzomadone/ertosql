<?php
declare(strict_types=1);

namespace App;

/** Parte leggibile degli indirizzi: "Chiave primaria e chiave esterna" → "chiave-primaria-e-chiave-esterna" */
final class Slug
{
    private const MAP = [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue',
        'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'å' => 'a', 'ç' => 'c', 'ñ' => 'n', 'ł' => 'l', 'đ' => 'd',
    ];

    public static function make(string $text, int $max = 120): string
    {
        $text = strtr(trim($text), self::MAP);
        if (class_exists('Transliterator')) {
            $tr = \Transliterator::create('Any-Latin; Latin-ASCII');
            if ($tr) {
                $text = (string) $tr->transliterate($text);
            }
        } elseif (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($conv !== false) {
                $text = $conv;
            }
        }
        $slug = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text));
        $slug = trim($slug, '-');
        if (strlen($slug) > $max) {
            $cut = substr($slug, 0, $max);
            $pos = strrpos($cut, '-');
            $slug = rtrim($pos !== false && $pos > $max / 2 ? substr($cut, 0, $pos) : $cut, '-');
        }
        return $slug;
    }

    /** Solo lettere minuscole, cifre e trattini singoli */
    public static function valid(string $slug): bool
    {
        return $slug !== '' && strlen($slug) <= 160 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1;
    }
}
