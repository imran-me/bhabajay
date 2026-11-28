-- Cartoon episodes unlock: episode 1 free, others locked, max 2 unlocks per Dhaka day (enforced in public/api/unlock.php).
-- Run once on the live DB, then run database/seed/04-videos.sql (regenerate with scripts/videos-build.mjs when episodes are added).
CREATE TABLE IF NOT EXISTS bj_videos (
  slug    VARCHAR(80)  NOT NULL PRIMARY KEY,
  number  SMALLINT UNSIGNED NOT NULL,
  title   VARCHAR(200) NOT NULL,
  seconds SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  poster  VARCHAR(200) NOT NULL DEFAULT '',
  free    TINYINT(1)   NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- bj_series.sort_order (card/series ordering, branch fix-order); skip if the column already exists
ALTER TABLE bj_series ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER launched_at;
