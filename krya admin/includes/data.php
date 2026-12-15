<?php
// Tanggal acuan = transaksi terbaru di database (supaya periode default selalu berisi data)
function ref_dt()
{
    static $r = null;
    if ($r === null) $r = db_val("SELECT MAX(tanggal) FROM transaksi") ?: date('Y-m-d H:i:s');
    return $r;
}
function month_range($dt)
{
    $t = strtotime($dt);
    return [date('Y-m-01', $t), date('Y-m-t', $t)];
}
function valid_date($s)
{
    if (!is_string($s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) return '';
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : '';
}
function get_range()
{
    list($d0, $d1) = month_range(ref_dt());
    $dari = valid_date(isset($_GET['dari']) ? $_GET['dari'] : '') ?: $d0;
    $sampai = valid_date(isset($_GET['sampai']) ? $_GET['sampai'] : '') ?: $d1;
    if ($dari > $sampai) {
        $x = $dari; $dari = $sampai; $sampai = $x;
    }
    return [$dari, $sampai];
}
function range_prev($dari, $sampai)
{
    $len = (int)floor((strtotime($sampai) - strtotime($dari)) / 86400) + 1;
    $ps = date('Y-m-d', strtotime($dari . ' -1 day'));
    $pd = date('Y-m-d', strtotime($ps . ' -' . ($len - 1) . ' day'));
    return [$pd, $ps];
}
function count_pending()
{
    static $n = null;
    if ($n === null) $n = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE status='menunggu'");
    return $n;
}

// ---------- label status transaksi ----------
function trx_label($s, $ctx = 'laporan')
{
    $maps = [
        'laporan' => ['berhasil' => 'Berhasil', 'menunggu' => 'Menunggu', 'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan'],
        'verif'   => ['berhasil' => 'Terverifikasi', 'menunggu' => 'Menunggu', 'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan'],
        'dash'    => ['berhasil' => 'Berhasil', 'menunggu' => 'Pending', 'gagal' => 'Ditolak', 'dibatalkan' => 'Ditolak'],
    ];
    return $maps[$ctx][$s];
}
function status_pill($s, $ctx = 'laporan')
{
    $cls = ['berhasil' => 'ok', 'menunggu' => 'warn', 'gagal' => 'bad', 'dibatalkan' => 'bad'][$s];
    $pre = ($ctx === 'verif' && $s === 'berhasil') ? ic('check') : '<i></i>';
    return '<span class="pill pill-' . $cls . '">' . $pre . e(trx_label($s, $ctx)) . '</span>';
}

// ---------- grafik harian (transaksi berhasil) ----------
function chart_data($range)
{
    $range = in_array((int)$range, [7, 14, 30], true) ? (int)$range : 7;
    $end = strtotime(date('Y-m-d', strtotime(ref_dt())));
    $labels = [];
    $vals = [];
    $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    for ($i = $range - 1; $i >= 0; $i--) {
        $t = strtotime("-$i day", $end);
        $labels[] = $range === 7 ? $hari[(int)date('w', $t)] : date('j/n', $t);
        $vals[] = (int)db_val("SELECT COUNT(*) FROM transaksi WHERE status='berhasil' AND tanggal BETWEEN ? AND ?",
            [date('Y-m-d', $t) . ' 00:00:00', date('Y-m-d', $t) . ' 23:59:59']);
    }
    return ['labels' => $labels, 'values' => $vals];
}

// ---------- modal Detail Pembayaran ----------
function payment_modal_html($t, $ro = false)
{
    $s = $t['status'];
    $cfg = [
        'gagal'      => ['bad', 'x', 'Pembayaran Gagal', 'Pembayaran tidak berhasil atau melewati batas waktu.'],
        'menunggu'   => ['warn', 'clock', 'Menunggu Konfirmasi', 'Pembayaran sedang diproses oleh Payment Gateway. Mohon tunggu beberapa saat lagi.'],
        'berhasil'   => ['ok', 'check', 'Pembayaran Berhasil', 'Pembayaran telah dikonfirmasi oleh Payment Gateway.'],
        'dibatalkan' => ['bad', 'ban', 'Transaksi Dibatalkan', 'Pesanan dibatalkan sebelum pembayaran selesai.'],
    ][$s];
    $h = '<div class="pay" data-id="' . (int)$t['id'] . '" data-status="' . e($s) . '">';
    $h .= '<div class="pay-h"><span class="pay-ic">' . ic('file-text') . '</span><b>Detail Pembayaran</b><button class="x" data-close aria-label="Tutup">' . ic('x') . '</button></div>';
    $h .= '<div class="pay-banner b-' . $cfg[0] . '"><span class="pb-ic">' . ic($cfg[1]) . '</span><div><b>' . e($cfg[2]) . '</b><p>' . e($cfg[3]) . '</p></div></div>';
    $h .= '<div class="pay-box"><h4>Informasi Transaksi</h4><dl>';
    $rows = [
        ['ID Transaksi', e($t['trx_kode'])], ['ID Pesanan', '#' . e($t['order_kode'])], ['Customer', e($t['pelanggan_nama'])],
        ['Tanggal Pembayaran', e(tgl($t['tanggal'], 'dot'))], ['Metode Pembayaran', e($t['metode'])], ['Nominal', '<b>' . rp($t['nominal']) . '</b>'],
    ];
    foreach ($rows as $r) $h .= '<div><dt>' . $r[0] . '</dt><dd>' . $r[1] . '</dd></div>';
    $h .= '</dl><hr><h4>Detail Status</h4><dl>';
    $h .= '<div><dt>Status</dt><dd>' . status_pill($s, 'laporan') . '</dd></div>';
    if ($s === 'gagal') $h .= '<div><dt>Alasan</dt><dd>' . e($t['alasan'] ?: 'Customer belum menyelesaikan pembayaran. Silahkan buat QRIS baru untuk melanjutkan transaksi.') . '</dd></div>';
    if ($s === 'dibatalkan') $h .= '<div><dt>Alasan</dt><dd>' . e($t['alasan'] ?: 'Dibatalkan oleh pelanggan.') . '</dd></div>';
    if ($s === 'menunggu') $h .= '<div><dt>Estimasi Update</dt><dd>Beberapa menit lagi</dd></div>';
    if ($s === 'berhasil') $h .= '<div><dt>Waktu Konfirmasi</dt><dd>' . e(tgl($t['konfirmasi_at'] ?: $t['tanggal'], 'dot')) . '</dd></div>';
    $h .= '<div><dt>Referensi Pembayaran</dt><dd>' . e($t['referensi']) . '</dd></div></dl></div>';
    if ($s === 'gagal' && !$ro) {
        $h .= '<button class="btn btn-soft btn-block" data-qris="' . (int)$t['id'] . '">' . ic('qr-code') . ' Kirimkan QRIS Baru</button>';
    } elseif ($s === 'menunggu') {
        $h .= '<div class="pay-note">' . ic('info') . '<span>Status akan diperbarui secara otomatis setelah pembayaran terdeteksi.</span></div>';
    } elseif ($s === 'berhasil') {
        $h .= '<button class="btn btn-soft btn-block" data-close>Selesai</button>';
    } else {
        $h .= '<button class="btn btn-soft btn-block" data-close>Tutup</button>';
    }
    return $h . '</div>';
}

// ---------- filter Laporan Artis ----------
function artis_filter($dari, $sampai, $kat, $st, &$p)
{
    $p = [$dari . ' 00:00:00', $sampai . ' 23:59:59'];
    $w = "u.role='Artist' AND a.updated_at BETWEEN ? AND ?";
    if ($kat !== '') { $w .= " AND a.kategori=?"; $p[] = $kat; }
    if ($st !== '') { $w .= " AND a.status=?"; $p[] = $st; }
    return $w;
}
function artis_status_pill($s)
{
    $cls = ['Aktif' => 'ok', 'Pending' => 'warn', 'Suspended' => 'bad'][$s];
    return '<span class="pill pill-' . $cls . '"><i></i>' . e($s) . '</span>';
}
