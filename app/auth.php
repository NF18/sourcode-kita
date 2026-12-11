<?php
require_once __DIR__ . '/helpers.php';
function attempt_login(string $email, string $password): bool {
    $s=db()->prepare('SELECT id,name,email,password_hash,role,status FROM users WHERE email=? LIMIT 1');
    $s->execute([$email]); $u=$s->fetch();
    if (!$u || $u['status']!=='active' || !password_verify($password,$u['password_hash'])) return false;
    session_regenerate_id(true);
    $_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
    log_activity('login','Pengguna berhasil login');
    return true;
}
function logout_user(): void {
    if (current_user()) log_activity('logout','Pengguna logout');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}
