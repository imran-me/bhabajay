<?php
// Streams a locked cartoon episode only to a visitor who has unlocked it (or if it is free).
// GET /api/stream.php?v=<slug>  (supports Range for seeking). Files live in <docroot>/media/vault/<slug>.mp4,
// which must NOT be web-readable (media/vault/.htaccess: "Require all denied").
declare(strict_types=1);
require __DIR__ . '/_content.php';
require __DIR__ . '/_unlock.php';
header('Cache-Control: private, no-store');
$slug = bj_slug($_GET['v'] ?? '');
if ($slug === '') bj_fail('invalid');
try {
  $rows = bj_query('SELECT slug, free FROM bj_videos WHERE slug = ?', [$slug]);
} catch (PDOException $e) {
  if (bj_missing_schema($e)) bj_fail('not_ready', 503);
  throw $e;
}
if (!$rows) bj_fail('not_found', 404);
$o = bj_unlock_owner(false);
if (!$rows[0]['free'] && !in_array($slug, bj_unlocked($o, BJ_EPISODE_SERIES), true)) {
  bj_out(['error' => 'locked', 'message' => 'এই পর্বটা আগে খুলতে হবে'], 403);
}
$file = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/media/vault/' . $slug . '.mp4';
if (!is_file($file)) $file = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/media/video/' . $slug . '.mp4';
if (!is_file($file)) bj_fail('not_found', 404);
$size = filesize($file);
$start = 0; $end = $size - 1;
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
  if ($m[1] !== '') { $start = (int)$m[1]; if ($m[2] !== '') $end = min($end, (int)$m[2]); }
  elseif ($m[2] !== '') { $start = max(0, $size - (int)$m[2]); }
  if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
  http_response_code(206);
  header("Content-Range: bytes $start-$end/$size");
}
header('Content-Type: video/mp4');
header('Accept-Ranges: bytes');
header('Content-Length: ' . ($end - $start + 1));
$fh = fopen($file, 'rb');
fseek($fh, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fh)) { $chunk = fread($fh, min(65536, $left)); echo $chunk; $left -= strlen($chunk); flush(); }
fclose($fh);
