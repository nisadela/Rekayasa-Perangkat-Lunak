<?php
require_once __DIR__ . '/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $DB = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $DB->set_charset('utf8mb4');
} catch (Throwable $ex) {
    http_response_code(500);
    $msg = htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><title>KRYA Admin - Database</title>'
       . '<body style="font-family:system-ui,sans-serif;background:#f3f3fd;display:grid;place-items:center;min-height:100vh;margin:0">'
       . '<div style="background:#fff;border-radius:16px;padding:32px;max-width:520px;box-shadow:0 10px 40px rgba(90,63,232,.12)">'
       . '<h2 style="margin:0 0 8px;color:#1b1b3b">Database belum siap</h2>'
       . '<p style="color:#7b809c;line-height:1.6">Pastikan <b>Apache</b> dan <b>MySQL</b> di XAMPP sudah Start, lalu buka '
       . '<a href="setup.php" style="color:#5a3fe8;font-weight:700">setup.php</a> untuk memasang database otomatis '
       . '(atau import <code>database/krya_admin.sql</code> lewat phpMyAdmin).</p>'
       . '<p style="color:#b0b4c8;font-size:12px">Detail: ' . $msg . '</p></div></body>';
    exit;
}

function db_run($sql, $params = [])
{
    global $DB;
    $st = $DB->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}
function db_all($sql, $params = [])
{
    $st = db_run($sql, $params);
    $r = $st->get_result();
    $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}
function db_row($sql, $params = [])
{
    $rows = db_all($sql, $params);
    return $rows ? $rows[0] : null;
}
function db_val($sql, $params = [])
{
    $row = db_row($sql, $params);
    return $row ? array_values($row)[0] : null;
}
function db_exec($sql, $params = [])
{
    $st = db_run($sql, $params);
    $n = $st->affected_rows;
    $st->close();
    return $n;
}
function db_insert($sql, $params = [])
{
    global $DB;
    $st = db_run($sql, $params);
    $id = $DB->insert_id;
    $st->close();
    return $id;
}
