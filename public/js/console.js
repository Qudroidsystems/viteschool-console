(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = $('meta[name=csrf]').content;
  const post = (url, data) => fetch(url, {
    method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(data || {}),
  }).then(async r => {
    if (r.status === 401 || r.status === 419) { location.reload(); throw new Error('Please sign in again.'); }
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.message || 'That did not work. Try again.');
    return j;
  });

  const side = $('.side'), menu = $('.menu');
  menu.onclick = () => menu.setAttribute('aria-expanded', side.classList.toggle('open'));

  // A logo that cannot load becomes the school's initials
  $$('img.logo').forEach(img => {
    const swap = () => { const s = document.createElement('span'); s.className = img.className; s.textContent = img.dataset.initials; img.replaceWith(s); };
    if (img.complete && !img.naturalWidth) swap(); else img.onerror = swap;
  });

  $$('[data-print]').forEach(b => { b.onclick = () => print(); });

  // Reports: only the choices that the chosen report uses
  const picks = $$('.rep [name=kind]');
  const fit = () => { const k = picks.find(p => p.checked); $$('.rep [data-for]').forEach(d => { d.hidden = !k || !d.dataset.for.split(' ').includes(k.value); }); };
  picks.forEach(p => { p.onchange = fit; }); fit();

  // ── Statistics come alive when they are first seen. Papers, print and "reduce motion" stay still ──
  let still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  try { still = still || !!sessionStorage.getItem('still'); sessionStorage.removeItem('still'); } catch (e) { /* no storage: animate */ }
  const counting = new Map();
  const count = el => {
    const text = el.textContent, m = text.match(/^([-+₦]*)(\d[\d,]*)(\.\d+)?(%| GB)?$/);
    if (!m) return;
    const to = +m[2].replace(/,/g, ''), ms = 900; let t0;
    if (!to) return;
    el.setAttribute('aria-label', text); el.style.minWidth = el.offsetWidth + 'px'; counting.set(el, text);
    const step = t => {
      if (!counting.has(el)) return;
      t0 ??= t; const k = Math.min(1, (t - t0) / ms);
      if (k === 1) return settle(el);
      el.textContent = m[1] + Math.round(to * (1 - (1 - k) ** 3)).toLocaleString('en') + (m[4] || '');
      requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  const settle = el => { el.textContent = counting.get(el); counting.delete(el); el.style.minWidth = ''; el.removeAttribute('aria-label'); };
  const moving = still ? [] : $$('.nums b,.bars em,.bars .fill,.split,.rows tbody tr,.facts dd,.chart').filter(el => !el.closest('.paper'));
  const alive = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return;
    alive.unobserve(e.target); e.target.classList.remove('pre');
    if (e.target.matches('.nums b,.bars em,.facts dd')) count(e.target);
    else { e.target.classList.add('go'); setTimeout(() => e.target.classList.remove('go'), 1500); } // once, not on every redraw
  }));
  moving.forEach(el => { if (!el.matches('.nums b,.bars em,.facts dd')) el.classList.add('pre'); alive.observe(el); });
  addEventListener('beforeprint', () => { [...counting.keys()].forEach(settle); moving.forEach(el => el.classList.remove('pre', 'go')); });

  // Removing asks for a second press
  document.addEventListener('submit', e => {
    const b = $('[data-sure]', e.target);
    if (!b || b.dataset.armed) return;
    e.preventDefault();
    b.dataset.armed = 1; const was = b.textContent;
    b.textContent = b.dataset.sure;
    setTimeout(() => { delete b.dataset.armed; b.textContent = was; }, 6000);
  });

  // ── Old numbers: ask each portal again, then show the result once ──
  const main = $('.main[data-refresh]'), urls = main ? JSON.parse(main.dataset.refresh || '[]') : [];
  if (urls.length) {
    const word = $('[data-refreshing]'); if (word) word.hidden = false;
    let busy = false;
    document.addEventListener('focusin', e => { if (e.target.matches('input,textarea,select')) busy = true; });
    // One school at a time: every check holds a PHP process, and hosting limits how many may run at once
    (async () => {
      let fresh = false;
      for (const u of urls) {
        try { if ((await post(u)).checked) fresh = true; } catch (e) { /* one school must not stop the others */ }
      }
      if (word) word.hidden = true;
      if (!busy && !$('dialog[open]') && fresh) { try { sessionStorage.setItem('still', '1'); } catch (e) { /* only skips an effect */ } location.reload(); }
    })();
  }

  // ── Switches ──
  let timer;
  const say = (text, bad) => {
    const n = $('.note'); n.textContent = text; n.className = 'note' + (bad ? ' no' : ''); n.hidden = false;
    clearTimeout(timer); timer = setTimeout(() => { n.hidden = true; }, bad ? 9000 : 4000);
  };
  const ask = (name, where) => new Promise(done => {
    const d = $('#ask');
    $('h2', d).textContent = `Switch off ${name}?`;
    $('p', d).textContent = `It stops working for ${where} straight away, on the portal and in the app. Nothing is deleted.`;
    $('#why').value = ''; d.returnValue = 'no';
    d.onclose = () => done(d.returnValue === 'yes' ? { note: $('#why').value.trim() } : null);
    d.showModal();
  });
  const cell = (key, id) => $(`[data-switch="${key}"][data-school="${id}"]`);
  const show = (box, on, waiting) => {
    box.checked = on;
    const w = $('[data-word]', box.parentElement);
    w.textContent = waiting ? 'Waiting' : on ? 'On' : 'Off'; w.classList.toggle('wait', waiting);
  };
  const go = async (key, name, on, boxes, note) => {
    boxes.forEach(b => { b.classList.add('busy'); b.disabled = true; });
    try {
      const { schools } = await post(switchUrl, { key, on, note, schools: boxes.map(b => +b.dataset.school) });
      schools.forEach(s => { const b = cell(key, s.id); if (b) show(b, s.on, s.waiting); });
      const held = schools.filter(s => s.problem), done = schools.filter(s => !s.problem);
      if (held.length) say(held.map(s => `${s.name}: ${s.problem}${s.waiting ? ' The console will keep trying.' : ''}`).join(' '), true);
      else say(`${name} is ${on ? 'on' : 'off'} for ${done.length === 1 ? done[0].name : done.length + ' schools'}.`);
    } catch (e) {
      boxes.forEach(b => show(b, b.dataset.was === '1', false)); say(e.message, true);
    }
    boxes.forEach(b => { b.classList.remove('busy'); b.disabled = false; b.dataset.was = b.checked ? 1 : 0; });
  };
  const switchUrl = new URL($('.side a[href$="/features"]').href).pathname + '/switch';
  $$('[data-switch]').forEach(b => {
    b.dataset.was = b.checked ? 1 : 0;
    b.onchange = async () => {
      const on = b.checked; let note = '';
      if (!on) {
        b.checked = true; // stays on until they say yes
        const yes = await ask(b.dataset.name, b.dataset.where);
        b.focus();
        if (!yes) return;
        note = yes.note; b.checked = false;
      }
      go(b.dataset.switch, b.dataset.name, on, [b], note);
    };
  });
  $$('[data-all]').forEach(a => {
    a.onclick = async () => {
      const on = a.dataset.on === '1', boxes = $$(`[data-switch="${a.dataset.all}"]`).filter(b => !b.disabled && b.checked !== on);
      if (!boxes.length) return say(`${a.dataset.name} is already ${on ? 'on' : 'off'} everywhere it can be changed.`);
      let note = '';
      if (!on) {
        const yes = await ask(a.dataset.name, boxes.length === 1 ? boxes[0].dataset.where : boxes.length + ' schools');
        if (!yes) return; note = yes.note;
      }
      go(a.dataset.all, a.dataset.name, on, boxes, note);
    };
  });

  // ── Small tooltips on bars ──
  const bubble = document.createElement('div'); bubble.className = 'tip'; bubble.hidden = true; document.body.append(bubble);
  $$('[data-tip]').forEach(el => {
    const on = () => {
      bubble.textContent = el.dataset.tip; bubble.hidden = false;
      const r = el.getBoundingClientRect(), w = bubble.offsetWidth;
      bubble.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left + Math.min(r.width, 240) / 2 - w / 2)) + scrollX + 'px';
      bubble.style.top = r.top + scrollY - bubble.offsetHeight - 6 + 'px';
    }, off = () => { bubble.hidden = true; };
    el.addEventListener('pointerenter', on); el.addEventListener('pointerleave', off); el.addEventListener('focus', on); el.addEventListener('blur', off);
  });

  // ── Line charts ──
  const NS = 'http://www.w3.org/2000/svg';
  const make = (tag, attrs, to, text) => { const n = document.createElementNS(NS, tag); for (const k in attrs) n.setAttribute(k, attrs[k]); if (text !== undefined) n.textContent = text; if (to) to.append(n); return n; };
  const nice = max => { const p = 10 ** Math.floor(Math.log10(max || 1)); return [1, 2, 2.5, 5, 10].map(m => m * p).find(s => max / s <= 4) || p * 10; };
  const draw = box => {
    const d = JSON.parse(box.dataset.lines), W = box.clientWidth, H = 250, n = d.terms.length, unit = d.unit || '';
    if (!W) return;
    const colour = i => d.slots[i] ? `var(--s${d.slots[i]})` : 'var(--navy)';
    const all = d.lines.flatMap(l => l.values).filter(v => v !== null), step = unit === '%' ? 25 : Math.max(1, nice(Math.max(...all, 1)));
    const top = unit === '%' ? 100 : Math.ceil(Math.max(...all, 1) / step) * step;
    const L = String(top.toLocaleString() + unit).length * 7.5 + 12, R = 48, T = 12, B = 30;
    const x = i => L + (n === 1 ? 0 : i * (W - L - R) / (n - 1)), y = v => T + (H - T - B) * (1 - v / top);
    box.replaceChildren();
    const svg = make('svg', { viewBox: `0 0 ${W} ${H}`, height: H, 'aria-hidden': true }, box);
    for (let v = 0; v <= top + 1e-9; v += step) {
      make('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), stroke: v ? 'var(--grid)' : '#c2cbd8' }, svg);
      make('text', { x: L - 8, y: y(v) + 4, 'text-anchor': 'end' }, svg, v.toLocaleString() + unit);
    }
    const every = Math.ceil(n / Math.max(1, Math.floor((W - L - R) / 74)));
    d.terms.forEach((t, i) => { if ((n - 1 - i) % every === 0) make('text', { x: x(i), y: H - 8, 'text-anchor': 'middle' }, svg, t.label); });
    const cross = make('line', { y1: T, y2: H - B, stroke: '#8b9bb2', visibility: 'hidden' }, svg), ends = [];
    d.lines.forEach((l, s) => {
      let path = '', pen = false;
      l.values.forEach((v, i) => { if (v === null) { pen = false; return; } path += `${pen ? 'L' : 'M'}${x(i).toFixed(1)} ${y(v).toFixed(1)}`; pen = true; });
      if (d.lines.length === 1) make('path', { class: 'area', d: `${path}L${x(n - 1)} ${y(0)}L${x(l.values.findIndex(v => v !== null))} ${y(0)}Z`, fill: colour(s), opacity: .1 }, svg);
      make('path', { class: 'line', pathLength: 1, d: path, fill: 'none', stroke: colour(s), 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }, svg);
      const last = l.values.findLastIndex(v => v !== null);
      if (last >= 0) { make('circle', { cx: x(last), cy: y(l.values[last]), r: 4.5, fill: colour(s), stroke: '#fff', 'stroke-width': 2 }, svg); ends.push({ v: l.values[last], at: y(l.values[last]), x: x(last) }); }
    });
    // The last value is written beside its dot unless two would touch
    ends.sort((a, b) => a.at - b.at).reduce((prev, e) => { if (e.at - prev < 15) return prev; make('text', { x: e.x + 9, y: e.at + 4.5, class: 'endt' }, svg, e.v.toLocaleString() + unit); return e.at; }, -99);

    const tip = document.createElement('div'); tip.className = 'tip'; tip.hidden = true; box.append(tip);
    const marks = make('g', {}, svg); let now = -1;
    const at = i => {
      now = i; marks.replaceChildren(); tip.replaceChildren();
      cross.setAttribute('x1', x(i)); cross.setAttribute('x2', x(i)); cross.setAttribute('visibility', 'visible');
      const p = document.createElement('p'); p.textContent = d.terms[i].full; tip.append(p);
      d.lines.forEach((l, s) => {
        if (l.values[i] === null) return;
        make('circle', { cx: x(i), cy: y(l.values[i]), r: 4.5, fill: colour(s), stroke: '#fff', 'stroke-width': 2 }, marks);
        const row = document.createElement('div'), k = document.createElement('i'), b = document.createElement('b'); k.style.background = colour(s); b.textContent = l.values[i].toLocaleString() + unit;
        row.append(k, b, document.createTextNode(l.name)); tip.append(row);
      });
      tip.hidden = false;
      const w = tip.offsetWidth; tip.style.left = (x(i) + 14 + w > W ? Math.max(0, x(i) - w - 14) : x(i) + 14) + 'px'; tip.style.top = T + 'px';
    };
    const hide = () => { now = -1; marks.replaceChildren(); cross.setAttribute('visibility', 'hidden'); tip.hidden = true; };
    svg.onpointermove = svg.onpointerdown = e => at(Math.max(0, Math.min(n - 1, Math.round((e.clientX - svg.getBoundingClientRect().left - L) / ((W - L - R) / Math.max(1, n - 1))))));
    svg.onpointerleave = hide; box.onblur = hide;
    box.onkeydown = e => { const move = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (move) { e.preventDefault(); at(now < 0 ? n - 1 : Math.max(0, Math.min(n - 1, now + move))); } if (e.key === 'Escape') hide(); };
  };
  const seen = new ResizeObserver(es => es.forEach(e => { if (e.target.dataset.w !== String(e.target.clientWidth)) { e.target.dataset.w = e.target.clientWidth; draw(e.target); } }));
  $$('[data-lines]').forEach(b => seen.observe(b));
})();
