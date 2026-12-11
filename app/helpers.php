<?php
require_once dirname(__DIR__) . '/config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
function e(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function url(string $path=''): string { return rtrim(BASE_URL,'/') . '/' . ltrim($path,'/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function money($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void { if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Token keamanan tidak valid. Muat ulang halaman.'); } }
function current_user(): ?array {
    static $loaded = false;
    static $user = null;
    if ($loaded) return $user;
    $loaded = true;

    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser) || !isset($sessionUser['id']) || !ctype_digit((string)$sessionUser['id'])) {
        unset($_SESSION['user']);
        return null;
    }

    $s = db()->prepare("SELECT id,name,email,role,status FROM users WHERE id=? LIMIT 1");
    $s->execute([(int)$sessionUser['id']]);
    $account = $s->fetch();
    if (!$account || $account['status'] !== 'active') {
        unset($_SESSION['user']);
        return null;
    }

    $user = [
        'id' => $account['id'],
        'name' => $account['name'],
        'email' => $account['email'],
        'role' => $account['role'],
    ];
    $_SESSION['user'] = $user;
    return $user;
}
function require_login(): void { if (!current_user()) redirect('login.php'); }
function require_role(array $roles): void {
    $user = current_user();
    if (!$user) redirect('login.php');
    if (!in_array($user['role'], $roles, true)) { http_response_code(403); exit('Akses ditolak.'); }
}
function log_activity(string $action, string $description=''): void {
    if (!current_user()) return;
    $s=db()->prepare('INSERT INTO activity_logs(user_id,action,description,ip_address) VALUES(?,?,?,?)');
    $s->execute([current_user()['id'],$action,$description,$_SERVER['REMOTE_ADDR'] ?? null]);
}
function flash(string $message): void { $_SESSION['flash']=$message; }
function get_flash(): ?string { $m=$_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m; }
