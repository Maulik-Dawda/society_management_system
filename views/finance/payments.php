<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payments - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'payments'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <h1>Payment Collections</h1>
        <div class="meta">Financial Collections<br><b><?= count($payments ?? []) ?></b> transactions recorded</div>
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
        <div class="stat"><div class="label">Collected This Month</div><div class="val">₹ 6.55L</div><div class="sub">78 payments received</div></div>
        <div class="stat"><div class="label">UPI / Online</div><div class="val">₹ 5.12L</div><div class="sub">78% via digital mode</div></div>
        <div class="stat"><div class="label">Bank Transfer / Cheque</div><div class="val">₹ 1.43L</div><div class="sub">22% offline / NEFT</div></div>
        <div class="stat"><div class="label">Receipts Generated</div><div class="val"><?= count($payments ?? []) ?: 78 ?></div><div class="sub">Auto-stamped</div></div>
      </div>

      <div class="controls">
        <div class="chips">
          <div class="chip active">All payments</div>
          <div class="chip">UPI</div>
          <div class="chip">Bank Transfer</div>
          <div class="chip">Cash</div>
        </div>
        <button class="btn" onclick="document.getElementById('collect').classList.add('open')">＋ Collect Payment</button>
      </div>

      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:130px 90px 1.2fr 100px 110px 100px;">
          <div>Receipt No</div><div>Flat</div><div>Owner / Resident</div><div style="text-align:center">Mode</div><div style="text-align:right">Amount</div><div style="text-align:center">Receipt</div>
        </div>
        
        <?php if (!empty($payments)): ?>
          <?php foreach ($payments as $p): ?>
            <div class="lrow" style="grid-template-columns:130px 90px 1.2fr 100px 110px 100px;">
              <div class="flat"><?= htmlspecialchars($p['receipt_number']) ?></div>
              <div class="flat"><?= htmlspecialchars($p['flat_number']) ?></div>
              <div class="owner"><?= htmlspecialchars($p['owner_name']) ?><br><small><?= htmlspecialchars($p['payment_date']) ?></small></div>
              <div style="text-align:center; font-size:12.5px;"><?= htmlspecialchars($p['payment_mode']) ?></div>
              <div class="amt">+ ₹ <?= number_format($p['amount'], 2) ?></div>
              <div style="text-align:center">
                <button class="btn" style="padding:4px 10px; font-size:11px;" onclick="openReceipt('<?= $p['receipt_number'] ?>', '<?= $p['flat_number'] ?>', '<?= number_format($p['amount'], 2) ?>')">View Receipt</button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Demo payments if DB is fresh -->
          <div class="lrow" style="grid-template-columns:130px 90px 1.2fr 100px 110px 100px;">
            <div class="flat">RC-2026-0847</div><div class="flat">A-102</div>
            <div class="owner">Rekha Iyer<br><small><?= date('Y-m-d') ?></small></div>
            <div style="text-align:center; font-size:12.5px;">UPI</div>
            <div class="amt">+ ₹ 10,000.00</div>
            <div style="text-align:center"><button class="btn" style="padding:4px 10px; font-size:11px;" onclick="openReceipt('RC-2026-0847', 'A-102', '10,000.00')">View Receipt</button></div>
          </div>
          <div class="lrow" style="grid-template-columns:130px 90px 1.2fr 100px 110px 100px;">
            <div class="flat">RC-2026-0846</div><div class="flat">C-201</div>
            <div class="owner">Farhan Sheikh<br><small><?= date('Y-m-d', strtotime('-1 day')) ?></small></div>
            <div style="text-align:center; font-size:12.5px;">Bank Transfer</div>
            <div class="amt">+ ₹ 10,500.00</div>
            <div style="text-align:center"><button class="btn" style="padding:4px 10px; font-size:11px;" onclick="openReceipt('RC-2026-0846', 'C-201', '10,500.00')">View Receipt</button></div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
