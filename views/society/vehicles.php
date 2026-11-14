<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vehicles & Parking - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'vehicles'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <h1>Vehicles & Parking</h1>
        <div class="meta">Registered Vehicles<br><b><?= count($vehicles ?? []) ?></b> vehicles on record</div>
      </div>

      <?php
      $flashSuccess = Session::getFlash('success');
      $flashError = Session::getFlash('error');
      ?>
      <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($flashError) ?></div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat"><div class="label">Total vehicles</div><div class="val"><?= count($vehicles ?? []) ?: 112 ?></div><div class="sub">on record</div></div>
        <div class="stat"><div class="label">Four-wheelers</div><div class="val">68</div><div class="sub">cars</div></div>
        <div class="stat"><div class="label">Two-wheelers</div><div class="val">44</div><div class="sub">bikes / scooters</div></div>
        <div class="stat"><div class="label">Parking slots used</div><div class="val">98 / 110</div><div class="sub">89% occupied</div></div>
      </div>

      <div class="controls">
        <div class="chips">
          <div class="chip active">All vehicles</div>
          <div class="chip">Cars</div>
          <div class="chip">Two-wheelers</div>
        </div>
        <button class="btn" onclick="document.getElementById('regform').classList.add('open')">＋ Register Vehicle</button>
      </div>

      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
          <div>Vehicle no.</div><div>Make & Model</div><div>Flat</div><div>Parking slot</div><div style="text-align:center">Status</div>
        </div>
        
        <?php if (!empty($vehicles)): ?>
          <?php foreach ($vehicles as $v): ?>
            <div class="lrow" style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
              <div class="vnum"><?= htmlspecialchars($v['vehicle_number']) ?></div>
              <div class="vmodel">
                <?= htmlspecialchars($v['make_model'] ?: 'Vehicle') ?>
                <span class="sub"><?= htmlspecialchars($v['vehicle_type']) ?> · <?= htmlspecialchars($v['colour'] ?: 'Standard') ?></span>
              </div>
              <div class="flat"><?= htmlspecialchars($v['flat_number']) ?></div>
              <div class="slot"><?= htmlspecialchars($v['parking_slot'] ?: 'A-P01') ?></div>
              <div style="display:flex; justify-content:center">
                <span class="status <?= strtolower($v['status']) === 'guest' ? 'guest' : 'active' ?>"><?= htmlspecialchars($v['status']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Demo vehicles if DB is fresh -->
          <div class="lrow" style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
            <div class="vnum">MH 04 AB 1234</div>
            <div class="vmodel">Maruti Swift<span class="sub">Car · White</span></div>
            <div class="flat">A-102</div><div class="slot">A-P14</div>
            <div style="display:flex; justify-content:center"><span class="status active">Active</span></div>
          </div>
          <div class="lrow" style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
            <div class="vnum">MH 04 CD 5678</div>
            <div class="vmodel">Honda Activa<span class="sub">Two-wheeler · Black</span></div>
            <div class="flat">B-304</div><div class="slot">B-S08</div>
            <div style="display:flex; justify-content:center"><span class="status active">Active</span></div>
          </div>
          <div class="lrow" style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
            <div class="vnum">MH 02 EF 9012</div>
            <div class="vmodel">Hyundai Creta<span class="sub">Car · Silver</span></div>
            <div class="flat">C-201</div><div class="slot">C-P05</div>
            <div style="display:flex; justify-content:center"><span class="status active">Active</span></div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
