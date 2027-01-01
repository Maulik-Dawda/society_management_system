<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Maintenance Billing - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'maintenance'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <h1>Maintenance Billing</h1>
        <div class="meta">Current Billing Cycle: <b><?= date('M Y') ?></b><br>Fixed ₹10,000 / flat</div>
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

      <?php
        $billList = $bills ?? [];
        $totalBilled = array_sum(array_map(fn($b) => floatval($b['amount'] ?? 0), $billList));
        $paidBills = array_filter($billList, fn($b) => strtolower($b['status'] ?? '') === 'paid');
        $collectedBillsAmt = array_sum(array_map(fn($b) => floatval($b['amount'] ?? 0), $paidBills));
        $pendingBills = array_filter($billList, fn($b) => strtolower($b['status'] ?? '') !== 'paid');
        $pendingBillsAmt = array_sum(array_map(fn($b) => floatval($b['amount'] ?? 0), $pendingBills));
        $collectionPct = ($totalBilled > 0) ? round(($collectedBillsAmt / $totalBilled) * 100) : 0;
      ?>
      <div class="stats">
        <div class="stat"><div class="label">Total Billed</div><div class="val">₹ <?= number_format($totalBilled, 0) ?></div><div class="sub"><?= count($billList) ?> bills</div></div>
        <div class="stat"><div class="label">Collected</div><div class="val">₹ <?= number_format($collectedBillsAmt, 0) ?></div><div class="sub"><?= $collectionPct ?>% collection rate</div></div>
        <div class="stat warn"><div class="label">Pending / Overdue</div><div class="val">₹ <?= number_format($pendingBillsAmt, 0) ?></div><div class="sub"><?= count($pendingBills) ?> bills pending</div></div>
        <div class="stat"><div class="label">Paid Bills</div><div class="val"><?= count($paidBills) ?></div><div class="sub">settled in full</div></div>
      </div>

      <div class="controls">
        <div class="chips">
          <div class="chip active">All bills</div>
          <div class="chip">Paid</div>
          <div class="chip">Overdue</div>
          <div class="chip">Pending</div>
        </div>
        <div style="display:flex; gap:10px;">
          <button class="btn" onclick="document.getElementById('genbill').classList.add('open')">＋ Generate Bill Cycle</button>
        </div>
      </div>

      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:90px 1.2fr 110px 110px 110px 100px;">
          <div>Flat</div><div>Billing Cycle</div><div style="text-align:right">Amount</div><div style="text-align:center">Due Date</div><div style="text-align:center">Status</div><div style="text-align:center">Action</div>
        </div>
        
        <?php if (!empty($bills)): ?>
          <?php foreach ($bills as $b): ?>
            <div class="lrow" style="grid-template-columns:90px 1.2fr 110px 110px 110px 100px;">
              <div class="flat"><?= htmlspecialchars($b['flat_number']) ?></div>
              <div class="owner">Cycle: <?= htmlspecialchars($b['billing_cycle']) ?><br><small><?= htmlspecialchars($b['charge_basis']) ?></small></div>
              <div class="amt">₹ <?= number_format($b['amount'], 2) ?></div>
              <div style="text-align:center; font-family:'IBM Plex Mono',monospace; font-size:12.5px;"><?= htmlspecialchars($b['due_date']) ?></div>
              <div style="display:flex; justify-content:center">
                <span class="status <?= strtolower($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span>
              </div>
              <div style="text-align:center">
                <?php if (strtolower($b['status'] ?? '') !== 'paid'): ?>
                  <button class="btn" style="padding:5px 12px; font-size:11.5px;" onclick="openPayMaintenanceModal('<?= intval($b['id']) ?>', '<?= htmlspecialchars($b['flat_number'], ENT_QUOTES) ?>', '<?= htmlspecialchars($b['amount'], ENT_QUOTES) ?>')">Pay Now</button>
                <?php else: ?>
                  <span style="font-size:11.5px; color:var(--primary); font-weight:600;">✓ Settled</span>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="padding:36px 20px; text-align:center; color:var(--text-muted);">
            No maintenance bills generated yet. Click <b>＋ Generate Bill Cycle</b> to create bills.
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
