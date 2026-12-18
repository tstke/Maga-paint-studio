const $ = s => document.querySelector(s), root = document.documentElement;
$('#theme').onclick = () => {
  const dark = root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
  root.dataset.theme = dark ? 'light' : 'dark';
  try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
};
document.addEventListener('submit', ev => {
  const f = ev.target;
  if (f.dataset.confirm && !confirm(f.dataset.confirm)) return ev.preventDefault();
  if (f.method === 'post') setTimeout(() => f.querySelectorAll('[type=submit]').forEach(b => b.disabled = true));
});
document.addEventListener('reset', ev => { if (!confirm('Clear the form?')) return ev.preventDefault(); if (ev.target.id === 'planform') setTimeout(() => ev.target.dispatchEvent(new Event('input'))); });
$('#print')?.addEventListener('click', () => print());
$('#errors')?.focus();

const plan = $('#planform');
if (plan) {
  const rates = JSON.parse(plan.dataset.rates), f = plan.elements;
  const up = v => Math.ceil(Number(v.toFixed(4)) * 10) / 10;
  const live = () => {
    const direct = f.mode.value === 'area';
    $('#dims').hidden = direct; $('#direct').hidden = !direct;
    const a = direct ? +f.area.value : f.length.value * f.width.value, c = rates.coverage[f.surface.value];
    $('#live').textContent = a > 0 && c ? `Area ${a.toFixed(2)} m², paint about ${up(a * f.coats.value / c * rates.waste).toFixed(1)} L` : '';
    $('#count').textContent = f.notes.value.length + ' / 1000';
  };
  const sync = (a, b) => a.addEventListener('input', () => { if (/^#[0-9a-f]{6}$/i.test(a.value)) b.value = a.value; });
  sync(f.picker, f.hex); sync(f.hex, f.picker);
  plan.addEventListener('input', live); live();
}

const mix = $('#mixform');
if (mix) {
  const keys = ['white', 'black', 'red', 'yellow', 'blue'], bases = ['F4F4F0', '222222', 'C8202F', 'F7D308', '1F4FA8'];
  const lin = s => s <= .04045 ? s / 12.92 : ((s + .055) / 1.055) ** 2.4;
  const srgb = m => m <= .0031308 ? m * 12.92 : 1.055 * m ** (1 / 2.4) - .055;
  const draw = () => {
    const p = keys.map(k => +mix.elements[k].value || 0), sum = p.reduce((a, b) => a + b, 0);
    $('#save').disabled = !sum;
    if (!sum) { $('#recipe').textContent = 'Add some paint to see a recipe.'; return; }
    const hex = '#' + [0, 1, 2].map(ch => {
      const m = Math.exp(p.reduce((t, v, i) => t + v / sum * Math.log(Math.max(.02, lin(parseInt(bases[i].substr(ch * 2, 2), 16) / 255))), 0));
      return Math.round(srgb(m) * 255).toString(16).padStart(2, '0');
    }).join('').toUpperCase();
    const raw = p.map(v => v * 1000 / sum), pc = raw.map(Math.floor);
    raw.map((r, i) => [r - pc[i], i]).sort((a, b) => b[0] - a[0]).slice(0, 1000 - pc.reduce((a, b) => a + b, 0)).forEach(x => pc[x[1]]++);
    const total = +mix.elements.total.value || 0;
    $('#shade').setAttribute('fill', hex);
    $('#hex').textContent = hex;
    $('#rgb').textContent = 'RGB ' + [1, 3, 5].map(i => parseInt(hex.substr(i, 2), 16)).join(', ');
    $('#recipe').textContent = keys.map((k, i) => {
      if (!p[i]) return '';
      const l = total * pc[i] / 1000;
      return `${k}: ${(pc[i] / 10).toFixed(1)}%, ${l < 1 ? Math.round(l * 1000) + ' ml' : l.toFixed(2) + ' L'}`;
    }).filter(Boolean).join('\n');
  };
  mix.addEventListener('input', ev => {
    const n = ev.target.dataset.pair;
    if (n) mix.querySelectorAll(`[data-pair=${n}]`).forEach(x => x.value = ev.target.value);
    draw();
  });
  mix.addEventListener('reset', ev => setTimeout(() => {
    if (ev.defaultPrevented) return;
    mix.querySelectorAll('[data-pair]').forEach(x => x.value = 0);
    mix.elements.name.value = '';
    mix.elements.total.value = 1;
    draw();
  }));
  $('#copy').onclick = async () => {
    const h = $('#hex').textContent;
    try { await navigator.clipboard.writeText(h); $('#copy').textContent = 'Copied'; }
    catch (e) { prompt('Copy this colour', h); }
  };
  draw();
}
