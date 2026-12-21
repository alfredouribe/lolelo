// Copies the widget fonts (latin subset, woff2) from @fontsource into public/fonts (D-12).
// Run after upgrading a @fontsource package: `node scripts/copy-fonts.mjs`. Output is committed.
import { copyFileSync, mkdirSync } from 'node:fs';

const FONTS = {
    inter: [400, 700],
    montserrat: [400, 700],
    poppins: [400, 700],
    'roboto-mono': [400, 700],
    'bebas-neue': [400],
};

mkdirSync('public/fonts', { recursive: true });

for (const [name, weights] of Object.entries(FONTS)) {
    for (const weight of weights) {
        const file = `${name}-latin-${weight}-normal.woff2`;
        copyFileSync(`node_modules/@fontsource/${name}/files/${file}`, `public/fonts/${file}`);
        console.log(`public/fonts/${file}`);
    }
}
