<?php
$page_title = 'Your Ticket';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/qr.php';
require_login();

$ref = trim($_GET['ref'] ?? '');
if (!$ref) { header('Location: bookings.php'); exit; }

$st = db()->prepare("
    SELECT b.*, m.title movie_title, m.poster_url, m.pg_rating, m.duration_min,
           sh.show_date, sh.show_time,
           sc.screen_name, th.name theater,
           u.name user_name, u.email user_email
    FROM bookings b
    JOIN shows sh    ON sh.id = b.show_id
    JOIN movies m    ON m.id  = sh.movie_id
    JOIN screens sc  ON sc.id = sh.screen_id
    JOIN theaters th ON th.id = sc.theater_id
    JOIN users u     ON u.id  = b.user_id
    WHERE b.booking_ref = ? AND b.user_id = ?
");
$st->execute([$ref, $_SESSION['user_id']]);
$booking = $st->fetch();
if (!$booking) { header('Location: bookings.php'); exit; }

$seats_st = db()->prepare("
    SELECT se.row_label, se.seat_number, st.type_name
    FROM booking_seats bs
    JOIN seats se      ON se.id = bs.seat_id
    JOIN seat_types st ON st.id = se.seat_type_id
    WHERE bs.booking_id = (SELECT id FROM bookings WHERE booking_ref = ?)
    ORDER BY se.row_label, se.seat_number
");
$seats_st->execute([$ref]);
$seats       = $seats_st->fetchAll();
$seat_labels = implode(', ', array_map(fn($s) => $s['row_label'].$s['seat_number'], $seats));

// QR data — pure PHP, no API
$qr_text    = $booking['booking_ref'] . '|' . $booking['movie_title'] . '|' . $booking['theater'] . '|' . $booking['screen_name'] . '|' . $booking['show_date'] . '|' . date('h:i A', strtotime($booking['show_time'])) . '|' . $seat_labels . '|Rs.' . $booking['total_amount'];
$qr_img_src = qr_data_uri($qr_text, 140);

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ══════════════════════════════════════════════
   COMPACT TICKET — BookMyShow style
   Small, clean, no wasted space
   ══════════════════════════════════════════════ */

.ticket-page { padding: 24px 0 60px; }

.ticket-wrap {
  max-width: 380px;
  margin: 0 auto;
}

.tkt {
  background: #1c1c1c;
  border-radius: 10px;
  overflow: visible;
  border: 1px solid #2a2a2a;
  box-shadow: 0 12px 40px rgba(0,0,0,0.7);
}

/* ── Header band — red with movie info ── */
.tkt-head {
  background: #C0392B;
  border-radius: 10px 10px 0 0;
  padding: 14px 16px;
  display: flex;
  gap: 12px;
  align-items: center;
}
.tkt-poster {
  width: 44px;
  height: 58px;
  border-radius: 5px;
  object-fit: cover;
  flex-shrink: 0;
  border: 1px solid rgba(255,255,255,0.2);
}
.tkt-poster-placeholder {
  width: 44px;
  height: 58px;
  border-radius: 5px;
  background: rgba(0,0,0,0.3);
  border: 1px solid rgba(255,255,255,0.15);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  flex-shrink: 0;
}
.tkt-title {
  font-family: 'Syne', sans-serif;
  font-size: 15px;
  font-weight: 800;
  color: #fff;
  line-height: 1.2;
  margin-bottom: 3px;
}
.tkt-sub {
  font-family: 'Space Mono', monospace;
  font-size: 9px;
  color: rgba(255,255,255,0.65);
  letter-spacing: 0.08em;
  margin-bottom: 5px;
}
.tkt-chip {
  display: inline-block;
  background: rgba(0,0,0,0.25);
  color: rgba(255,255,255,0.8);
  font-family: 'Space Mono', monospace;
  font-size: 8px;
  padding: 2px 8px;
  border-radius: 10px;
  letter-spacing: 0.08em;
}

/* ── Body ── */
.tkt-body { background: #1c1c1c; padding: 0 16px 16px; }

/* Tear line with notches */
.tkt-tear {
  display: flex;
  align-items: center;
  margin: 0 -16px;
}
.tkt-notch {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #0a0a0a;
  flex-shrink: 0;
}
.tkt-dash {
  flex: 1;
  border-top: 1.5px dashed #2a2a2a;
}

/* QR block — large, centred */
.tkt-qr-block {
  text-align: center;
  padding: 14px 0 10px;
  border-bottom: 1px solid #242424;
}
.tkt-qr-img {
  width: 140px;
  height: 140px;
  background: #fff;
  padding: 6px;
  border-radius: 6px;
  display: inline-block;
  border: 2px solid #333;
}
.tkt-qr-label {
  font-family: 'Space Mono', monospace;
  font-size: 8px;
  color: #555;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  margin-top: 6px;
}
.tkt-ref {
  font-family: 'Space Mono', monospace;
  font-size: 11px;
  font-weight: 700;
  color: #CFB53B;
  letter-spacing: 0.12em;
  margin-top: 3px;
}

/* Screen + seat strip */
.tkt-screen-strip {
  background: rgba(207,181,59,0.07);
  border: 1px solid rgba(207,181,59,0.18);
  border-radius: 5px;
  padding: 8px 12px;
  margin: 10px 0;
  text-align: center;
}
.tkt-screen-name {
  font-family: 'Space Mono', monospace;
  font-size: 12px;
  font-weight: 700;
  color: #CFB53B;
  letter-spacing: 0.08em;
  margin-bottom: 2px;
}
.tkt-seats-name {
  font-family: 'Space Mono', monospace;
  font-size: 10px;
  color: #aaa;
  letter-spacing: 0.05em;
}

/* Detail rows */
.tkt-rows { padding: 4px 0; }
.tkt-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 0;
  border-bottom: 1px solid rgba(255,255,255,0.04);
  gap: 8px;
}
.tkt-row:last-child { border-bottom: none; }
.tkt-lbl {
  font-family: 'Space Mono', monospace;
  font-size: 9px;
  color: #555;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  flex-shrink: 0;
}
.tkt-val {
  font-family: 'Space Mono', monospace;
  font-size: 11px;
  font-weight: 700;
  color: #ccc;
  text-align: right;
}
.tkt-val.paid { color: #2ecc71; }

/* Total */
.tkt-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-top: 1px solid #2a2a2a;
  padding-top: 10px;
  margin-top: 6px;
}
.tkt-total-lbl {
  font-family: 'Space Mono', monospace;
  font-size: 10px;
  font-weight: 700;
  color: #666;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.tkt-total-amt {
  font-family: 'Space Mono', monospace;
  font-size: 17px;
  font-weight: 700;
  color: #CFB53B;
}

/* Note */
.tkt-note {
  font-family: 'Space Mono', monospace;
  font-size: 8px;
  color: #333;
  text-align: center;
  line-height: 1.7;
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px solid #222;
}

/* ── PRINT ── */
@media print {
  body              { background: #fff !important; }
  .no-print         { display: none !important; }
  .tkt              { border: 1.5px solid #000 !important; background: #fff !important; box-shadow: none !important; border-radius: 0 !important; max-width: 100%; }
  .tkt-head         { background: #333 !important; border-radius: 0 !important; }
  .tkt-title        { color: #fff !important; }
  .tkt-body         { background: #fff !important; }
  .tkt-qr-img       { border-color: #000 !important; width: 160px !important; height: 160px !important; }
  .tkt-ref          { color: #000 !important; }
  .tkt-screen-name  { color: #000 !important; }
  .tkt-total-amt    { color: #000 !important; }
  .tkt-val          { color: #000 !important; }
  .tkt-lbl          { color: #444 !important; }
  .tkt-note         { color: #888 !important; }
  .tkt-screen-strip { background: #f0f0f0 !important; border-color: #ccc !important; }
  .tkt-notch        { background: #fff !important; border: 1px solid #ccc; }
}
</style>

<div class="ticket-page">
<div class="container">

  <!-- Actions -->
  <div class="flex-between mb-16 no-print"
       style="max-width:380px;margin-left:auto;margin-right:auto">
    <a href="bookings.php" class="btn btn-ghost btn-sm">← BACK</a>
    <div class="flex gap-8">
      <?php if(is_admin()): ?>
      <button class="btn btn-outline btn-sm" onclick="openQRScanner()">📷 SCAN</button>
      <?php endif; ?>
      <button class="btn btn-gold btn-sm" onclick="window.print()">🖨 PRINT</button>
    </div>
  </div>

  <div class="ticket-wrap">
  <div class="tkt" id="ticket-main">

    <!-- Header -->
    <div class="tkt-head">
      <?php if(!empty($booking['poster_url'])): ?>
        <img src="<?= htmlspecialchars($booking['poster_url']) ?>"
             class="tkt-poster" alt=""
             onerror="this.style.display='none'">
      <?php else: ?>
        <div class="tkt-poster-placeholder">🎬</div>
      <?php endif; ?>
      <div>
        <div class="tkt-title"><?= htmlspecialchars($booking['movie_title']) ?></div>
        <div class="tkt-sub">
          <?= $booking['pg_rating'] ?> &nbsp;·&nbsp; <?= $booking['duration_min'] ?> min
        </div>
        <div class="tkt-chip">Tap to access</div>
      </div>
    </div>

    <div class="tkt-body">

      <!-- Tear line -->
      <div class="tkt-tear">
        <div class="tkt-notch"></div>
        <div class="tkt-dash"></div>
        <div class="tkt-notch"></div>
      </div>

      <!-- QR Code — pure PHP SVG, no API -->
      <div class="tkt-qr-block">
        <img src="<?= $qr_img_src ?>" class="tkt-qr-img" alt="QR">
        <div class="tkt-qr-label">Scan QR at entry</div>
        <div class="tkt-ref"><?= htmlspecialchars($booking['booking_ref']) ?></div>
      </div>

      <!-- Screen + Seats -->
      <div class="tkt-screen-strip">
        <div class="tkt-screen-name"><?= htmlspecialchars($booking['screen_name']) ?></div>
        <div class="tkt-seats-name"><?= htmlspecialchars($seat_labels) ?></div>
      </div>

      <!-- Details -->
      <div class="tkt-rows">
        <div class="tkt-row">
          <span class="tkt-lbl">Date</span>
          <span class="tkt-val"><?= date('D, d M Y', strtotime($booking['show_date'])) ?></span>
        </div>
        <div class="tkt-row">
          <span class="tkt-lbl">Show</span>
          <span class="tkt-val"><?= date('h:i A', strtotime($booking['show_time'])) ?></span>
        </div>
        <div class="tkt-row">
          <span class="tkt-lbl">Theater</span>
          <span class="tkt-val"><?= htmlspecialchars($booking['theater']) ?></span>
        </div>
        <div class="tkt-row">
          <span class="tkt-lbl">Tickets</span>
          <span class="tkt-val"><?= $booking['total_seats'] ?> ticket<?= $booking['total_seats']>1?'s':'' ?></span>
        </div>
        <div class="tkt-row">
          <span class="tkt-lbl">Name</span>
          <span class="tkt-val"><?= htmlspecialchars($booking['user_name']) ?></span>
        </div>
        <div class="tkt-row">
          <span class="tkt-lbl">Payment</span>
          <span class="tkt-val paid">✓ <?= strtoupper($booking['payment_method']) ?></span>
        </div>
      </div>

      <!-- Total -->
      <div class="tkt-total">
        <span class="tkt-total-lbl">Total Amount</span>
        <span class="tkt-total-amt">₹<?= number_format($booking['total_amount'],2) ?></span>
      </div>

      <!-- Footer -->
      <div class="tkt-note">
        Cancellation not available for this venue<br>
        Issued: <?= date('d M Y, h:i A', strtotime($booking['booked_at'])) ?><br>
        CINEMASTER PRO — CS GRADUATE PROJECT 2026
      </div>

    </div>
  </div>
  </div>

</div>
</div>

<!-- QR Scanner (Admin only) -->
<?php if(is_admin()): ?>
<div class="qr-scanner-overlay" id="qr-scanner">
  <div class="qr-scanner-box">
    <div class="qr-scanner-header">
      📷 QR TICKET SCANNER
      <button class="modal-close" onclick="closeQRScanner()">✕</button>
    </div>
    <div class="qr-video-wrap">
      <video id="qr-video" autoplay playsinline muted></video>
      <div class="qr-overlay-mask"></div>
      <div class="qr-scan-line"></div>
      <div class="qr-corners"><div class="qr-corner-br"></div></div>
    </div>
    <div class="qr-result">
      <div class="qr-result-label">Scan Result</div>
      <div class="qr-result-value" id="qr-result-text">Point camera at ticket QR code...</div>
      <div class="qr-status">
        <div class="qr-dot scanning" id="qr-dot"></div>
        <span class="qr-status-text" id="qr-status-text">Initialising camera...</span>
      </div>
    </div>
    <div class="qr-scanner-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeQRScanner()">CLOSE</button>
      <button class="btn btn-outline btn-sm" onclick="resetScanner()">↺ RESET</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
let qrStream = null, qrFrame = null, qrFound = false;
const video     = document.getElementById('qr-video');
const resText   = document.getElementById('qr-result-text');
const dot       = document.getElementById('qr-dot');
const statTxt   = document.getElementById('qr-status-text');

function openQRScanner() {
  document.getElementById('qr-scanner').classList.add('open');
  startCamera();
}
function closeQRScanner() {
  document.getElementById('qr-scanner').classList.remove('open');
  stopCamera();
}
function resetScanner() {
  qrFound = false;
  resText.textContent = 'Point camera at ticket QR code...';
  resText.className   = 'qr-result-value';
  dot.className       = 'qr-dot scanning';
  statTxt.textContent = 'Scanning...';
  if (!qrStream) startCamera();
  else qrFrame = requestAnimationFrame(scanFrame);
}
async function startCamera() {
  try {
    qrStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment', width: { ideal: 720 }, height: { ideal: 720 } }
    });
    video.srcObject = qrStream;
    await video.play();
    dot.className       = 'qr-dot scanning';
    statTxt.textContent = 'Scanning...';
    video.addEventListener('loadeddata', () => {
      qrFrame = requestAnimationFrame(scanFrame);
    }, { once: true });
  } catch(e) {
    dot.className       = 'qr-dot error';
    statTxt.textContent = 'Camera denied';
    resText.textContent = 'Allow camera access and try again.';
    resText.className   = 'qr-result-value error';
  }
}
function stopCamera() {
  if (qrStream) { qrStream.getTracks().forEach(t => t.stop()); qrStream = null; }
  if (qrFrame)  { cancelAnimationFrame(qrFrame); qrFrame = null; }
}
function scanFrame() {
  if (!qrStream || qrFound) return;
  if (video.readyState < video.HAVE_ENOUGH_DATA) {
    qrFrame = requestAnimationFrame(scanFrame); return;
  }
  const c = document.createElement('canvas');
  c.width = video.videoWidth; c.height = video.videoHeight;
  c.getContext('2d').drawImage(video, 0, 0);
  const id   = c.getContext('2d').getImageData(0, 0, c.width, c.height);
  const code = jsQR(id.data, id.width, id.height, { inversionAttempts: 'dontInvert' });
  if (code) {
    qrFound = true; stopCamera();
    dot.className       = 'qr-dot found';
    statTxt.textContent = '✓ QR Detected!';
    // Parse pipe-separated data
    const parts = code.data.split('|');
    if (parts.length >= 6) {
      resText.className = 'qr-result-value success';
      resText.innerHTML =
        '<strong>' + (parts[0]||'') + '</strong><br>' +
        '🎬 ' + (parts[1]||'') + '<br>' +
        '🏛 ' + (parts[2]||'') + '<br>' +
        '📺 ' + (parts[3]||'') + '<br>' +
        '📅 ' + (parts[4]||'') + ' ' + (parts[5]||'') + '<br>' +
        '💺 ' + (parts[6]||'') + '<br>' +
        (parts[7] ? parts[7] : '');
    } else {
      resText.className   = 'qr-result-value';
      resText.textContent = code.data;
    }
  } else {
    qrFrame = requestAnimationFrame(scanFrame);
  }
}
document.getElementById('qr-scanner').addEventListener('click', function(e) {
  if (e.target === this) closeQRScanner();
});
</script>
<?php endif; ?>

<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>