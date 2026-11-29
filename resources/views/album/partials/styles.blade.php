@verbatim
<style>
:root {
    --night: #1b1430;
    --night-2: #2b2047;
    --dusk: #4b2f5f;
    --cream: #fbf4ea;
    --paper: #fffaf3;
    --ink: #3b2b2b;
    --ink-soft: #7a625c;
    --berry: #c8424d;
    --berry-deep: #9e2f3a;
    --blush: #f6d6d0;
    --pine: #2f5d50;
    --gold: #e0b46a;
    --hand: 'Caveat', 'Segoe Print', cursive;
    --serif: 'Fraunces', Georgia, serif;
    --ease-out: cubic-bezier(.2, .8, .2, 1);
}

*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
body {
    margin: 0;
    font-family: var(--serif);
    font-weight: 300;
    color: var(--ink);
    background: var(--cream);
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
}
body.is-locked { overflow: hidden; }
img { display: block; max-width: 100%; height: auto; }
button { font: inherit; color: inherit; cursor: pointer; }
.hand { font-family: var(--hand); }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

/* ---------- night scenes & snow ---------- */
.night {
    position: relative;
    overflow: hidden;
    color: #fdf2e6;
    background:
        radial-gradient(1200px 600px at 50% 115%, var(--dusk) 0%, transparent 70%),
        radial-gradient(800px 400px at 85% -10%, rgba(224, 180, 106, .12), transparent 70%),
        linear-gradient(180deg, var(--night) 0%, var(--night-2) 100%);
}
.snow { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
.stars { position: absolute; inset: 0; pointer-events: none; background-image:
    radial-gradient(1.5px 1.5px at 12% 18%, #fff8 50%, transparent 51%),
    radial-gradient(1px 1px at 28% 42%, #fff6 50%, transparent 51%),
    radial-gradient(1.5px 1.5px at 64% 12%, #fff9 50%, transparent 51%),
    radial-gradient(1px 1px at 82% 36%, #fff7 50%, transparent 51%),
    radial-gradient(1.2px 1.2px at 46% 8%, #fff8 50%, transparent 51%),
    radial-gradient(1px 1px at 92% 64%, #fff5 50%, transparent 51%),
    radial-gradient(1.3px 1.3px at 6% 70%, #fff6 50%, transparent 51%);
    animation: twinkle 6s ease-in-out infinite alternate;
}
@keyframes twinkle { from { opacity: .55; } to { opacity: 1; } }

/* ---------- envelope ---------- */
.envelope {
    --w: min(78vw, 340px);
    position: relative;
    width: var(--w);
    aspect-ratio: 3 / 2;
    border: 0;
    padding: 0;
    background: none;
    perspective: 1000px;
    filter: drop-shadow(0 24px 40px rgba(0, 0, 0, .35));
}
.envelope__back, .envelope__front, .envelope__flap, .envelope__letter { position: absolute; display: block; }
.envelope__back { inset: 0; border-radius: 12px; background: linear-gradient(160deg, #e7c9a8, #d8b28c); }
.envelope__letter {
    left: 7%; right: 7%; top: 7%; height: 86%;
    z-index: 2;
    border-radius: 8px;
    background: var(--paper);
    display: grid;
    place-items: center;
    padding: 1rem;
    text-align: center;
    transition: transform 1.2s var(--ease-out);
}
.envelope__front {
    inset: 0; z-index: 3;
    border-radius: 0 0 12px 12px;
    background: linear-gradient(170deg, #f6e2c8, #ecd0ae);
    clip-path: polygon(0 0, 50% 56%, 100% 0, 100% 100%, 0 100%);
}
.envelope__flap {
    left: 0; right: 0; top: 0; height: 62%;
    z-index: 4;
    background: linear-gradient(180deg, #f1d8b9, #e3c29c);
    clip-path: polygon(0 0, 100% 0, 50% 100%);
    transform-origin: top center;
    transition: transform .8s var(--ease-out), z-index 0s linear .4s;
}
.seal {
    position: absolute;
    left: 50%; top: 62%;
    z-index: 5;
    width: 3.4rem; height: 3.4rem;
    margin: -1.7rem 0 0 -1.7rem;
    border-radius: 50%;
    display: grid; place-items: center;
    color: #ffe9e6;
    font-size: 1.5rem;
    background: radial-gradient(circle at 35% 30%, #e46a74, var(--berry) 45%, var(--berry-deep) 100%);
    box-shadow: 0 3px 0 #7f2430, 0 8px 18px rgba(0, 0, 0, .35), inset 0 -3px 6px rgba(0, 0, 0, .25);
    transition: transform .5s var(--ease-out), opacity .4s ease;
}
.envelope.is-closed .seal { animation: beat 1.8s ease-in-out infinite; }
.envelope.is-open .seal { transform: scale(.2) rotate(40deg); opacity: 0; }
.envelope.is-open .envelope__flap { transform: rotateX(180deg); z-index: 1; }
.envelope.is-reading .envelope__letter { transform: translateY(-62%); }
.envelope.is-closed .envelope__letter { visibility: hidden; }
.envelope:focus { outline: none; }
.envelope:focus-visible .seal { outline: 3px solid rgba(255, 233, 222, .75); outline-offset: 4px; }
@keyframes beat { 0%, 100% { transform: scale(1); } 15% { transform: scale(1.12); } 30% { transform: scale(1); } 45% { transform: scale(1.08); } }
.float { animation: float 5s ease-in-out infinite; }
@keyframes float { 0%, 100% { transform: translateY(0) rotate(-1deg); } 50% { transform: translateY(-10px) rotate(1deg); } }

/* ---------- lock page ---------- */
.lock {
    min-height: 100svh;
    display: grid;
    place-items: center;
    padding: 2rem 1.25rem calc(2rem + env(safe-area-inset-bottom));
}
.lock__card { position: relative; z-index: 2; display: grid; justify-items: center; gap: 1.6rem; text-align: center; }
.lock__hello { margin: 0; font-family: var(--hand); font-size: clamp(2.6rem, 9vw, 3.8rem); line-height: 1; color: #ffe8de; }
.lock__note { margin: -.6rem 0 0; max-width: 22rem; color: #e9d6dd; font-style: italic; }
.lock__form { display: grid; gap: .75rem; width: min(84vw, 320px); }
.field {
    width: 100%;
    padding: .9rem 1.1rem;
    border-radius: 999px;
    border: 1.5px solid rgba(255, 233, 222, .35);
    background: rgba(255, 250, 243, .08);
    color: #fff;
    font: 400 1.05rem var(--serif);
    text-align: center;
    letter-spacing: .08em;
    outline: none;
    transition: border-color .2s, background .2s, box-shadow .2s;
}
.field::placeholder { color: rgba(255, 233, 222, .55); letter-spacing: .02em; }
.field:focus { border-color: var(--gold); background: rgba(255, 250, 243, .14); box-shadow: 0 0 0 4px rgba(224, 180, 106, .18); }
.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
    padding: .85rem 1.5rem;
    border: 0;
    border-radius: 999px;
    font-weight: 500;
    color: #fff;
    background: linear-gradient(135deg, #de5a66, var(--berry-deep));
    box-shadow: 0 10px 24px rgba(158, 47, 58, .35);
    transition: transform .2s var(--ease-out), box-shadow .2s;
    text-decoration: none;
}
.btn:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(158, 47, 58, .45); }
.btn:active { transform: translateY(0) scale(.98); }
.btn--ghost { background: transparent; color: var(--ink-soft); box-shadow: none; border: 1.5px solid #e3cfc4; }
.btn--ghost:hover { box-shadow: none; background: #f6ebe1; }
.error { margin: 0; color: #ffb4b9; font-family: var(--hand); font-size: 1.5rem; }
.shake { animation: shake .5s; }
@keyframes shake { 20%, 60% { transform: translateX(-8px); } 40%, 80% { transform: translateX(8px); } }

/* ---------- intro (landing animation) ---------- */
.intro {
    position: fixed; inset: 0; z-index: 50;
    display: grid; place-items: center;
    transition: opacity .9s ease, transform 1.1s var(--ease-out), filter .9s ease;
}
.intro.is-leaving { opacity: 0; transform: scale(1.06); pointer-events: none; }
.intro__stage { position: relative; z-index: 2; display: grid; justify-items: center; gap: 1.5rem; text-align: center; padding: 1.5rem; }
.intro__hint { margin: 0; font-family: var(--hand); font-size: clamp(2rem, 7vw, 2.8rem); color: #ffe8de; opacity: 0; animation: fadeUp 1s var(--ease-out) .3s forwards; }
.intro__tap { margin: 0; font-size: .85rem; letter-spacing: .25em; text-transform: uppercase; color: #cdb7c9; opacity: 0; animation: fadeUp 1s var(--ease-out) 1s forwards; transition: opacity .3s; }
.intro .envelope { opacity: 0; animation: dropIn 1.1s var(--ease-out) .5s forwards; }
.intro.is-open .intro__tap, .intro.is-open .intro__hint { opacity: 0 !important; animation: none; }
.intro__greeting {
    font-size: clamp(1.4rem, 5.5vw, 2rem);
    line-height: 1.1;
    color: var(--berry-deep);
    clip-path: inset(0 100% 0 0);
}
.envelope.is-reading .intro__greeting { animation: write 1.6s steps(28) .7s forwards; }
.intro__skip { position: absolute; z-index: 3; right: 1rem; bottom: calc(1rem + env(safe-area-inset-bottom)); border: 0; background: none; color: #b9a6bf; font-size: .85rem; letter-spacing: .08em; }
@keyframes write { to { clip-path: inset(0 0 0 0); } }
@keyframes dropIn { from { opacity: 0; transform: translateY(-40px) rotate(-6deg) scale(.9); } to { opacity: 1; transform: none; } }
@keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

.hearts { position: fixed; inset: 0; z-index: 60; pointer-events: none; overflow: hidden; }
.heart-pop {
    position: absolute; bottom: -2rem;
    color: var(--c, #ff8fa0);
    font-size: var(--s, 1.4rem);
    animation: rise var(--t, 3s) cubic-bezier(.3, .6, .4, 1) var(--d, 0s) forwards;
    opacity: 0;
}
@keyframes rise {
    0% { opacity: 0; transform: translate(0, 0) rotate(0) scale(.6); }
    15% { opacity: 1; }
    100% { opacity: 0; transform: translate(var(--x, 0), -105vh) rotate(var(--r, 20deg)) scale(1.1); }
}

/* ---------- hero ---------- */
.hero { min-height: 100svh; display: grid; place-items: center; text-align: center; padding: 4rem 1.25rem 9rem; }
.hero__inner { position: relative; z-index: 2; display: grid; justify-items: center; gap: 1.1rem; max-width: 46rem; }
.hero__kicker { margin: 0; font-size: clamp(1.6rem, 5vw, 2.2rem); color: var(--gold); }
.hero__title { margin: 0; font-weight: 300; font-style: italic; font-size: clamp(3rem, 12vw, 6.5rem); line-height: .95; letter-spacing: -.02em; }
.hero__title em { font-style: normal; font-family: var(--hand); color: #ff9aa6; font-size: 1.15em; }
.hero__sub { margin: 0; max-width: 32rem; color: #e6d3dc; font-size: clamp(1rem, 2.6vw, 1.2rem); line-height: 1.6; }
.years { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; margin-top: .75rem; }
.years a {
    padding: .45rem 1rem; border-radius: 999px;
    color: #fff3ea; text-decoration: none; font-size: .9rem; letter-spacing: .05em;
    border: 1px solid rgba(255, 233, 222, .28);
    background: rgba(255, 255, 255, .05);
    transition: background .2s, transform .2s;
}
.years a:hover { background: rgba(255, 255, 255, .14); transform: translateY(-2px); }
.hero__scroll { margin-top: 1.5rem; display: grid; justify-items: center; gap: .35rem; color: #e6d3dc; text-decoration: none; font-size: .75rem; letter-spacing: .3em; text-transform: uppercase; }
.hero__scroll b { font-size: 1.4rem; color: #ff9aa6; animation: bob 2s ease-in-out infinite; }
@keyframes bob { 50% { transform: translateY(8px); } }
.hero__ground { position: absolute; left: 0; right: 0; bottom: -1px; z-index: 1; width: 100%; height: auto; }

html.js body:not(.intro-done) .hero__inner > * { opacity: 0; }
body.intro-done .hero__inner > * { animation: fadeUp 1s var(--ease-out) both; }
body.intro-done .hero__inner > :nth-child(2) { animation-delay: .15s; }
body.intro-done .hero__inner > :nth-child(3) { animation-delay: .3s; }
body.intro-done .hero__inner > :nth-child(4) { animation-delay: .45s; }
body.intro-done .hero__inner > :nth-child(5) { animation-delay: .7s; }

/* ---------- paper sections ---------- */
.paper {
    background-color: var(--cream);
    background-image: radial-gradient(rgba(122, 98, 92, .07) 1px, transparent 1px);
    background-size: 22px 22px;
}
.note {
    position: relative;
    max-width: 38rem;
    margin: -5rem auto 0;
    padding: 2.2rem 2rem 2rem;
    background: var(--paper);
    border-radius: 6px;
    box-shadow: 0 18px 40px rgba(59, 43, 43, .12);
    font-family: var(--hand);
    font-size: 1.55rem;
    line-height: 1.35;
    transform: rotate(-1deg);
    z-index: 3;
}
.note::before { content: ''; position: absolute; top: -14px; left: 50%; width: 110px; height: 28px; margin-left: -55px; background: rgba(246, 214, 208, .9); transform: rotate(-3deg); }
.note p { margin: 0 0 .7em; }
.note p:last-child { margin: 0; }

.chapter { max-width: 72rem; margin: 0 auto; padding: 6rem 1.25rem 2rem; scroll-margin-top: 1rem; }
.chapter__head { text-align: center; margin-bottom: 3rem; }
.chapter__year {
    display: block;
    font-family: var(--hand);
    font-weight: 700;
    font-size: clamp(5rem, 18vw, 9rem);
    line-height: .8;
    color: transparent;
    -webkit-text-stroke: 1.5px var(--berry);
    background: linear-gradient(180deg, transparent 55%, rgba(246, 214, 208, .9) 55%);
    -webkit-background-clip: text;
    background-clip: text;
}
.chapter__title { margin: .6rem 0 .3rem; font-weight: 500; font-size: clamp(1.6rem, 4.5vw, 2.4rem); letter-spacing: -.01em; }
.chapter__sub { margin: 0 auto; max-width: 30rem; color: var(--ink-soft); font-style: italic; line-height: 1.6; }

.polaroids { columns: 3 250px; column-gap: 2rem; }
.polaroid {
    --r: 0deg;
    break-inside: avoid;
    display: inline-block;
    width: 100%;
    margin: 0 0 2.4rem;
    padding: .75rem .75rem 0;
    background: #fff;
    border-radius: 3px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, .08), 0 14px 30px rgba(59, 43, 43, .14);
    transform: rotate(var(--r));
    position: relative;
}
.polaroid::before {
    content: '';
    position: absolute; top: -12px; left: 50%;
    width: 84px; height: 24px; margin-left: -42px;
    background: var(--tape, rgba(246, 214, 208, .85));
    transform: rotate(calc(var(--r) * -1.6));
    box-shadow: 0 1px 2px rgba(0, 0, 0, .05);
    z-index: 1;
}
.polaroid__btn { display: block; width: 100%; padding: 0; border: 0; background: #f1e9e2; cursor: zoom-in; overflow: hidden; }
.polaroid__btn img { width: 100%; transition: transform .6s var(--ease-out); }
.polaroid figcaption { padding: .55rem .25rem .8rem; text-align: center; font-family: var(--hand); font-size: 1.45rem; line-height: 1.1; color: var(--ink); }
.polaroid:not(:has(figcaption)) { padding-bottom: 2.2rem; }
.polaroid.is-settled { transition: transform .35s var(--ease-out), box-shadow .35s; }
.polaroid.is-settled:hover { transform: rotate(0) translateY(-6px) scale(1.02); box-shadow: 0 2px 4px rgba(0, 0, 0, .08), 0 24px 44px rgba(59, 43, 43, .2); z-index: 2; }
.polaroid.is-settled:hover img { transform: scale(1.04); }

/* ---------- letters ---------- */
.letter { max-width: 40rem; margin: 2rem auto 0; }
.letter summary { list-style: none; cursor: pointer; display: grid; justify-items: center; gap: .9rem; outline: none; }
.letter summary::-webkit-details-marker { display: none; }
.letter summary:focus-visible .mini-envelope { box-shadow: 0 0 0 4px rgba(200, 66, 77, .25), 0 16px 30px rgba(59, 43, 43, .16); }
.mini-envelope {
    position: relative;
    width: 220px; aspect-ratio: 3 / 2;
    border-radius: 8px;
    background: linear-gradient(170deg, #f6e2c8, #ecd0ae);
    box-shadow: 0 16px 30px rgba(59, 43, 43, .16);
    transition: transform .3s var(--ease-out);
}
.mini-envelope::before {
    content: ''; position: absolute; inset: 0 0 auto; height: 60%;
    background: linear-gradient(180deg, #f1d8b9, #e3c29c);
    clip-path: polygon(0 0, 100% 0, 50% 100%);
    border-radius: 8px 8px 0 0;
    transform-origin: top; transition: transform .5s var(--ease-out);
}
.mini-envelope .seal { width: 2.4rem; height: 2.4rem; margin: -1.2rem 0 0 -1.2rem; font-size: 1rem; top: 60%; }
.letter summary:hover .mini-envelope { transform: translateY(-4px) rotate(-2deg); }
.letter__label { font-family: var(--hand); font-size: 1.7rem; color: var(--berry-deep); }
.letter__label small { display: block; font-family: var(--serif); font-size: .75rem; letter-spacing: .25em; text-transform: uppercase; color: var(--ink-soft); }
.letter[open] .mini-envelope::before { transform: rotateX(180deg); }
.letter[open] .mini-envelope .seal { opacity: 0; transform: scale(.3); }
.letter[open] .letter__label small::after { content: ' · tap to fold'; }
.letter__paper {
    margin-top: 1.5rem;
    padding: 2.4rem 2rem 2rem 3.6rem;
    border-radius: 4px;
    font-family: var(--hand);
    font-size: 1.6rem;
    line-height: 36px;
    color: #3a2c3c;
    background:
        linear-gradient(90deg, transparent 2.6rem, rgba(200, 66, 77, .35) 2.6rem, rgba(200, 66, 77, .35) calc(2.6rem + 1px), transparent calc(2.6rem + 1px)),
        repeating-linear-gradient(180deg, transparent 0 35px, #eadbd0 35px 36px),
        var(--paper);
    background-position: 0 0, 0 1.6rem, 0 0;
    box-shadow: 0 18px 40px rgba(59, 43, 43, .12);
    transform-origin: top center;
    animation: unfold .8s var(--ease-out);
}
.letter__paper p { margin: 0 0 36px; }
.letter__paper p:last-child { margin: 0; }
.letter__paper strong { color: var(--berry-deep); }
@keyframes unfold { from { opacity: 0; transform: perspective(900px) rotateX(-35deg) translateY(-12px); } to { opacity: 1; transform: none; } }

.divider { display: grid; justify-items: center; gap: .6rem; padding: 3rem 0 0; color: var(--ink-soft); }
.divider__line { width: 2px; height: 70px; background: repeating-linear-gradient(180deg, var(--berry) 0 6px, transparent 6px 14px); opacity: .45; }
.divider b { color: var(--berry); font-size: 1.3rem; animation: beat 2.4s ease-in-out infinite; }
.divider span { font-family: var(--hand); font-size: 1.6rem; }

/* ---------- ending ---------- */
.ending { padding: 7rem 1.25rem 6rem; text-align: center; }
.ending__title { margin: 0 auto; max-width: 40rem; font-family: var(--hand); font-weight: 700; font-size: clamp(2.6rem, 9vw, 4.4rem); line-height: 1.05; color: var(--berry-deep); }
.ending__heart { display: inline-block; margin: 1.5rem 0 .5rem; font-size: 3rem; color: var(--berry); animation: beat 1.6s ease-in-out infinite; }
.ending__sign { margin: 0 0 2.5rem; font-family: var(--hand); font-size: 1.8rem; color: var(--ink-soft); }
.ending__actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; }
.ending__actions form { margin: 0; }

.empty { max-width: 32rem; margin: 0 auto; padding: 6rem 1.25rem; text-align: center; color: var(--ink-soft); }
.empty p:first-child { font-family: var(--hand); font-size: 2rem; color: var(--berry-deep); }

/* ---------- scroll reveal ---------- */
html.js .reveal { opacity: 0; transform: translateY(36px) rotate(calc(var(--r, 0deg) + 5deg)); }
html.js .reveal.in { opacity: 1; transform: rotate(var(--r, 0deg)); transition: opacity .9s ease var(--d, 0ms), transform 1s var(--ease-out) var(--d, 0ms); }

/* ---------- lightbox ---------- */
.lightbox {
    width: 100vw; height: 100svh; max-width: none; max-height: none;
    margin: 0; padding: 0; border: 0;
    background: rgba(27, 20, 48, .92);
    color: #fff;
}
.lightbox[open] { display: grid; place-items: center; animation: fadeIn .3s ease; }
.lightbox::backdrop { background: transparent; }
.lightbox figure { margin: 0; display: grid; justify-items: center; gap: .8rem; padding: 3.5rem 3.5rem calc(1.5rem + env(safe-area-inset-bottom)); max-width: 100%; }
.lightbox img { max-width: min(92vw, 1400px); max-height: calc(100svh - 9rem); width: auto; border-radius: 4px; box-shadow: 0 30px 60px rgba(0, 0, 0, .45); animation: zoomIn .35s var(--ease-out); }
.lightbox figcaption { font-family: var(--hand); font-size: 1.8rem; color: #ffe8de; text-align: center; }
.lightbox__close, .lightbox__nav { position: absolute; border: 0; background: rgba(255, 255, 255, .08); border-radius: 50%; width: 2.8rem; height: 2.8rem; display: grid; place-items: center; font-size: 1.5rem; transition: background .2s; }
.lightbox__close:hover, .lightbox__nav:hover { background: rgba(255, 255, 255, .18); }
.lightbox__close { top: 1rem; right: 1rem; }
.lightbox__nav { top: 50%; margin-top: -1.4rem; }
.lightbox__nav--prev { left: 1rem; }
.lightbox__nav--next { right: 1rem; }
@keyframes fadeIn { from { opacity: 0; } }
@keyframes zoomIn { from { opacity: 0; transform: scale(.94); } }

.snow-toggle {
    position: fixed; z-index: 40;
    right: 1rem; bottom: calc(1rem + env(safe-area-inset-bottom));
    width: 2.8rem; height: 2.8rem; border-radius: 50%;
    border: 0; background: rgba(255, 250, 243, .9);
    box-shadow: 0 6px 18px rgba(59, 43, 43, .18);
    font-size: 1.2rem;
}
.snow-toggle[aria-pressed='false'] { opacity: .55; }

/* ---------- admin ---------- */
.admin { min-height: 100svh; padding: 3rem 1.25rem; }
.admin__card { max-width: 40rem; margin: 0 auto; padding: 2rem; background: var(--paper); border-radius: 14px; box-shadow: 0 18px 40px rgba(59, 43, 43, .1); }
.admin h1 { margin: 0 0 .25rem; font-weight: 500; }
.admin h2 { margin: 2rem 0 .75rem; font-size: 1.1rem; font-weight: 600; }
.admin p, .admin li { line-height: 1.6; }
.admin .muted { color: var(--ink-soft); }
.admin .field { color: var(--ink); background: #fff; border-color: #e3cfc4; text-align: left; letter-spacing: 0; border-radius: 10px; }
.admin .row { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; }
.admin .row .field { width: auto; flex: 1 1 10rem; }
.admin .flash { padding: .75rem 1rem; border-radius: 10px; background: #e6f2ec; color: var(--pine); }
.admin .flash--error { background: #fbe4e6; color: var(--berry-deep); }
.admin .log { margin: 1rem 0 0; padding: 1rem; max-height: 18rem; overflow: auto; border-radius: 10px; background: #2b2047; color: #f3e6ee; font: .85rem/1.6 ui-monospace, monospace; white-space: pre-wrap; }
.admin .log:empty { display: none; }
.admin table { width: 100%; border-collapse: collapse; }
.admin td { padding: .4rem 0; border-bottom: 1px solid #efe3da; }

/* ---------- sections on the home page ---------- */
.section { max-width: 72rem; margin: 0 auto; padding: 6rem 1.25rem 1rem; scroll-margin-top: 1rem; }
.section__head { text-align: center; margin-bottom: 2.75rem; }
.section__title { margin: 0; font-weight: 300; font-style: italic; font-size: clamp(2.2rem, 7vw, 3.6rem); letter-spacing: -.02em; line-height: 1; }
.section__es { display: block; margin-top: .4rem; font-family: var(--hand); font-style: normal; font-size: clamp(1.5rem, 4.5vw, 2rem); color: var(--berry); }
.card { background: var(--paper); border-radius: 18px; box-shadow: 0 18px 40px rgba(59, 43, 43, .1); padding: 1.75rem; }

/* clocks */
.clocks { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 1rem; }
.clock { overflow: hidden; padding: 0; text-align: center; }
.clock__sky { position: relative; height: 150px; background: var(--sky, linear-gradient(#1b1430, #2b2047)); transition: background 2s ease; }
.clock__orb { position: absolute; width: 38px; height: 38px; margin: 0 0 -19px -19px; border-radius: 50%; transition: left 2s, bottom 2s; }
.clock__orb.is-sun { background: radial-gradient(circle, #fff6c9 0%, #ffd36b 55%, #ffb347 100%); box-shadow: 0 0 40px 12px rgba(255, 200, 100, .55); }
.clock__orb.is-moon { background: radial-gradient(circle at 35% 35%, #fffdf3, #e9e2cf); box-shadow: 0 0 30px 6px rgba(255, 250, 230, .3); }
.clock__orb.is-moon::after { content: ''; position: absolute; inset: -2px -2px -2px 10px; border-radius: 50%; background: inherit; filter: brightness(.45); opacity: 0; }
.clock__stars { position: absolute; inset: 0; opacity: var(--stars, 0); transition: opacity 2s; background-image:
    radial-gradient(1.4px 1.4px at 15% 25%, #fff 50%, transparent 51%), radial-gradient(1px 1px at 40% 15%, #fff 50%, transparent 51%),
    radial-gradient(1.2px 1.2px at 70% 30%, #fff 50%, transparent 51%), radial-gradient(1px 1px at 88% 12%, #fff 50%, transparent 51%),
    radial-gradient(1px 1px at 55% 45%, #fff 50%, transparent 51%); }
.clock__hill { position: absolute; left: -5%; right: -5%; bottom: -30px; height: 60px; border-radius: 50% 50% 0 0; background: var(--paper); }
.clock__body { padding: .5rem 1.25rem 1.5rem; }
.clock__who { margin: 0; font-size: .8rem; letter-spacing: .2em; text-transform: uppercase; color: var(--ink-soft); }
.clock__time { margin: .2rem 0 0; font-size: clamp(2.6rem, 8vw, 3.4rem); font-weight: 300; font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
.clock__day { margin: 0; color: var(--ink-soft); font-style: italic; }
.clock__mood { margin: .5rem 0 0; font-family: var(--hand); font-size: 1.5rem; color: var(--berry-deep); }
.clocks__between { display: grid; justify-items: center; gap: .4rem; color: var(--ink-soft); text-align: center; }
.clocks__between b { color: var(--berry); font-size: 1.6rem; animation: beat 2.4s ease-in-out infinite; }
.clocks__between span { font-family: var(--hand); font-size: 1.35rem; max-width: 8rem; line-height: 1.1; }
.clocks__line { width: 70px; height: 2px; background: repeating-linear-gradient(90deg, var(--berry) 0 6px, transparent 6px 12px); opacity: .45; }

.duo { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem; }

/* heart */
.heart-card { display: grid; justify-items: center; text-align: center; gap: .8rem; }
.big-heart {
    position: relative;
    width: 128px; height: 128px; border: 0; border-radius: 50%;
    display: grid; place-items: center;
    background: radial-gradient(circle at 35% 30%, #ff8b96, var(--berry) 55%, var(--berry-deep));
    color: #fff; font-size: 3.4rem; line-height: 1;
    box-shadow: 0 16px 34px rgba(158, 47, 58, .35), inset 0 -6px 12px rgba(0, 0, 0, .18);
    transition: transform .2s var(--ease-out);
    -webkit-tap-highlight-color: transparent;
}
.big-heart::before { content: ''; position: absolute; inset: -10px; border-radius: 50%; border: 2px solid rgba(200, 66, 77, .35); animation: ripple 2.4s ease-out infinite; }
.big-heart:hover { transform: scale(1.05); }
.big-heart:active, .big-heart.is-pressed { transform: scale(.92); }
.big-heart:disabled { opacity: .6; }
@keyframes ripple { from { transform: scale(.9); opacity: 1; } to { transform: scale(1.35); opacity: 0; } }
.heart-card__label { margin: .3rem 0 0; font-family: var(--hand); font-size: 1.9rem; line-height: 1; color: var(--berry-deep); }
.heart-card__label small { display: block; font-family: var(--serif); font-size: .72rem; letter-spacing: .25em; text-transform: uppercase; color: var(--ink-soft); margin-top: .35rem; }
.heart-card__status { margin: 0; font-style: italic; }
.heart-card__totals { margin: 0; font-size: .9rem; color: var(--ink-soft); }

/* countdown */
.count-card { display: grid; gap: 1.1rem; text-align: center; align-content: center; }
.kicker { margin: 0; font-size: .75rem; letter-spacing: .25em; text-transform: uppercase; color: var(--ink-soft); }
.big-number { margin: .15rem 0 0; font-size: clamp(2.4rem, 7vw, 3.2rem); font-weight: 300; line-height: 1; font-variant-numeric: tabular-nums; }
.big-number small { font-size: .4em; color: var(--ink-soft); letter-spacing: .05em; }
.count-card hr { width: 60%; border: 0; border-top: 1px dashed #e3cfc4; margin: 0 auto; }
.count-card__label { margin: .35rem 0 0; font-family: var(--hand); font-size: 1.6rem; color: var(--berry-deep); }
.count-card__by { margin: .2rem 0 0; font-size: .8rem; color: var(--ink-soft); }
.linkish { border: 0; background: none; padding: 0; color: var(--berry-deep); text-decoration: underline dotted; text-underline-offset: 3px; font-size: .9rem; }
.count-form { display: grid; gap: .6rem; justify-items: center; }
.count-form[hidden] { display: none; }
.count-form .field { color: var(--ink); background: #fff; border-color: #e3cfc4; max-width: 16rem; letter-spacing: 0; }
.count-form .row { display: flex; gap: .5rem; flex-wrap: wrap; justify-content: center; }

/* album shelf */
.shelf { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 3rem 2rem; }
.cover { --r: 0deg; display: grid; justify-items: center; gap: .3rem; text-align: center; color: inherit; text-decoration: none; }
.cover__stack { position: relative; display: block; width: 82%; aspect-ratio: 4 / 5; margin-bottom: 1rem; transform: rotate(var(--r)); transition: transform .4s var(--ease-out); }
.cover__stack::before, .cover__stack::after { content: ''; position: absolute; inset: 0; background: #fff; border-radius: 3px; box-shadow: 0 10px 24px rgba(59, 43, 43, .12); }
.cover__stack::before { transform: rotate(-7deg) translate(-6px, 4px); }
.cover__stack::after { transform: rotate(5deg) translate(6px, 2px); }
.cover__photo { position: absolute; inset: 0; z-index: 1; padding: .7rem .7rem 2.4rem; background: #fff; border-radius: 3px; box-shadow: 0 14px 30px rgba(59, 43, 43, .16); }
.cover__photo img, .cover__empty { width: 100%; height: 100%; object-fit: cover; background: var(--blush); }
.cover__empty { display: grid; place-items: center; font-size: 3rem; color: #fff; }
.cover:hover .cover__stack { transform: rotate(0) translateY(-8px); }
.cover__label { font-family: var(--hand); font-size: 2.2rem; line-height: 1; color: var(--berry-deep); }
.cover__title { font-weight: 500; font-size: 1.15rem; }
.cover__dates { font-size: .85rem; color: var(--ink-soft); font-style: italic; }
.cover__meta { font-size: .8rem; letter-spacing: .08em; color: var(--ink-soft); }
.badge { display: inline-block; padding: .1rem .6rem; border-radius: 999px; background: var(--blush); color: var(--berry-deep); font-size: .72rem; letter-spacing: .12em; text-transform: uppercase; font-style: normal; }

/* open-when letters */
.ow-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 2rem 1.5rem; }
.ow { display: grid; justify-items: center; gap: .7rem; padding: 0; border: 0; background: none; text-align: center; }
.ow .mini-envelope { width: 100%; max-width: 210px; }
.ow:hover .mini-envelope { transform: translateY(-4px) rotate(-2deg); }
.ow__title { font-family: var(--hand); font-size: 1.55rem; line-height: 1.05; color: var(--ink); }
.ow__state { font-size: .72rem; letter-spacing: .14em; text-transform: uppercase; color: var(--ink-soft); }
.ow.is-opened .mini-envelope::before { transform: rotateX(180deg); }
.ow.is-opened .mini-envelope .seal { opacity: 0; }
.ow.is-opened .mini-envelope::after { content: ''; position: absolute; left: 10%; right: 10%; top: -18%; height: 60%; background: var(--paper); border-radius: 4px; z-index: -1; }
.ow.is-locked .mini-envelope { filter: grayscale(.5) brightness(.95); }
.ow.is-locked .seal { background: radial-gradient(circle at 35% 30%, #c9bfb7, #9c8f86 60%, #7d7069); box-shadow: 0 3px 0 #61564f, 0 8px 18px rgba(0, 0, 0, .2); }
.ow.wiggle .mini-envelope { animation: shake .5s; }

.letter-dialog { width: min(92vw, 40rem); max-height: 88svh; padding: 0; border: 0; background: none; overflow: visible; }
.letter-dialog::backdrop { background: rgba(27, 20, 48, .72); }
.letter-dialog .letter__paper { margin: 0; max-height: 88svh; overflow: auto; }
.letter-dialog h3 { margin: 0 0 36px; font-family: var(--hand); font-size: 2.1rem; line-height: 36px; color: var(--berry-deep); }
.letter-dialog__close { position: absolute; top: -.9rem; right: -.6rem; z-index: 2; width: 2.4rem; height: 2.4rem; border-radius: 50%; border: 0; background: var(--berry); color: #fff; font-size: 1.2rem; box-shadow: 0 6px 16px rgba(0, 0, 0, .25); }

/* toast */
.toast {
    position: fixed; z-index: 70; left: 50%; top: calc(1rem + env(safe-area-inset-top));
    max-width: min(92vw, 26rem);
    padding: .9rem 1.3rem;
    border-radius: 16px;
    background: var(--paper);
    box-shadow: 0 18px 40px rgba(27, 20, 48, .25);
    font-family: var(--hand); font-size: 1.5rem; text-align: center; color: var(--berry-deep);
    transform: translate(-50%, -160%);
    transition: transform .6s var(--ease-out);
}
.toast.is-shown { transform: translate(-50%, 0); }

/* single album page */
.album-hero { min-height: 62svh; display: grid; place-items: center; text-align: center; padding: 4.5rem 1.25rem 8rem; }
.album-hero .hero__inner { gap: .6rem; }
.album-hero__label { margin: 0; font-family: var(--hand); font-size: clamp(3.2rem, 12vw, 6rem); line-height: .9; color: #ff9aa6; }
.album-hero__dates { margin: 0; color: #e6d3dc; font-style: italic; }
.back { position: absolute; z-index: 3; top: 1rem; left: 1rem; padding: .5rem 1rem; border-radius: 999px; color: #fff3ea; text-decoration: none; font-size: .9rem; background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 233, 222, .25); }
.back:hover { background: rgba(255, 255, 255, .16); }
.pager { display: flex; justify-content: space-between; gap: 1rem; max-width: 72rem; margin: 0 auto; padding: 4rem 1.25rem 5rem; }
.pager a { color: var(--berry-deep); text-decoration: none; font-family: var(--hand); font-size: 1.7rem; }
.pager a:hover { text-decoration: underline; }

@media (max-width: 760px) {
    .clocks { grid-template-columns: 1fr; }
    .clocks__between { grid-auto-flow: column; align-items: center; }
    .clocks__line { width: 40px; }
    .duo { grid-template-columns: 1fr; }
}

@media (max-width: 560px) {
    .polaroids { column-gap: 1.2rem; }
    .polaroid { padding: .55rem .55rem 0; }
    .polaroid figcaption { font-size: 1.25rem; }
    .letter__paper { padding: 2rem 1.25rem 1.5rem 2.6rem; font-size: 1.4rem; }
    .letter__paper { background-position: 0 0, 0 1.2rem, 0 0; background-image:
        linear-gradient(90deg, transparent 1.8rem, rgba(200, 66, 77, .35) 1.8rem, rgba(200, 66, 77, .35) calc(1.8rem + 1px), transparent calc(1.8rem + 1px)),
        repeating-linear-gradient(180deg, transparent 0 35px, #eadbd0 35px 36px); }
    .lightbox figure { padding: 3.5rem .75rem 1.5rem; }
    .lightbox__nav { top: auto; bottom: calc(1rem + env(safe-area-inset-bottom)); margin: 0; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
    html.js .reveal { opacity: 1; transform: rotate(var(--r, 0deg)); }
}
</style>
@endverbatim
