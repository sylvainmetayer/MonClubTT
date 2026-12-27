<?php

/**
 * Options, transients, filtres et heure de WordPress tenus en mémoire, pour
 * tester sans WordPress le code qui lit l'API FFTT ou les feuilles de match.
 * monclubtt_test_reinitialiser() remet tout à zéro entre deux tests.
 */

require_once __DIR__ . '/wp-http.php';

if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}

/** @param int|null $maintenant Heure du site figée (timestamp), ou null pour l'heure réelle. */
function monclubtt_test_reinitialiser(?int $maintenant = null): void
{
    $GLOBALS['monclubtt_test_options']    = array();
    $GLOBALS['monclubtt_test_transients'] = array();
    $GLOBALS['monclubtt_test_durees']     = array();
    $GLOBALS['monclubtt_test_filtres']    = array();
    $GLOBALS['monclubtt_test_maintenant'] = $maintenant;
    $GLOBALS['monclubtt_test_admin']      = false;
    monclubtt_test_pre_http_request(null);
}

if (!function_exists('update_option')) {
    function update_option($option, $value, $autoload = null)
    {
        $GLOBALS['monclubtt_test_options'][$option] = $value;
        return true;
    }
}

if (!function_exists('delete_option')) {
    function delete_option($option)
    {
        unset($GLOBALS['monclubtt_test_options'][$option]);
        return true;
    }
}

if (!function_exists('get_transient')) {
    function get_transient($key)
    {
        return $GLOBALS['monclubtt_test_transients'][$key] ?? false;
    }
}

if (!function_exists('set_transient')) {
    function set_transient($key, $value, $expiration = 0)
    {
        $GLOBALS['monclubtt_test_transients'][$key] = $value;
        $GLOBALS['monclubtt_test_durees'][$key]     = $expiration;
        return true;
    }
}

if (!function_exists('delete_transient')) {
    function delete_transient($key)
    {
        unset($GLOBALS['monclubtt_test_transients'][$key]);
        return true;
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback)
    {
        $GLOBALS['monclubtt_test_filtres'][$hook] = $callback;
        return true;
    }
}

if (!function_exists('has_filter')) {
    function has_filter($hook)
    {
        return isset($GLOBALS['monclubtt_test_filtres'][$hook]);
    }
}

if (!function_exists('apply_filters')) {
    function apply_filters($hook, $value, ...$args)
    {
        $filtre = $GLOBALS['monclubtt_test_filtres'][$hook] ?? null;
        return $filtre ? $filtre($value, ...$args) : $value;
    }
}

if (!function_exists('do_action')) {
    function do_action($hook, ...$args)
    {
    }
}

if (!function_exists('current_time')) {
    function current_time($type)
    {
        $maintenant = $GLOBALS['monclubtt_test_maintenant'] ?? time();
        if ($type === 'timestamp') {
            return $maintenant;
        }
        return gmdate($type === 'mysql' ? 'Y-m-d H:i:s' : $type, $maintenant);
    }
}

if (!function_exists('current_user_can')) {
    function current_user_can($capability)
    {
        return !empty($GLOBALS['monclubtt_test_admin']);
    }
}

if (!function_exists('wp_rand')) {
    function wp_rand($min, $max)
    {
        return random_int($min, $max);
    }
}

if (!function_exists('wp_remote_get')) {
    function wp_remote_get($url, $args = array())
    {
        return wp_remote_request($url, $args);
    }
}

if (!function_exists('wp_remote_retrieve_header')) {
    function wp_remote_retrieve_header($response, $header)
    {
        return is_array($response) ? (string) ($response['headers'][$header] ?? '') : '';
    }
}
