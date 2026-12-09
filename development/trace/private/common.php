<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
const TRACE_PRIVATE = __DIR__;
const TRACE_DATA = '/var/lib/addeva-trace';
function trace_config(): array {
    $file = TRACE_PRIVATE . '/config.php';
    return is_file($file) ? (require $file) : [];
}
function trace_headers(): void {
    header('Cache-Control: private, no-store, max-age=0');
    header('X-LiteSpeed-Cache-Control: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
}
function trace_require_host(string $host): void {
    if (strtolower($_SERVER['HTTP_HOST'] ?? '') !== $host || !in_array(strtolower((string)($_SERVER['HTTPS'] ?? '')), ['on','1'], true)) {
        http_response_code(404); exit('Not found');
    }
}
function trace_auth(array $config): void {
    if (empty($config['admin_user']) || empty($config['password_hash'])) { http_response_code(503); exit('TRACE is not configured.'); }
    $ok = hash_equals((string)$config['admin_user'], (string)($_SERVER['PHP_AUTH_USER'] ?? '')) && password_verify((string)($_SERVER['PHP_AUTH_PW'] ?? ''), (string)$config['password_hash']);
    if (!$ok) { header('WWW-Authenticate: Basic realm="ADDEVA TRACE"'); http_response_code(401); exit('Authentication required.'); }
}
function trace_db(bool $readonly = false): PDO {
    $file = TRACE_DATA . '/trace.sqlite';
    if ($readonly && !is_file($file)) throw new RuntimeException('Database missing');
    $options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
    if ($readonly) $options[PDO::SQLITE_ATTR_OPEN_FLAGS] = PDO::SQLITE_OPEN_READONLY;
    $db = new PDO('sqlite:' . $file, null, null, $options);
    $db->exec('PRAGMA busy_timeout=1500');
    if ($readonly) $db->exec('PRAGMA query_only=ON');
    return $db;
}
function trace_bounds(string $day): array {
    $start = (new DateTimeImmutable($day . ' 00:00:00'))->getTimestamp() * 1000;
    return [$start, $start + 86400000];
}
function trace_query(PDO $db, string $sql, array $args=[]): array { $stmt=$db->prepare($sql);$stmt->execute($args);return $stmt->fetchAll(); }
function trace_e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function trace_clock(int $ms): string { return date('H:i:s', intdiv($ms,1000)); }
function trace_label(string $kind): string { return ['page_view'=>'ページ閲覧','view_item'=>'商品閲覧','amazon_click'=>'Amazon遷移','contact_success'=>'問い合わせ送信成功'][$kind] ?? $kind; }
function trace_path(string $url): string {
    // Only public page paths; discard all query strings, fragments and unrecognized values.
    $path = explode('?', explode('#', $url, 2)[0], 2)[0];
    if ($path === '/index.html') $path = '/';
    if ($path === '/contents/index.html') $path = '/contents/';
    if ($path === '/product/urbanflex/index.html') $path = '/product/urbanflex/';
    if ($path === '/product/bsc20/index.html') $path = '/product/bsc20/';
    if ($path === '/' || in_array($path, ['/company.html', '/support-guide.html', '/quality-support.html', '/b2b.html', '/faq.html', '/development-program.html', '/contact.html', '/contact_thanks.html', '/privacy-policy.html', '/terms.html', '/story.html', '/policies.html'], true)) return $path;
    if (strlen($path) <= 180 && preg_match('~^/(?:contents|product)/(?:[a-z0-9_-]+/)*(?:[a-z0-9_-]+\\.html)?$~D', $path)) return $path;
    return '';
}
function trace_item(mixed $value): string { return is_string($value) && preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$value) ? $value : ''; }
