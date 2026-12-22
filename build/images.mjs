// Writes resized WebP copies next to each photo: hero-1.jpg -> hero-1-480.webp, hero-1-960.webp ...
// includes/assets.php turns whatever sizes exist into a srcset. Run after adding or replacing a photo.
import { readdir, stat } from 'node:fs/promises';
import path from 'node:path';
import sharp from 'sharp';

const jobs = [
  ['assets/hero', /^hero-\d+\.jpg$/, [480, 960, 1600]],
  ['assets/hero', /^su-emblem\.png$/, [192, 400]],
  ['assets/img', /^su-hackathon-logo\.png$/, [96, 192]],
  ['assets/img/about', /\.jpg$/, [320, 640]],
  ['assets/img/gallery_2026', /\.jpg$/, [400, 800, 1400]],
  ['assets/img/winners', /\.jpg$/, [400, 800, 1400]],
];

for (const [dir, match, widths] of jobs) {
  for (const file of (await readdir(dir)).filter((name) => match.test(name))) {
    const source = path.join(dir, file);
    const { width } = await sharp(source).metadata();
    await Promise.all(widths.filter((w) => w <= width).map(async (w) => {
      const output = source.replace(/\.\w+$/, `-${w}.webp`);
      await sharp(source).resize({ width: w }).webp({ quality: w <= 480 ? 72 : 74, effort: 6 }).toFile(output);
      console.log(output, Math.round((await stat(output)).size / 1024) + ' KB');
    }));
  }
}

await sharp('assets/img/su-hackathon-logo.png').resize(64, 64, { fit: 'contain', background: '#0000' }).png({ palette: true }).toFile('assets/img/favicon.png');
