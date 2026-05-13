/* ============================================================
   CineMaster Pro — Main JS
   200-seat map support | Max 10 seats per booking
   ============================================================ */

// ── SEAT SELECTION ────────────────────────────────────────
const selectedSeats = {};   // { seatId: { label, price, type } }
const MAX_SEATS = 30;

function toggleSeat(el, seatId, label, price, type) {
  if (el.classList.contains('booked')) return;

  if (el.classList.contains('selected')) {
    // Deselect
    el.classList.remove('selected');
    el.classList.add(type);
    delete selectedSeats[seatId];
  } else {
    // Check max cap
    if (Object.keys(selectedSeats).length >= MAX_SEATS) {
      flashMaxWarning();
      return;
    }
    // Select
    el.classList.remove(type);
    el.classList.add('selected');
    selectedSeats[seatId] = { label, price: parseFloat(price), type };
  }
  updateSummary();
}

function flashMaxWarning() {
  const btn = document.getElementById('confirm-btn');
  if (!btn) return;
  const orig = btn.textContent;
  btn.textContent = '⚠ MAX ' + MAX_SEATS + ' SEATS!';
  btn.style.background = 'var(--red)';
  btn.style.borderColor = 'var(--red)';
  btn.style.color = '#fff';
  setTimeout(() => {
    btn.textContent = orig;
    btn.style.background = '';
    btn.style.borderColor = '';
    btn.style.color = '';
  }, 1800);
}

function updateSummary() {
  const ids    = Object.keys(selectedSeats);
  const labels = Object.values(selectedSeats).map(s => s.label);
  const subtotal = parseFloat(Object.values(selectedSeats).reduce((a, s) => a + s.price, 0).toFixed(2));
  const fee      = parseFloat((subtotal * 0.02).toFixed(2));
  const grand    = parseFloat((subtotal + fee).toFixed(2));

  const el = (id) => document.getElementById(id);

  // Show seat labels — wrap nicely for many seats
  if (el('sel-seats-text')) {
    el('sel-seats-text').textContent = labels.length ? labels.join(', ') : '—';
  }
  if (el('sel-count'))    el('sel-count').textContent    = ids.length;
  if (el('sel-subtotal')) el('sel-subtotal').textContent = '₹' + subtotal.toFixed(2);
  if (el('sel-fee'))      el('sel-fee').textContent      = '₹' + fee.toFixed(2);
  if (el('sel-total'))    el('sel-total').textContent    = '₹' + grand.toFixed(2);
  if (el('hidden-seats')) el('hidden-seats').value       = ids.join(',');
  if (el('hidden-total')) el('hidden-total').value       = grand;
  if (el('hidden-fee'))   el('hidden-fee').value         = fee;

  const btn = el('confirm-btn');
  if (btn) {
    btn.disabled = ids.length === 0;
    if (ids.length > 0) {
      btn.textContent = 'CONFIRM ' + ids.length + ' SEAT' + (ids.length > 1 ? 'S' : '');
    } else {
      btn.textContent = 'CONFIRM BOOKING';
    }
  }

  // Update seat counter badge if present
  const counter = el('seat-select-count');
  if (counter) counter.textContent = ids.length + ' / ' + MAX_SEATS;
}

// ── MODAL ─────────────────────────────────────────────────
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
  }
});

// ── FILTER (movies page) ──────────────────────────────────
function applyFilters() {
  const genre  = (document.getElementById('filter-genre')?.value  || '').trim();
  const lang   = (document.getElementById('filter-lang')?.value   || '').trim();
  const rating = document.getElementById('filter-rating')?.value  || '';
  const status = (document.getElementById('filter-status')?.value || '').trim();
  const search = (document.getElementById('filter-search')?.value || '').toLowerCase().trim();

  let visible = 0;
  document.querySelectorAll('.movie-card').forEach(card => {
    const cGenre  = card.dataset.genre  || '';
    const cLang   = card.dataset.lang   || '';
    const cRating = parseFloat(card.dataset.rating || 0);
    const cStatus = card.dataset.status || '';
    const cTitle  = (card.dataset.title || '').toLowerCase();

    let show = true;
    if (genre  && cGenre  !== genre)             show = false;
    if (lang   && cLang   !== lang)              show = false;
    if (rating && cRating < parseFloat(rating))  show = false;
    if (status && cStatus !== status)            show = false;
    if (search && !cTitle.includes(search))      show = false;

    card.style.display = show ? '' : 'none';
    if (show) visible++;
  });

  const countEl = document.getElementById('movie-count');
  if (countEl) countEl.textContent = visible;
}

// ── PRINT TICKET ──────────────────────────────────────────
function printTicket(bookingId) {
  const el = document.getElementById('print-area-' + bookingId);
  if (!el) return;

  const win = window.open('', '_blank', 'width=700,height=560');
  win.document.write(`<!DOCTYPE html>
<html>
<head>
  <title>Ticket — CineMaster Pro</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background: #fff;
      color: #000;
      font-family: 'Space Mono', monospace;
      padding: 28px;
    }
    .t-brand {
      font-family: 'Syne', sans-serif;
      font-size: 16px;
      font-weight: 800;
      letter-spacing: .06em;
      border-bottom: 3px solid #000;
      padding-bottom: 10px;
      margin-bottom: 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .t-ref { font-size: 11px; letter-spacing: .12em; }
    .t-title { font-family: 'Syne', sans-serif; font-size: 22px; font-weight: 800; margin-bottom: 4px; }
    .t-venue { font-size: 10px; letter-spacing: .08em; color: #444; margin-bottom: 16px; }
    .t-fields {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 14px;
      margin-bottom: 16px;
      border-top: 1px solid #ccc;
      border-bottom: 1px solid #ccc;
      padding: 14px 0;
    }
    .t-field label {
      display: block;
      font-size: 8px;
      letter-spacing: .15em;
      text-transform: uppercase;
      color: #666;
      margin-bottom: 3px;
    }
    .t-field .val { font-size: 12px; font-weight: 700; }
    .t-seats-box {
      border: 2px solid #000;
      padding: 12px 16px;
      margin-bottom: 14px;
      text-align: center;
    }
    .t-seats-lbl { font-size: 9px; letter-spacing: .15em; text-transform: uppercase; color: #555; margin-bottom: 4px; }
    .t-seats-val { font-size: 16px; font-weight: 700; letter-spacing: .1em; }
    .t-bar { text-align: center; font-size: 30px; letter-spacing: .1em; color: #222; margin-bottom: 4px; font-family: monospace; }
    .t-barcode-txt { text-align: center; font-size: 10px; letter-spacing: .08em; color: #555; }
    .t-footer { margin-top: 14px; font-size: 9px; color: #888; display: flex; justify-content: space-between; border-top: 1px solid #ccc; padding-top: 8px; }
    .t-status { display: inline-block; background: #000; color: #fff; font-size: 9px; padding: 2px 8px; letter-spacing: .1em; margin-top: 2px; }
  </style>
</head>
<body>
  ${el.innerHTML}
  <script>
    window.onload = function() {
      window.print();
      setTimeout(function() { window.close(); }, 1000);
    };
  <\/script>
</body>
</html>`);
  win.document.close();
}

// ── AUTO-DISMISS ALERTS ────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    document.querySelectorAll('.alert').forEach(el => {
      el.style.transition = 'opacity 0.5s ease';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    });
  }, 4500);

  // Seat counter badge init
  const counter = document.getElementById('seat-select-count');
  if (counter) counter.textContent = '0 / ' + MAX_SEATS;
});
