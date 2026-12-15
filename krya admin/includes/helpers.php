<?php
// ---------- umum ----------
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function rp($n)
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}
function num($n)
{
    return number_format((float)$n, 0, ',', '.');
}
function json_out($arr, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

$GLOBALS['BLN'] = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$GLOBALS['BLN_F'] = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$GLOBALS['HARI'] = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function tgl($dt, $mode = 'd')
{
    if (!$dt) return '-';
    $t = is_numeric($dt) ? (int)$dt : strtotime($dt);
    $j = (int)date('j', $t);
    $n = (int)date('n', $t);
    $y = date('Y', $t);
    $hm = date('H:i', $t);
    $b = $GLOBALS['BLN'][$n];
    $bf = $GLOBALS['BLN_F'][$n];
    switch ($mode) {
        case 'dt':   return $j . ' ' . $b . ' ' . $y . ', ' . $hm;
        case 'dot':  return $j . ' ' . $b . ' ' . $y . ' · ' . $hm . ' WIB';
        case 'wib':  return $hm . ' WIB';
        case 'full': return $j . ' ' . $bf . ' ' . $y;
        case 'long': return $GLOBALS['HARI'][(int)date('w', $t)] . ', ' . $j . ' ' . $bf . ' ' . $y;
        case 'dmy':  return date('d/m/Y', $t);
        case 'bulan': return $b . ' ' . $y;
        default:     return $j . ' ' . $b . ' ' . $y;
    }
}
function hari_lalu($dt)
{
    if (!$dt) return '-';
    $d = (int)floor((time() - strtotime($dt)) / 86400);
    return $d <= 0 ? 'hari ini' : $d . ' hari lalu';
}
function initials($n)
{
    $p = preg_split('/\s+/', trim($n));
    $a = isset($p[0]) ? $p[0] : '';
    $one = function ($s, $i) {
        preg_match_all('/./u', $s, $m);
        return isset($m[0][$i]) ? strtoupper($m[0][$i]) : '';
    };
    $r = $one($a, 0);
    if (count($p) > 1) $r .= $one($p[1], 0);
    else $r .= $one($a, 1);
    return $r;
}
function av($seed)
{
    return 'av' . (abs(crc32((string)$seed)) % 6);
}
function pct($a, $b, $dec = 1)
{
    return $b > 0 ? number_format($a / $b * 100, $dec, '.', '') : '0';
}
function trend($cur, $prev)
{
    if ($prev <= 0) return $cur > 0 ? '+100%' : '0%';
    $d = (int)round(($cur - $prev) / $prev * 100);
    return ($d >= 0 ? '+' : '') . $d . '%';
}
function trend_cls($t)
{
    return strpos($t, '-') === 0 ? 'neg' : 'pos';
}

// ---------- ikon (lucide, inline SVG) ----------
function ic($name, $cls = '')
{
    static $c = [];
    if (!isset($c[$name])) {
        $f = __DIR__ . '/../assets/icons/' . $name . '.svg';
        $s = is_file($f) ? file_get_contents($f) : '';
        $s = preg_replace('/<!--.*?-->/s', '', $s);
        $s = preg_replace('/\s(width|height)="[^"]*"/', '', $s, 2);
        $s = preg_replace('/\sclass="[^"]*"/', '', $s, 1);
        $c[$name] = trim(str_replace('<svg', '<svg class="ic"', $s));
    }
    return $cls ? str_replace('class="ic"', 'class="ic ' . e($cls) . '"', $c[$name]) : $c[$name];
}
function ic_map($names)
{
    $m = [];
    foreach ($names as $n) $m[$n] = ic($n);
    return $m;
}

// ---------- URL & pagination ----------
function qs($over = [])
{
    $q = array_merge($_GET, $over);
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null) unset($q[$k]);
    }
    return '?' . http_build_query($q);
}
function pager($page, $pages, $style = 'icons', $key = 'page')
{
    $pages = max(1, $pages);
    $set = [1, 2, 3, $pages, $page - 1, $page, $page + 1];
    $set = array_unique(array_filter($set, function ($x) use ($pages) {
        return $x >= 1 && $x <= $pages;
    }));
    sort($set);
    $h = '<div class="pager pager-' . $style . '">';
    $prevU = $page > 1 ? qs([$key => $page - 1]) : '';
    $nextU = $page < $pages ? qs([$key => $page + 1]) : '';
    if ($style === 'text') {
        $h .= $prevU ? '<a class="pg-t" href="' . e($prevU) . '">Sebelumnya</a>' : '<span class="pg-t dis">Sebelumnya</span>';
    } else {
        $h .= $prevU ? '<a class="pg" href="' . e($prevU) . '">' . ic('chevron-left') . '</a>' : '<span class="pg dis">' . ic('chevron-left') . '</span>';
    }
    $last = 0;
    foreach ($set as $p) {
        if ($last && $p - $last > 1) $h .= '<span class="pg gap">…</span>';
        $h .= $p == $page ? '<span class="pg on">' . $p . '</span>' : '<a class="pg" href="' . e(qs([$key => $p])) . '">' . $p . '</a>';
        $last = $p;
    }
    if ($style === 'text') {
        $h .= $nextU ? '<a class="pg-t" href="' . e($nextU) . '">Selanjutnya</a>' : '<span class="pg-t dis">Selanjutnya</span>';
    } else {
        $h .= $nextU ? '<a class="pg" href="' . e($nextU) . '">' . ic('chevron-right') . '</a>' : '<span class="pg dis">' . ic('chevron-right') . '</span>';
    }
    return $h . '</div>';
}

// ---------- CSRF & flash ----------
function csrf()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_ok()
{
    $t = isset($_POST['csrf']) ? $_POST['csrf'] : (isset($_SERVER['HTTP_X_CSRF']) ? $_SERVER['HTTP_X_CSRF'] : '');
    return $t !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function need_post()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
        json_out(['ok' => false, 'msg' => 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.'], 400);
    }
}
function flash_set($k, $v)
{
    $_SESSION['flash'][$k] = $v;
}
function flash_get($k)
{
    $v = isset($_SESSION['flash'][$k]) ? $_SESSION['flash'][$k] : null;
    unset($_SESSION['flash'][$k]);
    return $v;
}

// ---------- log aktivitas (muncul di Dashboard & lonceng notifikasi) ----------
function log_aktivitas($teks)
{
    db_insert("INSERT INTO aktivitas (teks, waktu) VALUES (?, ?)", [$teks, date('Y-m-d H:i:s')]);
}
function akt_html($teks)
{
    return preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', e($teks));
}
