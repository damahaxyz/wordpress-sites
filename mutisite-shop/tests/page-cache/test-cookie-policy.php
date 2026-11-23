<?php
/** Exercise the PHP gate without loading WordPress or changing any site. */
declare(strict_types=1);
define('ABSPATH', __DIR__ . '/');
function get_option($key, $default = false) { return $GLOBALS['cookie_options'][$key] ?? $default; }
function get_current_blog_id() { return $GLOBALS['cookie_blog'] ?? 1; }
function apply_filters($hook, $value, ...$args) { return $hook === 'pcp_cookie_bypass_rules' ? ($GLOBALS['cookie_extension'] ?? $value) : $value; }
require __DIR__ . '/../../plugin/page-cache-plugin/includes/class-cookie-policy.php';
require __DIR__ . '/../../plugin/page-cache-plugin/includes/class-page-cache.php';
use MutisiteShop\PageCache\Page_Cache;
use MutisiteShop\PageCache\Cookie_Policy;
$rules = Cookie_Policy::rules();
if (isset($argv[1]) && $argv[1] === 'rules') { echo json_encode($rules, JSON_THROW_ON_ERROR); exit; }
$vectors = json_decode(file_get_contents(__DIR__ . '/cookie-vectors.json'), true, 512, JSON_THROW_ON_ERROR);
$checks = [];
foreach ($vectors as $case) {
    $_COOKIE = [];
    $_SERVER['HTTP_COOKIE'] = $case['header'];
    $actual = !Page_Cache::has_private_cookies();
    if ($actual !== $case['public']) { throw new RuntimeException('PHP cookie policy mismatch: ' . $case['name']); }
    $checks[] = $case['name'];
}
foreach ([['wordpress_logged_in_test' => '1'], ['wp-postpass_qa' => 'secret'], ['sbjs_current' => ['injected']], ['wordpress_logged_in_qa' => 'value']] as $cookies) {
    $_SERVER['HTTP_COOKIE'] = '';
    $_COOKIE = $cookies;
    if (!Page_Cache::has_private_cookies()) { throw new RuntimeException('Parsed private cookie accepted.'); }
    $checks[] = 'Parsed cookie rejected: ' . array_key_first($cookies);
}
$_SERVER['HTTP_COOKIE'] = 'sbjs_current=typ%3Dtypein';
$_COOKIE = ['sbjs_current' => 'typ=typein'];
if (Page_Cache::has_private_cookies()) { throw new RuntimeException('Decoded attribution value rejected.'); }
$checks[] = 'Parsed tracking cookie with decoded value accepted';
foreach (['*', 'prefix*middle', 'a=b', '/regex/', 'bad name', 'x;include', [123], array_fill(0, 101, 'many')] as $invalid) {
    try { Cookie_Policy::sanitize($invalid); throw new RuntimeException('Invalid pattern accepted.'); }
    catch (\InvalidArgumentException $expected) { $checks[] = 'Invalid rule rejected'; }
}
if (Cookie_Policy::sanitize("member_tier\ncustom_session_*\nmember_tier\n") !== ['custom_session_*', 'member_tier']) { throw new RuntimeException('Rule normalization failed.'); }
$checks[] = 'Rules deduplicated and sorted';
$GLOBALS['cookie_options'][Cookie_Policy::OPTION] = ['member_tier', 'private.session_*'];
$GLOBALS['cookie_extension'] = ['extra_private'];
foreach (['member_tier=gold', 'private.session_123=secret', 'private_session_123=secret', 'extra_private=1', 'wordpress_logged_in_qa=1'] as $header) {
    if (Cookie_Policy::public_header($header, Cookie_Policy::rules())) { throw new RuntimeException('Custom/builtin rule missed: ' . $header); }
    $checks[] = 'Custom and mandatory builtin rule applied';
}
unset($GLOBALS['cookie_options'][Cookie_Policy::OPTION], $GLOBALS['cookie_extension']);
if (!Cookie_Policy::public_header('member_tier=gold', Cookie_Policy::rules())) { throw new RuntimeException('Rules leaked after reset.'); }
$checks[] = 'Reset removes only custom rules';
echo json_encode(['passed' => count($checks), 'checks' => $checks], JSON_THROW_ON_ERROR) . PHP_EOL;
