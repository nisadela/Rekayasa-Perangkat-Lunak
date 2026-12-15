<?php
require __DIR__ . '/../includes/init.php';
require_login(true);
need_post();
db_exec("UPDATE admins SET notif_seen_at=? WHERE id=?", [date('Y-m-d H:i:s'), (int)admin()['id']]);
json_out(['ok' => true]);
