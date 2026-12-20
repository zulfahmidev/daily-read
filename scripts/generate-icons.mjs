// Generates PWA / favicon PNGs from public/logo.svg.  Run: node scripts/generate-icons.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import sharp from 'sharp';

const logo = readFileSync('public/logo.svg', 'utf8');

// Maskable: full-bleed gradient, glyph shrunk into the 80% safe zone.
const maskable = logo
    .replace('rx="116"', 'rx="0"')
    .replace(/<g fill="#FFFFFF">/, '<g transform="translate(256 256) scale(0.78) translate(-256 -256)"><g fill="#FFFFFF">')
    .replace(/(<path d="M256 304v104"[^>]*\/>)/, '$1</g>');

const targets = [
    ['public/icons/icon-192.png', logo, 192],
    ['public/icons/icon-512.png', logo, 512],
    ['public/icons/maskable-512.png', maskable, 512],
    ['public/icons/apple-touch-icon.png', maskable, 180],
    ['public/favicon-32.png', logo, 32],
];

for (const [file, svg, size] of targets) {
    writeFileSync(file, await sharp(Buffer.from(svg), { density: 384 }).resize(size, size).png().toBuffer());
    console.log('wrote', file);
}
