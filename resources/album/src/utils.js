const rel = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

export function ago(iso) {
    if (!iso) return '';
    const s = (new Date(iso) - Date.now()) / 1000;
    for (const [unit, size] of [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]]) {
        if (Math.abs(s) >= size) return rel.format(Math.round(s / size), unit);
    }
    return 'just now';
}

export const fmtDate = (value, opts = { day: 'numeric', month: 'short', year: 'numeric' }) =>
    value ? new Date(value.length === 10 ? value + 'T00:00:00' : value).toLocaleDateString('en-GB', opts) : '';

export const daysUntil = ymd => Math.ceil((new Date(ymd + 'T00:00:00') - Date.now()) / 86400000);

export const unlockText = ymd => {
    const d = daysUntil(ymd);
    return d <= 1 ? 'opens tomorrow' : `opens in ${d} days`;
};

export const todayYmd = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

export const tilt = i => [-3, 2.5, -1.5, 3.2, -2.4, 1.6, -0.8, 2][i % 8];
export const tape = i => ['rgba(246,214,208,.9)', 'rgba(205,232,220,.9)', 'rgba(246,227,161,.9)', 'rgba(207,224,243,.9)'][i % 4];

export const flagEmoji = code => String.fromCodePoint(...[...code.toUpperCase()].map(c => 0x1f1a5 + c.charCodeAt(0)));

export const countries = (() => {
    if (typeof Intl.DisplayNames !== 'function') return [];
    const names = new Intl.DisplayNames(['en'], { type: 'region', fallback: 'none' });
    const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    const list = [];
    for (const a of letters) for (const b of letters) {
        const code = a + b;
        const name = /^(Q|X)|^(AA|EU|EZ|UN|ZZ)$/.test(code) ? null : names.of(code);
        if (name && name !== code) list.push({ code, name, flag: flagEmoji(code) });
    }
    return list.sort((x, y) => x.name.localeCompare(y.name));
})();

// Old free-text flags ("canada", "CO") would fail validation; send only real flag emoji.
export const validFlag = flag => (/^[\u{1F1E6}-\u{1F1FF}]{2}$/u.test(flag ?? '') ? flag : '');
