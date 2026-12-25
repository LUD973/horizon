<?php
/**
 * Bootstrap PHPUnit.
 *
 * Les tests unitaires de la couche Domain sont du PHP pur (sans WordPress) :
 * on enregistre un autoloader PSR-4 minimal pointant sur includes/.
 * Les tests d'intégration (formulaire -> Supabase) nécessiteront un
 * environnement WordPress dédié, ajouté ultérieurement.
 *
 * @package FCP\Horizon\Tests
 */

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    // Classes de test (doubles, helpers) : FCP\Horizon\Tests\... -> tests/...
    $testsPrefix = 'FCP\\Horizon\\Tests\\';
    if (strncmp($class, $testsPrefix, strlen($testsPrefix)) === 0) {
        $relative = substr($class, strlen($testsPrefix));
        $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_readable($path)) {
            require_once $path;
        }
        return;
    }

    // Code du plugin : FCP\Horizon\... -> includes/...
    $prefix = 'FCP\\Horizon\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = dirname(__DIR__) . '/includes/' . str_replace('\\', '/', $relative) . '.php';
    if (is_readable($path)) {
        require_once $path;
    }
});

// Stubs minimaux WordPress (TEST UNIQUEMENT) : couvrent les seules fonctions
// appelées par les classes de présentation testées en rendu (ex. FormRenderer).
// N'ont aucun effet en environnement WordPress réel (function_exists garde).
if (!function_exists('wp_create_nonce')) {
    function wp_create_nonce($action = -1) { return 'test-nonce'; }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}
if (!function_exists('wp_date')) {
    function wp_date($f, $ts = null) { return date($f, $ts ?? time()); }
}
// Options WordPress en mémoire (tests seulement).
if (!function_exists('get_option')) {
    $GLOBALS['__fcp_test_options'] = [];
    function get_option($k, $d = false) { return array_key_exists($k, $GLOBALS['__fcp_test_options']) ? $GLOBALS['__fcp_test_options'][$k] : $d; }
    function update_option($k, $v, $a = null) { $GLOBALS['__fcp_test_options'][$k] = $v; return true; }
    function delete_option($k) { unset($GLOBALS['__fcp_test_options'][$k]); return true; }
}
if (!function_exists('esc_html')) {
    function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_url')) {
    function esc_url($url) { return htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') { echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($t) { return trim(strip_tags((string) $t)); }
}
if (!function_exists('is_email')) {
    function is_email($e) { return filter_var((string) $e, FILTER_VALIDATE_EMAIL) !== false ? (string) $e : false; }
}
if (!function_exists('sanitize_key')) {
    function sanitize_key($k) { return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $k)); }
}
if (!function_exists('wp_salt')) {
    function wp_salt($s = 'auth') { return 'test-salt'; }
}

if (!function_exists('wp_upload_dir')) {
    function wp_upload_dir(): array { $d = sys_get_temp_dir() . '/fcp-test-uploads'; @mkdir($d, 0777, true); return ['basedir' => $d, 'baseurl' => 'https://example.test/wp-content/uploads']; }
}
if (!function_exists('wp_mkdir_p')) {
    function wp_mkdir_p(string $d): bool { return is_dir($d) || @mkdir($d, 0777, true); }
}
