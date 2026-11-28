// Adds the cartoon episodes + kids stories to src/data/videos.json and writes the bj_videos SQL.
// usage: node scripts/videos-build.mjs <encoded.csv>   (slug,seconds,mb per line, from the media encode)
// Episode 1 (both parts) is free; every other cartoon episode is locked (no src in the JSON: the API serves it after /api/unlock.php).
import fs from 'node:fs';
const csv = fs.readFileSync(process.argv[2], 'utf8').trim().split(/\r?\n/).filter((l) => /^[a-z0-9-]+,\d+,/.test(l)).map((l) => l.split(','));
const T = {
  ep04: 'নিজেকে কাতুকুতু দেওয়া যায় না কেন?', ep05: 'বৃষ্টির প্রথম গন্ধ', ep06: 'বিদ্যুৎ আগে, গুড়গুড় পরে', ep07: 'জোনাকির আলো ঠান্ডা কেন?',
  ep08: 'আকাশ নীল, সূর্যাস্ত লাল কেন?', ep09: 'পেঁয়াজ কাটলে কাঁদি কেন?', ep10: 'জ্বর কেন আসে?', ep11: 'বিড়াল সবসময় পায়ে ভর দিয়ে নামে কেন?',
  ep12: 'আমরা স্বপ্ন দেখি কেন?', ep13: 'বিজ্ঞানীরা জানেন কীভাবে?', ep14: 'জড়িয়ে ধরলে ভালো লাগে কেন?', ep15: 'শূন্য না থাকলে কী হতো?',
  ep16: 'গভীর সমুদ্রে আলো জ্বলে কার?', ep17: 'পুকুর চোর (এক ফোঁটা পানির ভ্রমণ)', ep18: 'রিকশার বাঘ চোখ মারে!', ep19: '১০০ বছর পর ঢাকা কেমন হবে?',
  'kids-ep01': 'ভাবুর গল্প: বটগাছের ভূত', 'kids-ep02': 'ভাবুর গল্প: হারানো ঘুড়ি', 'kids-ep03': 'ভাবুর গল্প: কাঁঠালের ভূত',
};
const bnd = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
const f = new URL('../src/data/videos.json', import.meta.url);
let vids = JSON.parse(fs.readFileSync(f, 'utf8')).filter((v) => !(v.slug in T));
for (const v of vids) { const m = /^ep(\d\d)-/.exec(v.slug); if (m) { v.number = +m[1]; v.free = +m[1] === 1; } }
const add = [];
for (const [slug, sec, mb] of csv) {
  if (!(slug in T) || +sec < 5) continue;
  const m = /^ep(\d\d)$/.exec(slug);
  add.push(m
    ? { slug, title: `পর্ব ${bnd(+m[1])}: ${T[slug]}`, category: 'cartoon', number: +m[1], free: false, poster: `/media/video/${slug}.webp`, seconds: +sec, mb: +mb }
    : { slug, title: T[slug], category: 'story', poster: `/media/video/${slug}.webp`, src: `/media/video/${slug}.mp4`, seconds: +sec, mb: +mb });
}
const cartoon = [...vids.filter((v) => v.category === 'cartoon'), ...add.filter((v) => v.category === 'cartoon')].sort((a, b) => a.number - b.number || a.slug.localeCompare(b.slug));
const rest = [...vids.filter((v) => v.category !== 'cartoon'), ...add.filter((v) => v.category !== 'cartoon')];
const out = [...cartoon, ...rest].map((v) => {
  if (v.category === 'cartoon' && v.free === false) { const { src, ...r } = v; return { ...r, locked: true }; }
  return v;
});
fs.writeFileSync(f, JSON.stringify(out, null, 1) + '\n');
const q = (s) => "'" + String(s).replaceAll("'", "''") + "'"; // titles contain no backslashes
const rows = out.filter((v) => v.category === 'cartoon').map((v) => `(${q(v.slug)},${v.number},${q(v.title)},${v.seconds},${q(v.poster)},${v.free ? 1 : 0})`);
fs.writeFileSync(new URL('../database/seed/04-videos.sql', import.meta.url),
  `SET NAMES utf8mb4;\nDELETE FROM bj_videos;\nINSERT INTO bj_videos (slug,number,title,seconds,poster,free) VALUES\n${rows.join(',\n')};\n`);
console.log(out.length, 'videos;', rows.length, 'cartoon rows');
