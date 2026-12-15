<?php
function is_logged_in()
{
    return !empty($_SESSION['admin_id']);
}
function admin()
{
    static $a = null;
    if ($a === null && !empty($_SESSION['admin_id'])) {
        $a = db_row("SELECT * FROM admins WHERE id=? AND status='Aktif'", [(int)$_SESSION['admin_id']]);
    }
    return $a;
}
function login_admin($a, $remember = false)
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$a['id'];
    unset($_SESSION['fail'], $_SESSION['lock_until']);
    if ($remember) {
        $tok = bin2hex(random_bytes(32));
        db_exec("UPDATE admins SET remember_token=?, remember_expires=? WHERE id=?",
            [hash('sha256', $tok), date('Y-m-d H:i:s', time() + 30 * 86400), (int)$a['id']]);
        setcookie('krya_remember', $a['id'] . ':' . $tok, time() + 30 * 86400, '/', '', false, true);
    }
}
function try_remember()
{
    if (is_logged_in() || empty($_COOKIE['krya_remember'])) return;
    $p = explode(':', $_COOKIE['krya_remember'], 2);
    if (count($p) !== 2) return;
    $a = db_row("SELECT * FROM admins WHERE id=? AND status='Aktif' AND remember_token=? AND remember_expires > ?",
        [(int)$p[0], hash('sha256', $p[1]), date('Y-m-d H:i:s')]);
    if ($a) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$a['id'];
    }
}
function logout_admin()
{
    if (is_logged_in()) db_exec("UPDATE admins SET remember_token=NULL, remember_expires=NULL WHERE id=?", [(int)$_SESSION['admin_id']]);
    setcookie('krya_remember', '', time() - 3600, '/');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
function require_login($json = false)
{
    try_remember();
    if (!is_logged_in() || !admin()) {
        if ($json) json_out(['ok' => false, 'msg' => 'Sesi berakhir, silakan login kembali.', 'redirect' => 'login.php'], 401);
        header('Location: login.php');
        exit;
    }
}
function strong_password($p)
{
    return strlen($p) >= 8 && preg_match('/[A-Z]/', $p) && preg_match('/[0-9]/', $p) && preg_match('/[^A-Za-z0-9]/', $p);
}
