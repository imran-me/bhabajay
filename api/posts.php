<?php
/**
 * GET /api/posts.php?series=<slug>[&limit=24&offset=0]  -> list (published up to today, Dhaka time)
 * GET /api/posts.php?series=<slug>&slug=<post>           -> one post
 * GET /api/posts.php?limit=12                            -> latest across series
 * GET /api/posts.php?ongoing=1&limit=8                  -> running series, most recently updated first: each one's latest card + `number` (episode no.)
 * GET /api/posts.php?limit=6                             -> newest cards across series ("today new" row)
 * GET /api/posts.php?featured=1&limit=12                 -> first card of each series, newest series' cards, shown in series order
 */
declare(strict_types=1);
require __DIR__ . '/_content.php';
require __DIR__ . '/_unlock.php';

bj_run(function () {
    $series = bj_param('series');
    $slug = bj_param('slug');
    $limit = max(1, min(60, (int)($_GET['limit'] ?? 24)));
    $offset = max(0, min(5000, (int)($_GET['offset'] ?? 0)));
    $today = bj_cutoff();
    $cols = 'slug, series_slug AS seriesSlug, kind AS format, title, hook, body, sources, images, image_credits AS imageCredits,
             topic, doodle, bg, read_minutes AS readMinutes, DATE_FORMAT(published_at, "%Y-%m-%d") AS publishedAt';
    $json = ['body', 'sources', 'images', 'imageCredits'];

    if ($series && $slug) {
        $rows = bj_decode(bj_query("SELECT $cols FROM bj_posts WHERE series_slug = ? AND slug = ? AND published_at <= ? AND hidden = 0", [$series, $slug, $today]), $json);
        if (!$rows) bj_json(['error' => 'not found'], 60, 404);
        bj_json(bj_apply_locks($rows, 'post')[0], 600);
    }
    if (!$series && isset($_GET['ongoing'])) {
        $rows = bj_query("SELECT $cols, cnt AS number FROM (SELECT p.*, ROW_NUMBER() OVER (PARTITION BY p.series_slug ORDER BY p.published_at DESC, p.id DESC) AS rn,
                          COUNT(*) OVER (PARTITION BY p.series_slug) AS cnt FROM bj_posts p WHERE p.published_at <= ? AND p.hidden = 0) x
                          WHERE rn = 1 ORDER BY published_at DESC, id DESC LIMIT $limit", [$today]);
        foreach ($rows as &$r) $r['number'] = (int)$r['number'];
        unset($r);
        bj_json(['total' => count($rows), 'items' => bj_apply_locks(bj_decode($rows, $json), 'post')], 600);
    }
    if (!$series && isset($_GET['featured'])) {
        // one post per series (its first card), so the home grid shows the whole range
        // newest $limit series (by series order), listed ascending (1,2,3...). sort_order is the project number;
        // falls back to launch date on a database that predates the column.
        $featured = function (string $ord) use ($cols, $limit, $today) {
            $inner = "SELECT p.*, ROW_NUMBER() OVER (PARTITION BY p.series_slug ORDER BY p.published_at ASC, p.id ASC) AS rn, (SELECT $ord FROM bj_series s WHERE s.slug = p.series_slug) AS so
                      FROM bj_posts p WHERE p.published_at <= ? AND p.hidden = 0 AND JSON_LENGTH(p.images) > 0";
            return bj_query("SELECT * FROM (SELECT $cols, so FROM ($inner) x WHERE rn = 1 ORDER BY so DESC, seriesSlug DESC LIMIT $limit) t ORDER BY so ASC, seriesSlug ASC", [$today]);
        };
        try { $rows = $featured('s.sort_order'); } catch (PDOException $e) { $rows = $featured('s.launched_at'); }
        foreach ($rows as &$r) unset($r['so']);
        unset($r);
        bj_json(['total' => count($rows), 'items' => bj_apply_locks(bj_decode($rows, $json), 'post')], 600);
    }
    if ($series) {
        $rows = bj_query("SELECT $cols FROM bj_posts WHERE series_slug = ? AND published_at <= ? AND hidden = 0 ORDER BY published_at ASC, id ASC LIMIT $limit OFFSET $offset", [$series, $today]);
        $total = (int)(bj_query('SELECT COUNT(*) AS n FROM bj_posts WHERE series_slug = ? AND published_at <= ? AND hidden = 0', [$series, $today])[0]['n'] ?? 0);
    } else {
        $rows = bj_query("SELECT $cols FROM bj_posts WHERE published_at <= ? AND hidden = 0 ORDER BY published_at DESC, id DESC LIMIT $limit OFFSET $offset", [$today]);
        $total = (int)(bj_query('SELECT COUNT(*) AS n FROM bj_posts WHERE published_at <= ? AND hidden = 0', [$today])[0]['n'] ?? 0);
    }
    if ($series) foreach ($rows as $i => &$r) $r['number'] = $offset + $i + 1; // card number in the series (1,2,3...)
    unset($r);
    bj_json(['total' => $total, 'items' => bj_apply_locks(bj_decode($rows, $json), 'post')], 300);
});
