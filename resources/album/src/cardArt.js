// Christmas postcard artwork: a photo of us + a greeting, drawn on <canvas>. The same code
// paints the card on screen and the PNG/JPG we send to family, so they always match.

export const SIZES = { portrait: [1600, 2000], landscape: [2100, 1400] };

export const defaultsFor = (year, names = '') => ({
    title: 'Feliz Navidad',
    subtitle: `Merry Christmas & Happy New Year ${Number(year) + 1}`,
    signature: names,
});

export async function fontsReady() {
    try {
        await Promise.all(['700 64px Caveat', '400 64px Caveat', '500 32px Fraunces', '400 32px Fraunces'].map(f => document.fonts.load(f)));
    } catch { /* fall back to system fonts */ }
}

function rng(seed) {
    let s = (seed * 9301 + 49297) % 233280 || 1;
    return () => (s = (s * 16807) % 2147483647) / 2147483647;
}

function text(ctx, value, x, y, { size, color, weight = 700, family = 'Caveat, cursive', max = Infinity, glow, shadow, spacing, align = 'center', alpha = 1 }) {
    if (!value) return;
    ctx.save();
    ctx.globalAlpha = alpha;
    ctx.textAlign = align;
    ctx.textBaseline = 'middle';
    if (spacing && 'letterSpacing' in ctx) ctx.letterSpacing = `${spacing}px`;
    let s = size;
    do {
        ctx.font = `${weight} ${s}px ${family}`;
        s -= 2;
    } while (ctx.measureText(value).width > max && s > 10);
    if (glow || shadow) {
        ctx.shadowColor = glow || shadow;
        ctx.shadowBlur = glow ? s * 0.6 : s * 0.25;
        if (shadow) ctx.shadowOffsetY = s * 0.04;
    }
    ctx.fillStyle = color;
    ctx.fillText(value, x, y);
    ctx.restore();
}

/** The greeting block: script title, small second line, signature. */
function greeting(ctx, card, x, y, u, { color, sub, sign, max, glow, shadow, gap = 1 }) {
    text(ctx, card.title, x, y, { size: u * 0.13, color, max, glow, shadow });
    text(ctx, card.subtitle, x, y + u * 0.1 * gap, { size: u * 0.034, color: sub ?? color, weight: 500, family: 'Fraunces, Georgia, serif', max, spacing: u * 0.002, shadow });
    text(ctx, card.signature, x, y + u * 0.17 * gap, { size: u * 0.058, color: sign ?? color, weight: 400, max, shadow });
}

function photoInto(ctx, img, x, y, w, h, radius = 0) {
    ctx.save();
    ctx.beginPath();
    radius ? ctx.roundRect(x, y, w, h, radius) : ctx.rect(x, y, w, h);
    ctx.clip();
    if (img) {
        const scale = Math.max(w / img.naturalWidth, h / img.naturalHeight);
        const sw = w / scale, sh = h / scale;
        ctx.drawImage(img, (img.naturalWidth - sw) / 2, (img.naturalHeight - sh) / 2, sw, sh, x, y, w, h);
    } else {
        const g = ctx.createLinearGradient(x, y, x + w, y + h);
        g.addColorStop(0, '#f6d6d0');
        g.addColorStop(1, '#e9b8b2');
        ctx.fillStyle = g;
        ctx.fillRect(x, y, w, h);
        text(ctx, 'add a photo of you two ♥', x + w / 2, y + h / 2, { size: Math.min(w, h) * 0.07, color: '#fff', max: w * 0.8 });
    }
    ctx.restore();
}

function snow(ctx, w, h, rand, count, u) {
    ctx.save();
    ctx.fillStyle = '#fff';
    for (let i = 0; i < count; i++) {
        ctx.globalAlpha = 0.35 + rand() * 0.55;
        ctx.beginPath();
        ctx.arc(rand() * w, rand() * h, (0.6 + rand() * 2.6) * (u / 500), 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.restore();
}

function sprig(ctx, x, y, len, angle, u) {
    ctx.save();
    ctx.translate(x, y);
    ctx.rotate(angle);
    ctx.strokeStyle = '#5b3a2e';
    ctx.lineWidth = u * 0.005;
    ctx.beginPath();
    ctx.moveTo(0, 0);
    ctx.lineTo(len, 0);
    ctx.stroke();
    for (let t = 0.08; t < 1; t += 0.07) {
        [-1, 1].forEach(side => {
            ctx.strokeStyle = t % 0.14 < 0.07 ? '#2f5d50' : '#3d7564';
            ctx.lineWidth = u * 0.006;
            ctx.beginPath();
            ctx.moveTo(len * t, 0);
            ctx.lineTo(len * t + len * 0.09, side * len * 0.13 * (1.1 - t * 0.6));
            ctx.stroke();
        });
    }
    [[0.25, 0.08], [0.32, -0.05], [0.4, 0.06]].forEach(([t, dy]) => {
        ctx.fillStyle = '#c8424d';
        ctx.beginPath();
        ctx.arc(len * t, len * dy, u * 0.014, 0, Math.PI * 2);
        ctx.fill();
    });
    ctx.restore();
}

function candle(ctx, x, base, height, width) {
    const top = base - height;
    const glow = ctx.createRadialGradient(x, top - width, 0, x, top - width, width * 3.2);
    glow.addColorStop(0, 'rgba(255, 200, 110, .55)');
    glow.addColorStop(1, 'rgba(255, 170, 60, 0)');
    ctx.fillStyle = glow;
    ctx.fillRect(x - width * 3.2, top - width * 4.2, width * 6.4, width * 6.4);
    const body = ctx.createLinearGradient(x - width / 2, 0, x + width / 2, 0);
    body.addColorStop(0, '#e9dccb');
    body.addColorStop(0.45, '#fffaf2');
    body.addColorStop(1, '#d9c8b4');
    ctx.fillStyle = body;
    ctx.beginPath();
    ctx.roundRect(x - width / 2, top, width, height, [width * 0.25, width * 0.25, 2, 2]);
    ctx.fill();
    const fy = top - width * 0.95;
    const flame = ctx.createRadialGradient(x, fy + width * 0.25, 0, x, fy, width * 0.75);
    flame.addColorStop(0, '#fff8d6');
    flame.addColorStop(0.45, '#ffd166');
    flame.addColorStop(1, '#ff8c42');
    ctx.fillStyle = flame;
    ctx.beginPath();
    ctx.moveTo(x, fy - width * 0.75);
    ctx.bezierCurveTo(x + width * 0.45, fy - width * 0.15, x + width * 0.38, fy + width * 0.55, x, fy + width * 0.6);
    ctx.bezierCurveTo(x - width * 0.38, fy + width * 0.55, x - width * 0.45, fy - width * 0.15, x, fy - width * 0.75);
    ctx.fill();
}

/** Paints the whole (one-sided) postcard into a w×h area. */
export function drawCard(ctx, w, h, card, photo) {
    const u = Math.min(w, h);
    const rand = rng(Number(card.year) || 1);
    const landscape = w > h;
    ctx.save();
    ctx.beginPath();
    ctx.rect(0, 0, w, h);
    ctx.clip();

    switch (card.design) {
        case 'ready': { // a card already designed elsewhere: shown whole, nothing drawn on top
            ctx.fillStyle = '#fbf4ea';
            ctx.fillRect(0, 0, w, h);
            if (photo) {
                const scale = Math.min(w / photo.naturalWidth, h / photo.naturalHeight);
                const dw = photo.naturalWidth * scale, dh = photo.naturalHeight * scale;
                ctx.drawImage(photo, (w - dw) / 2, (h - dh) / 2, dw, dh);
            } else {
                photoInto(ctx, null, 0, 0, w, h);
            }
            break;
        }
        case 'snow': {
            photoInto(ctx, photo, 0, 0, w, h);
            const shade = ctx.createLinearGradient(0, 0, 0, h * 0.42);
            shade.addColorStop(0, 'rgba(20, 14, 40, .6)');
            shade.addColorStop(1, 'rgba(20, 14, 40, 0)');
            ctx.fillStyle = shade;
            ctx.fillRect(0, 0, w, h * 0.42);
            snow(ctx, w, h, rand, 160, u);
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = u * 0.03;
            ctx.strokeRect(u * 0.015, u * 0.015, w - u * 0.03, h - u * 0.03);
            greeting(ctx, card, w / 2, h * (landscape ? 0.17 : 0.12), u, { color: '#ffffff', max: w * 0.84, shadow: 'rgba(0,0,0,.45)' });
            break;
        }
        case 'gold': {
            const bg = ctx.createRadialGradient(w / 2, h * 0.4, u * 0.1, w / 2, h / 2, Math.max(w, h) * 0.75);
            bg.addColorStop(0, '#b52d40');
            bg.addColorStop(1, '#6e1220');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, w, h);
            const pad = u * 0.06;
            const ph = landscape ? h - pad * 2 : h * 0.68;
            const pw = landscape ? w * 0.58 : w - pad * 2;
            photoInto(ctx, photo, pad, pad, pw, ph);
            ctx.strokeStyle = '#e0b46a';
            ctx.lineWidth = u * 0.006;
            ctx.strokeRect(pad, pad, pw, ph);
            ctx.lineWidth = u * 0.004;
            ctx.strokeRect(u * 0.025, u * 0.025, w - u * 0.05, h - u * 0.05);
            const cx = landscape ? pad + pw + (w - pad - pw) / 2 : w / 2;
            const cy = landscape ? h * 0.42 : pad + ph + (h - pad - ph) * 0.32;
            greeting(ctx, card, cx, cy, u, { color: '#fbe7b8', sub: '#f7e2b0', max: landscape ? (w - pw - pad * 2) * 0.9 : w * 0.82 });
            break;
        }
        case 'pine': {
            ctx.fillStyle = '#fbf4ea';
            ctx.fillRect(0, 0, w, h);
            const pad = u * 0.08;
            const pw = landscape ? w * 0.56 : w - pad * 2;
            const ph = landscape ? h - pad * 2 : h * 0.64;
            ctx.save();
            ctx.shadowColor = 'rgba(59, 43, 43, .25)';
            ctx.shadowBlur = u * 0.04;
            ctx.shadowOffsetY = u * 0.012;
            ctx.fillStyle = '#fff';
            ctx.fillRect(pad - u * 0.02, pad - u * 0.02, pw + u * 0.04, ph + u * 0.04);
            ctx.restore();
            photoInto(ctx, photo, pad, pad, pw, ph);
            sprig(ctx, pad - u * 0.06, pad - u * 0.02, u * 0.3, 0.35, u);
            sprig(ctx, pad + pw + u * 0.06, pad + ph + u * 0.02, u * 0.3, Math.PI + 0.35, u);
            const cx = landscape ? pad + pw + (w - pad - pw) / 2 : w / 2;
            const cy = landscape ? h * 0.42 : pad + ph + (h - pad - ph) * 0.34;
            greeting(ctx, card, cx, cy, u, { color: '#9e2f3a', sub: '#2f5d50', sign: '#7a625c', max: landscape ? (w - pw - pad * 2) * 0.9 : w * 0.82 });
            break;
        }
        case 'velitas': {
            const bg = ctx.createLinearGradient(0, 0, 0, h);
            bg.addColorStop(0, '#0d1633');
            bg.addColorStop(1, '#2e1f3f');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, w, h);
            snow(ctx, w, h * 0.5, rand, 50, u * 0.6);
            const pad = u * 0.05;
            const ph = landscape ? h - pad * 2 : h * 0.6;
            const pw = landscape ? w * 0.56 : w - pad * 2;
            photoInto(ctx, photo, pad, pad, pw, ph, u * 0.03);
            const cx = landscape ? pad + pw + (w - pad - pw) / 2 : w / 2;
            const cy = landscape ? h * 0.3 : pad + ph + (h - pad - ph) * 0.27;
            greeting(ctx, card, cx, cy, u, { color: '#ffd98a', sub: '#ffe9b8', max: landscape ? (w - pw - pad * 2) * 0.9 : w * 0.84, glow: 'rgba(255, 190, 90, .5)' });
            const n = landscape ? 5 : 9;
            const x0 = landscape ? pad + pw + pad : 0, x1 = w;
            ctx.fillStyle = '#140f26';
            ctx.fillRect(x0, h * 0.95, x1 - x0, h * 0.05);
            const heights = [0.07, 0.1, 0.06, 0.11, 0.08, 0.1, 0.06, 0.09, 0.07];
            for (let i = 0; i < n; i++) candle(ctx, x0 + (x1 - x0) * (i + 0.5) / n, h * 0.955, h * heights[i], u * 0.028);
            break;
        }
        default: { // classic
            photoInto(ctx, photo, 0, 0, w, h);
            const fade = ctx.createLinearGradient(0, h * 0.5, 0, h);
            fade.addColorStop(0, 'rgba(20, 12, 24, 0)');
            fade.addColorStop(1, 'rgba(20, 12, 24, .78)');
            ctx.fillStyle = fade;
            ctx.fillRect(0, h * 0.5, w, h * 0.5);
            greeting(ctx, card, w / 2, h - u * (landscape ? 0.3 : 0.27), u, { color: '#ffffff', sub: '#f3e6ee', max: w * 0.86, shadow: 'rgba(0,0,0,.4)' });
        }
    }
    ctx.restore();
}

export function loadImage(src) {
    return new Promise(resolve => {
        if (!src) return resolve(null);
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

/** Full-resolution postcard as a PNG/JPEG blob. */
export async function renderCard(card, photoSrc, type = 'image/png') {
    await fontsReady();
    const photo = await loadImage(photoSrc);
    // A finished card downloads at its own size and shape.
    const [w, h] = card.design === 'ready' && photo ? [photo.naturalWidth, photo.naturalHeight] : SIZES[card.format] ?? SIZES.portrait;
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    drawCard(canvas.getContext('2d'), w, h, card, photo);
    return new Promise(r => canvas.toBlob(r, type, 0.92));
}

export const fileName = (card, type) => `feliz-navidad-${card.year}.${type === 'image/jpeg' ? 'jpg' : 'png'}`;

export async function downloadCard(card, photoSrc, type) {
    const blob = await renderCard(card, photoSrc, type);
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = fileName(card, type);
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 2000);
}

/** Copies the PNG to the clipboard; the promise is handed over immediately so Safari allows it. */
export async function copyCard(card, photoSrc) {
    if (!navigator.clipboard?.write || typeof ClipboardItem === 'undefined') {
        throw new Error('Copying images isn\'t supported in this browser. Use Download instead.');
    }
    await navigator.clipboard.write([new ClipboardItem({ 'image/png': renderCard(card, photoSrc, 'image/png') })]);
}

export const canShareFiles = () => typeof navigator.canShare === 'function'
    && navigator.canShare({ files: [new File([new Blob()], 'x.png', { type: 'image/png' })] });

export async function shareCard(card, photoSrc) {
    const blob = await renderCard(card, photoSrc, 'image/jpeg');
    await navigator.share({ files: [new File([blob], fileName(card, 'image/jpeg'), { type: 'image/jpeg' })], title: card.title || 'Feliz Navidad' });
}
