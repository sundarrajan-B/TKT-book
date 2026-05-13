<?php
$page_title = 'Select Seats';
require_once __DIR__ . '/includes/auth.php';
require_login();

$show_id = (int)($_GET['show'] ?? 0);
if (!$show_id) { header('Location: index.php'); exit; }

$st = db()->prepare("
    SELECT s.*, m.title movie_title, m.poster_url, m.duration_min, m.pg_rating,
           sc.screen_name, sc.id screen_id, sc.total_rows, sc.seats_per_row, th.name theater
    FROM shows s
    JOIN movies m   ON m.id  = s.movie_id
    JOIN screens sc ON sc.id = s.screen_id
    JOIN theaters th ON th.id = sc.theater_id
    WHERE s.id = ?
");
$st->execute([$show_id]);
$show = $st->fetch();
if (!$show || $show['status'] === 'cancelled') { header('Location: index.php'); exit; }

$seats_st = db()->prepare("
    SELECT se.*, st.type_name, st.price,
           CASE WHEN bs.id IS NOT NULL THEN 1 ELSE 0 END AS is_booked
    FROM seats se
    JOIN seat_types st ON st.id = se.seat_type_id
    LEFT JOIN booking_seats bs ON bs.seat_id = se.id
        AND bs.booking_id IN (
            SELECT id FROM bookings WHERE show_id = ? AND booking_status = 'confirmed'
        )
    WHERE se.screen_id = ?
    ORDER BY se.row_label, se.seat_number
");
$seats_st->execute([$show_id, $show['screen_id']]);
$all_seats = $seats_st->fetchAll();

$total_seats  = count($all_seats);
$booked_count = count(array_filter($all_seats, fn($s) => $s['is_booked']));
$avail_count  = $total_seats - $booked_count;

$by_row = [];
foreach ($all_seats as $s) { $by_row[$s['row_label']][] = $s; }
$max_cols = 20;

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ══════════════════════════════════════════════
   CINEMA SEAT MAP — Matches uploaded reference
   Real 3D chair look: rounded back + cushion
   Colors: Green=Standard, Red=Premium, Gold=Recliner
   ══════════════════════════════════════════════ */

   .booking-layout {
  display: grid;
  grid-template-columns: 1fr 280px;
  gap: 16px;
  align-items: start;
}

.seat-scroll {
  overflow-x: auto;
  overflow-y: hidden;
  padding-bottom: 12px;
  scrollbar-width: thin;
  scrollbar-color: #333 #111;
  width: 100%;
}
.seat-scroll::-webkit-scrollbar { height: 4px; }
.seat-scroll::-webkit-scrollbar-thumb { background: #333; border-radius: 2px; }

.seat-inner {
  min-width: 700px;
  width: 100%;
  padding: 0 8px 16px;
}

.cinema-screen { text-align: center; margin-bottom: 20px; }
.cinema-screen-bar {
  display: inline-block;
  width: 80%;
  background: #ffffff;
  color: #000;
  font-family: 'Space Mono', monospace;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.3em;
  padding: 9px 0 13px;
  border-radius: 0 0 50% 50% / 0 0 16px 16px;
  box-shadow: 0 4px 24px rgba(255,255,255,0.1);
}
.cinema-screen-glow {
  height: 5px; width: 55%;
  margin: 3px auto 0;
  background: rgba(255,255,255,0.06);
  border-radius: 50%; filter: blur(6px);
}

/* Column numbers */
.col-num-row {
  display: flex; align-items: center;
  justify-content: center;
  padding-bottom: 3px;
}
.col-num-spacer { width: 28px; flex-shrink: 0; }
.col-num-cell {
  font-family: 'Space Mono', monospace;
  font-size: 8px; color: #444;
  text-align: center; flex-shrink: 0;
  /* width set dynamically by seat width */
}
.col-num-aisle { flex-shrink: 0; }

/* Seat grid */
.seat-grid { display: flex; flex-direction: column; gap: 4px; }

.s-row {
  display: flex; align-items: flex-end;
  justify-content: center;
}

.s-row-label, .s-row-label-r {
  font-family: 'Space Mono', monospace;
  font-size: 10px; font-weight: 700; color: #666;
  width: 24px; min-width: 24px;
  flex-shrink: 0;
}
.s-row-label   { text-align: right; padding-right: 4px; }
.s-row-label-r { text-align: left;  padding-left: 4px; }

.s-aisle { flex-shrink: 0; }

/* ── SEAT — 3D Cinema Chair ── */
.seat {
  position: relative;
  cursor: pointer;
  flex-shrink: 0;
  user-select: none;
  transition: transform 0.1s ease, filter 0.1s ease;
  /* Width/height set by JS based on available space */
}
.seat:hover:not(.booked) {
  transform: translateY(-3px) scale(1.06);
  filter: brightness(1.3);
  z-index: 10;
}

.s-arm-l, .s-arm-r {
  position: absolute;
  border-radius: 2px 2px 3px 3px;
  transition: background 0.1s;
}
.s-arm-l { left: 0; }
.s-arm-r { right: 0; }

.seat.standard .s-back  { background: #2ecc71; }
.seat.standard .s-base  { background: #27ae60; }
.seat.standard .s-arm-l,
.seat.standard .s-arm-r { background: #1e8449; }

/* Premium — RED (rows C–F) like middle in Image 1 */
.seat.premium .s-back   { background: #e74c3c; }
.seat.premium .s-base   { background: #c0392b; }
.seat.premium .s-arm-l,
.seat.premium .s-arm-r  { background: #96281b; }

/* Recliner — ORANGE/GOLD (rows A–B) like bottom in Image 1 */
.seat.recliner .s-back  { background: #e67e22; }
.seat.recliner .s-base  { background: #d35400; }
.seat.recliner .s-arm-l,
.seat.recliner .s-arm-r { background: #a04000; }

/* Selected — bright gold */
.seat.selected .s-back  { background: #f1c40f !important; }
.seat.selected .s-base  { background: #d4ac0d !important; }
.seat.selected .s-arm-l,
.seat.selected .s-arm-r { background: #9a7d0a !important; }
.seat.selected .s-num   { color: rgba(0,0,0,0.7) !important; }
.seat.selected {
  transform: translateY(-3px);
  filter: drop-shadow(0 0 5px rgba(241,196,15,0.8));
}

/* Booked — very dark */
.seat.booked {
  opacity: 0.2;
  cursor: not-allowed !important;
  filter: grayscale(1) brightness(0.4);
}
.seat.booked .s-back  { background: #111 !important; }
.seat.booked .s-base  { background: #0a0a0a !important; }
.seat.booked .s-arm-l,
.seat.booked .s-arm-r { background: #080808 !important; }
.seat.booked:hover { transform: none !important; filter: grayscale(1) brightness(0.4) !important; }

/* Zone separator */
.zone-sep {
  display: flex; align-items: center;
  gap: 8px; margin: 4px 0 2px;
}
.zone-sep-line { flex: 1; height: 1px; background: #1e1e1e; }
.zone-sep-tag {
  font-family: 'Space Mono', monospace;
  font-size: 8px; font-weight: 700;
  letter-spacing: 0.1em; text-transform: uppercase;
  padding: 2px 8px; border-radius: 2px; flex-shrink: 0;
}
.zst-standard { background: rgba(46,204,113,0.12); color: #2ecc71; border: 1px solid rgba(46,204,113,0.3); }
.zst-premium  { background: rgba(231,76,60,0.12);  color: #e74c3c; border: 1px solid rgba(231,76,60,0.3); }
.zst-recliner { background: rgba(230,126,34,0.12); color: #e67e22; border: 1px solid rgba(230,126,34,0.3); }

/* Stats */
.seat-stats-bar {
  display: flex; gap: 16px; justify-content: center;
  flex-wrap: wrap; padding: 8px 12px;
  background: #111; border: 1px solid #1e1e1e;
  border-radius: 4px; margin-bottom: 12px;
}
.stat-chip {
  display: flex; align-items: center; gap: 6px;
  font-family: 'Space Mono', monospace; font-size: 10px; color: #555;
}
.chip-dot { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
.chip-dot.standard { background: #2ecc71; }
.chip-dot.premium  { background: #e74c3c; }
.chip-dot.recliner { background: #e67e22; }
.chip-dot.booked   { background: #1a1a1a; border: 1px solid #333; }
.chip-val { font-size: 12px; font-weight: 700; }
.chip-val.green { color: #2ecc71; }
.chip-val.red   { color: #e74c3c; }
.chip-val.gold  { color: #e67e22; }

/* Legend */
.seat-legend-row {
  display: flex; gap: 16px; justify-content: center;
  flex-wrap: wrap; margin-top: 16px;
  padding-top: 12px; border-top: 1px solid #1a1a1a;
}
.leg-item {
  display: flex; align-items: center; gap: 7px;
  font-family: 'Space Mono', monospace; font-size: 10px; color: #555;
}
.leg-dot {
  width: 16px; height: 20px; position: relative; flex-shrink: 0;
}
.leg-dot-back, .leg-dot-base {
  position: absolute; left: 15%; right: 15%;
  border-radius: 3px;
}
.leg-dot-back { top: 0; height: 60%; border-radius: 3px 3px 1px 1px; }
.leg-dot-base { bottom: 0; height: 35%; border-radius: 1px 1px 3px 3px; }
.ld-standard .leg-dot-back { background: #2ecc71; }
.ld-standard .leg-dot-base { background: #27ae60; }
.ld-premium  .leg-dot-back { background: #e74c3c; }
.ld-premium  .leg-dot-base { background: #c0392b; }
.ld-recliner .leg-dot-back { background: #e67e22; }
.ld-recliner .leg-dot-base { background: #d35400; }
.ld-selected .leg-dot-back { background: #f1c40f; }
.ld-selected .leg-dot-base { background: #d4ac0d; }
.ld-booked   .leg-dot-back { background: #111; opacity: .4; }
.ld-booked   .leg-dot-base { background: #0a0a0a; opacity: .4; }

.seat-page-wrap {
  background: var(--black);
  padding: 20px 0 60px;
}

/* Scrollable container */
.seat-scroll {
  overflow-x: auto;
  overflow-y: hidden;
  padding-bottom: 16px;
  scrollbar-width: thin;
  scrollbar-color: #333 #111;
}
.seat-scroll::-webkit-scrollbar { height: 4px; }
.seat-scroll::-webkit-scrollbar-thumb { background: #333; border-radius: 2px; }

/* Inner min-width so map never wraps */
.seat-inner {
  min-width: 780px;
  padding: 0 20px 20px;
}

/* ── SCREEN ── */
.cinema-screen {
  text-align: center;
  margin-bottom: 28px;
}
.cinema-screen-bar {
  display: inline-block;
  width: 68%;
  background: #ffffff;
  color: #000;
  font-family: 'Space Mono', monospace;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.3em;
  padding: 10px 0 14px;
  /* Curved bottom like real cinema screen */
  border-radius: 0 0 50% 50% / 0 0 18px 18px;
  box-shadow:
    0 6px 30px rgba(255,255,255,0.12),
    0 0 60px rgba(255,255,255,0.05);
  position: relative;
}
.cinema-screen-glow {
  height: 6px;
  width: 50%;
  margin: 0 auto;
  background: rgba(255,255,255,0.08);
  border-radius: 50%;
  filter: blur(8px);
  margin-top: 4px;
}

/* ── COLUMN NUMBERS ── */
.col-num-row {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 0 4px;
  gap: 0;
}
.col-num-spacer { width: 30px; flex-shrink: 0; }
.col-num-cell {
  width: 36px;
  font-family: 'Space Mono', monospace;
  font-size: 9px;
  color: #555;
  text-align: center;
  flex-shrink: 0;
}
.col-num-aisle { width: 24px; flex-shrink: 0; }

/* ── SEAT ROWS ── */
.seat-grid {
  display: flex;
  flex-direction: column-reverse;
  gap: 15px;
}

.s-row {
  display: flex;
  align-items: flex-end;
  justify-content: flex-start;
  gap: 39px;
}

.s-row-label {
  font-family: 'Space Mono', monospace;
  font-size: 10px;
  font-weight: 700;
  color: #777;
  width: 28px;
  min-width: 28px;
  text-align: right;
  padding-right: 5px;
  flex-shrink: 0;
  /* Align with seat height */
  line-height: 38px;
}
.s-row-label-r {
  font-family: 'Space Mono', monospace;
  font-size: 10px;
  font-weight: 700;
  color: #777;
  width: 28px;
  min-width: 28px;
  text-align: left;
  padding-left: 5px;
  flex-shrink: 0;
  line-height: 38px;
}

/* ── AISLE GAP ── */
.s-aisle {
  width: 24px;
  min-width: 24px;
  flex-shrink: 0;
}

/* ══════════════════════════════════════════════
   SEAT ELEMENT — 3D Cinema Chair (SVG-based)
   Exactly matches the uploaded reference image:
   - Rounded top back rest
   - Wide base/cushion
   - Small armrests on sides
   - Number shown on backrest
   ══════════════════════════════════════════════ */
.seat {
  width: 34px;
  height: 38px;
  margin: 0 1px;
  position: relative;
  cursor: pointer;
  flex-shrink: 0;
  user-select: none;
  transition: transform 0.12s ease, filter 0.12s ease;
}
.seat:hover:not(.booked) {
  transform: translateY(-4px) scale(1.05);
  filter: brightness(1.25);
  z-index: 10;
}

/* Backrest — tall rounded top part */
.s-back {
  position: absolute;
  top: 0;
  left: 4px;
  right: 4px;
  height: 24px;
  border-radius: 8px 8px 3px 3px;
  background: #c0392b;        /* default red; overridden per zone */
  transition: background 0.12s;
}
/* Highlight on top of backrest (gives 3D dome look) */
.s-back::before {
  content: '';
  position: absolute;
  top: 2px;
  left: 20%;
  right: 20%;
  height: 6px;
  border-radius: 50%;
  background: rgba(255,255,255,0.18);
}
/* Seat number on backrest */
.s-num {
  position: absolute;
  top: 6px;
  left: 0;
  right: 0;
  text-align: center;
  font-family: 'Space Mono', monospace;
  font-size: 7px;
  color: rgba(255,255,255,0.55);
  font-weight: 700;
  pointer-events: none;
  z-index: 3;
  line-height: 1;
}

/* Cushion/base — wide flat bottom part */
.s-base {
  position: absolute;
  bottom: 2px;
  left: 0;
  right: 0;
  height: 13px;
  border-radius: 3px 3px 5px 5px;
  background: #a93226;        /* slightly darker than back */
  transition: background 0.12s;
}
.s-base::before {
  content: '';
  position: absolute;
  top: 2px;
  left: 15%;
  right: 15%;
  height: 4px;
  border-radius: 50%;
  background: rgba(255,255,255,0.1);
}

/* Left armrest */
.s-arm-l {
  position: absolute;
  bottom: 8px;
  left: 0;
  width: 5px;
  height: 14px;
  border-radius: 2px 2px 3px 3px;
  background: #8e1c13;
  transition: background 0.12s;
}
/* Right armrest */
.s-arm-r {
  position: absolute;
  bottom: 8px;
  right: 0;
  width: 5px;
  height: 14px;
  border-radius: 2px 2px 3px 3px;
  background: #8e1c13;
  transition: background 0.12s;
}

/* ── ZONE COLORS ──────────────────────────── */

/* Standard — GREEN (rows G–T, far from screen like image) */
.seat.standard .s-back  { background: #27a040; }
.seat.standard .s-base  { background: #1e8035; }
.seat.standard .s-arm-l,
.seat.standard .s-arm-r { background: #156028; }

/* Premium — RED (rows C–F, middle) */
.seat.premium .s-back   { background: #c0392b; }
.seat.premium .s-base   { background: #a93226; }
.seat.premium .s-arm-l,
.seat.premium .s-arm-r  { background: #8e1c13; }

/* Recliner — GOLD/ORANGE (rows A–B, front premium) */
.seat.recliner .s-back  { background: #c87d10; }
.seat.recliner .s-base  { background: #a86a0c; }
.seat.recliner .s-arm-l,
.seat.recliner .s-arm-r { background: #7d5008; }
.seat.recliner .s-num   { color: rgba(255,240,180,0.7); }

/* ── SELECTED — Bright gold highlight ── */
.seat.selected .s-back  { background: #CFB53B !important; }
.seat.selected .s-base  { background: #a89028 !important; }
.seat.selected .s-arm-l,
.seat.selected .s-arm-r { background: #7a6a18 !important; }
.seat.selected .s-num   { color: rgba(0,0,0,0.8) !important; font-weight: 700; }
.seat.selected          { transform: translateY(-4px); filter: drop-shadow(0 0 6px rgba(207,181,59,0.7)); }

/* ── BOOKED — Very dark, desaturated ── */
.seat.booked {
  opacity: 0.22;
  cursor: not-allowed !important;
  filter: grayscale(0.9) brightness(0.5);
}
.seat.booked .s-back  { background: #1a1a1a !important; }
.seat.booked .s-base  { background: #141414 !important; }
.seat.booked .s-arm-l,
.seat.booked .s-arm-r { background: #111 !important; }
.seat.booked:hover    { transform: none !important; filter: grayscale(0.9) brightness(0.5) !important; }

/* ── ZONE DIVIDERS ── */
.zone-sep {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 6px 0 2px;
}
.zone-sep-line { flex: 1; height: 1px; background: #2a2a2a; }
.zone-sep-tag {
  font-family: 'Space Mono', monospace;
  font-size: 8px;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  padding: 2px 10px;
  border-radius: 2px;
  flex-shrink: 0;
}
.zst-standard { background: rgba(39,160,64,0.15); color: #2ecc71; border: 1px solid rgba(39,160,64,0.35); }
.zst-premium  { background: rgba(192,57,43,0.15);  color: #e74c3c; border: 1px solid rgba(192,57,43,0.35); }
.zst-recliner { background: rgba(200,125,16,0.15); color: #e8a020; border: 1px solid rgba(200,125,16,0.35); }

/* ── SEAT STATS ── */
.seat-stats-bar {
  display: flex;
  gap: 20px;
  justify-content: center;
  flex-wrap: wrap;
  padding: 10px 16px;
  background: #141414;
  border: 1px solid #222;
  border-radius: 4px;
  margin-bottom: 14px;
}
.stat-chip {
  display: flex;
  align-items: center;
  gap: 7px;
  font-family: 'Space Mono', monospace;
  font-size: 10px;
  color: #666;
}
.chip-dot {
  width: 14px;
  height: 14px;
  border-radius: 3px;
  flex-shrink: 0;
}
.chip-dot.standard { background: #27a040; }
.chip-dot.premium  { background: #c0392b; }
.chip-dot.recliner { background: #c87d10; }
.chip-dot.selected { background: #CFB53B; }
.chip-dot.booked   { background: #222; border: 1px solid #333; }
.chip-val { font-size: 13px; font-weight: 700; }
.chip-val.green { color: #2ecc71; }
.chip-val.red   { color: #e74c3c; }
.chip-val.gold  { color: #CFB53B; }

/* ── LEGEND ── */
.seat-legend-row {
  display: flex;
  gap: 20px;
  justify-content: center;
  flex-wrap: wrap;
  margin-top: 18px;
  padding-top: 14px;
  border-top: 1px solid #1e1e1e;
}
.leg-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-family: 'Space Mono', monospace;
  font-size: 10px;
  color: #666;
}
/* Mini chair icon for legend */
.leg-chair {
  width: 20px;
  height: 22px;
  position: relative;
  flex-shrink: 0;
}
.leg-chair .lc-back {
  position: absolute;
  top: 0; left: 2px; right: 2px;
  height: 13px;
  border-radius: 5px 5px 2px 2px;
}
.leg-chair .lc-base {
  position: absolute;
  bottom: 1px; left: 0; right: 0;
  height: 8px;
  border-radius: 2px 2px 3px 3px;
}
.leg-chair.lc-standard .lc-back { background: #27a040; }
.leg-chair.lc-standard .lc-base { background: #1e8035; }
.leg-chair.lc-premium  .lc-back { background: #c0392b; }
.leg-chair.lc-premium  .lc-base { background: #a93226; }
.leg-chair.lc-recliner .lc-back { background: #c87d10; }
.leg-chair.lc-recliner .lc-base { background: #a86a0c; }
.leg-chair.lc-selected .lc-back { background: #CFB53B; }
.leg-chair.lc-selected .lc-base { background: #a89028; }
.leg-chair.lc-booked   .lc-back { background: #1a1a1a; opacity:.4; }
.leg-chair.lc-booked   .lc-base { background: #111; opacity:.4; }
</style>

<div class="main-wrap">
<div class="container">

<div class="booking-layout">

  <!-- ── LEFT: SEAT MAP ── -->
  <div>

    <!-- Movie strip -->
    <div class="card mb-16">
      <div class="card-body">
        <div class="flex gap-16" style="align-items:center">
          <img src="<?= htmlspecialchars($show['poster_url']) ?>"
               style="width:48px;height:64px;object-fit:cover;border-radius:4px;flex-shrink:0">
          <div style="flex:1">
            <div style="font-family:var(--head);font-size:15px;font-weight:700">
              <?= htmlspecialchars($show['movie_title']) ?>
            </div>
            <div class="mono small muted mt-8">
              <?= htmlspecialchars($show['theater']) ?> — <?= htmlspecialchars($show['screen_name']) ?>
            </div>
            <div class="mono small gold mt-8">
              <?= date('D, M j Y', strtotime($show['show_date'])) ?>
              &nbsp;|&nbsp; <?= date('h:i A', strtotime($show['show_time'])) ?>
            </div>
          </div>
          <div style="text-align:right;flex-shrink:0">
            <div style="font-family:var(--mono);font-size:22px;font-weight:700;color:var(--text)">
              <?= $total_seats ?>
            </div>
            <div style="font-family:var(--mono);font-size:10px;color:#2ecc71"><?= $avail_count ?> free</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Seat map card -->
    <div class="card">
      <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
        <span>SELECT SEATS — 10 ROWS × 20 COLS = 200</span>
        <span id="seat-select-count" class="mono small muted">0 / 10</span>
      </div>
      <div class="card-body" style="padding:16px 8px">

        <!-- Stats bar -->
        <div class="seat-stats-bar">
          <div class="stat-chip">
            <div class="chip-dot recliner"></div>
            <span class="chip-val gold">
              <?= count(array_filter($all_seats, fn($s) => !$s['is_booked'] && $s['type_name']==='Recliner')) ?>
            </span> Recliner ₹500
          </div>
          <div class="stat-chip">
            <div class="chip-dot premium"></div>
            <span class="chip-val red">
              <?= count(array_filter($all_seats, fn($s) => !$s['is_booked'] && $s['type_name']==='Premium')) ?>
            </span> Premium ₹300
          </div>
          <div class="stat-chip">
            <div class="chip-dot standard"></div>
            <span class="chip-val green">
              <?= count(array_filter($all_seats, fn($s) => !$s['is_booked'] && $s['type_name']==='Standard')) ?>
            </span> Standard ₹150
          </div>
          <div class="stat-chip">
            <div class="chip-dot booked"></div>
            <span class="chip-val" style="color:#555"><?= $booked_count ?></span> Booked
          </div>
        </div>

        <!-- Scroll area -->
        <div class="seat-scroll">
          <div class="seat-inner">

            <!-- SCREEN -->
            <div class="cinema-screen">
              <div class="cinema-screen-bar">SCREEN</div>
              <div class="cinema-screen-glow"></div>
            </div>

            <!-- Column numbers -->
            <div class="col-num-row">
              <div class="col-num-spacer"></div>
              <?php for($c = 1; $c <= $max_cols; $c++): ?>
                <?php if($c === 11): ?>
                <div class="col-num-aisle"></div>
                <?php endif; ?>
                <div class="col-num-cell"><?= $c ?></div>
              <?php endfor; ?>
              <div class="col-num-spacer"></div>
            </div>

            <!-- SEATS -->
            <div class="seat-grid" id="seat-map">
              <?php
              $prev_zone = '';
              foreach($by_row as $row_label => $row_seats):
                $zone = in_array($row_label, ['A','B'])
                      ? 'recliner'
                      : (in_array($row_label, ['C','D','E','F']) ? 'premium' : 'standard');

                if ($zone !== $prev_zone && $prev_zone !== ''):
                  $tag_class = 'zst-' . $zone;
                  $tag_text  = match($zone) {
                    'recliner' => '◈ RECLINER — ROWS A–B — ₹500',
                    'premium'  => '◈ PREMIUM — ROWS C–F — ₹300',
                    default    => '◈ STANDARD — ROWS G–T — ₹150',
                  };
              ?>
              <div class="zone-sep">
                <div class="zone-sep-line"></div>
                <div class="zone-sep-tag <?= $tag_class ?>"><?= $tag_text ?></div>
                <div class="zone-sep-line"></div>
              </div>
              <?php endif; $prev_zone = $zone; ?>

              <div class="s-row">
                <span class="s-row-label"><?= $row_label ?></span>

                <?php foreach($row_seats as $seat):
                  if($seat['seat_number'] === 11) echo '<div class="s-aisle"></div>';
                  $tc       = strtolower($seat['type_name']);
                  $booked   = $seat['is_booked'] ? 'booked' : '';
                  $label    = $row_label . $seat['seat_number'];
                  $price    = (int)$seat['price'];
                  $onclick  = !$seat['is_booked']
                    ? "toggleSeat(this,'{$seat['id']}','{$label}','{$price}','{$tc}')"
                    : '';
                ?>
                <div class="seat <?= $tc ?> <?= $booked ?>"
                     title="<?= $label ?> · <?= $seat['type_name'] ?> · ₹<?= $price ?>"
                     <?= $onclick ? "onclick=\"$onclick\"" : '' ?>>
                  <div class="s-back"></div>
                  <div class="s-num"><?= $seat['seat_number'] ?></div>
                  <div class="s-arm-l"></div>
                  <div class="s-arm-r"></div>
                  <div class="s-base"></div>
                </div>
                <?php endforeach; ?>

                <span class="s-row-label-r"><?= $row_label ?></span>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Legend -->
            <div class="seat-legend-row">
              <div class="leg-item">
                <div class="leg-chair lc-recliner">
                  <div class="lc-back"></div><div class="lc-base"></div>
                </div> Recliner ₹500
              </div>
              <div class="leg-item">
                <div class="leg-chair lc-premium">
                  <div class="lc-back"></div><div class="lc-base"></div>
                </div> Premium ₹300
              </div>
              <div class="leg-item">
                <div class="leg-chair lc-standard">
                  <div class="lc-back"></div><div class="lc-base"></div>
                </div> Standard ₹150
              </div>
              <div class="leg-item">
                <div class="leg-chair lc-selected">
                  <div class="lc-back"></div><div class="lc-base"></div>
                </div> Selected
              </div>
              <div class="leg-item">
                <div class="leg-chair lc-booked">
                  <div class="lc-back"></div><div class="lc-base"></div>
                </div> Booked
              </div>
            </div>

          </div><!-- /seat-inner -->
        </div><!-- /seat-scroll -->

      </div>
    </div>
  </div><!-- /left -->

  <!-- ── RIGHT: SUMMARY SIDEBAR ── -->
  <div class="booking-sidebar">
    <div class="card-header">BOOKING SUMMARY</div>
    <div class="card-body">
      <div style="padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid var(--border)">
        <div class="mono small muted mb-8">MOVIE</div>
        <div style="font-family:var(--head);font-size:13px;font-weight:700;line-height:1.3">
          <?= htmlspecialchars($show['movie_title']) ?>
        </div>
        <div class="mono small muted mt-8">
          <?= date('D M j', strtotime($show['show_date'])) ?>
          &nbsp;|&nbsp; <?= date('h:i A', strtotime($show['show_time'])) ?>
        </div>
      </div>

      <div class="summary-row">
        <span class="summary-label">Seats</span>
        <span class="summary-value mono small" id="sel-seats-text"
              style="max-width:150px;word-break:break-all;text-align:right">—</span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Count</span>
        <span class="summary-value" id="sel-count">0</span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Sub Total</span>
        <span class="summary-value" id="sel-subtotal">₹0.00</span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Conv. (2%)</span>
        <span class="summary-value" id="sel-fee">₹0.00</span>
      </div>
      <div class="summary-row total">
        <span class="summary-label gold">TOTAL</span>
        <span class="summary-value gold" id="sel-total">₹0.00</span>
      </div>
    </div>
    <div class="card-footer">
      <form action="confirm_booking.php" method="POST">
        <input type="hidden" name="show_id" value="<?= $show_id ?>">
        <input type="hidden" name="seats"   id="hidden-seats" value="">
        <input type="hidden" name="total"   id="hidden-total" value="">
        <input type="hidden" name="fee"     id="hidden-fee"   value="">

        <div class="form-group">
          <label class="form-label">Payment</label>
          <select name="payment_method" class="form-control">
            <option value="card">💳 Card</option>
            <option value="upi">📲 UPI</option>
            <option value="wallet">👛 Wallet</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Offer Code</label>
          <input type="text" name="offer_code" class="form-control" placeholder="Optional">
        </div>
        <button type="submit" id="confirm-btn"
                class="btn btn-gold btn-full btn-lg" disabled>
          CONFIRM BOOKING
        </button>
        <div style="font-family:var(--mono);font-size:9px;color:var(--muted);text-align:center;margin-top:8px">
          MAX 10 SEATS PER BOOKING
        </div>
      </form>
    </div>
  </div>

</div>
</div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<script>
const MAX_SEATS = 10;
const _orig = window.toggleSeat;
window.toggleSeat = function(el, id, label, price, type) {
  const count = Object.keys(selectedSeats).length;
  if (!el.classList.contains('selected') && count >= MAX_SEATS) {
    const btn = document.getElementById('confirm-btn');
    const t   = btn.textContent;
    btn.textContent     = '⚠ MAX 10 SEATS';
    btn.style.background = 'var(--red)';
    setTimeout(() => { btn.textContent = t; btn.style.background = ''; }, 1800);
    return;
  }
  _orig(el, id, label, price, type);
};
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>