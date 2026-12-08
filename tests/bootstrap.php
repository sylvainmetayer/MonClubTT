<?php

/**
 * Bootstrap PHPUnit : charge l'autoload Composer puis les classes métier
 * pures du plugin (sans WordPress). ABSPATH est défini pour passer la garde
 * « accès direct interdit » en tête de chaque fichier du plugin.
 */

require_once __DIR__ . '/../vendor/autoload.php';

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

require_once __DIR__ . '/../Utils.php';

// Fonctions WordPress utilisées par les fonctions pures testées (même comportement).
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($text, $remove_breaks = false)
    {
        $text = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text);
        $text = strip_tags($text);
        if ($remove_breaks) {
            $text = preg_replace('/[\r\n\t ]+/', ' ', $text);
        }
        return trim($text);
    }
}

if (!function_exists('wp_parse_url')) {
    function wp_parse_url($url, $component = -1)
    {
        return parse_url((string) $url, $component);
    }
}

// Options lues par le code testé : chaque test les pose dans cette globale.
if (!function_exists('get_option')) {
    function get_option($option, $default = false)
    {
        return $GLOBALS['monclubtt_test_options'][$option] ?? $default;
    }
}

if (!function_exists('__')) {
    function __($text, $domain = 'default')
    {
        return $text;
    }
}

// Version réduite aux accents français : suffisant pour les libellés testés.
if (!function_exists('remove_accents')) {
    function remove_accents($text)
    {
        return strtr((string) $text, array(
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        ));
    }
}
