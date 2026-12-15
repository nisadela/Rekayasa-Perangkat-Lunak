<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
$d = chart_data((int)($_GET['range'] ?? 7));
json_out(['ok' => true, 'labels' => $d['labels'], 'values' => $d['values']]);
