<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports & Tally Export - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'reports'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <h1>Reports & Tally Export</h1>
        <div class="meta">Financial Year <b><?= date('Y') ?>–<?= date('y', strtotime('+1 year')) ?></b></div>
      </div>

      <div class="stats">
        <div class="stat"><div class="label">Income this FY</div><div class="val">₹58.2L</div><div class="sub">Maintenance + other income</div></div>
        <div class="stat"><div class="label">Expenses this FY</div><div class="val">₹41.6L</div><div class="sub">All categories</div></div>
        <div class="stat"><div class="label">Vouchers Ready</div><div class="val"><?= (count($payments ?? []) + count($expenses ?? [])) ?: 73 ?></div><div class="sub">Vouchers in system</div></div>
        <div class="stat"><div class="label">Tally Export Format</div><div class="val">XML</div><div class="sub">Standard Tally Prime Schema</div></div>
      </div>

      <div class="controls">
        <div class="chips">
          <div class="chip active">All vouchers</div>
          <div class="chip">Receipts</div>
          <div class="chip">Payments</div>
        </div>
        <div style="display:flex; gap:10px;">
          <button class="btn ghost" onclick="window.print()">Download Report (PDF)</button>
          <a href="/reports/tally-export" class="btn">Export to Tally XML</a>
        </div>
      </div>

      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:100px 130px 1fr 110px 100px;">
          <div>Date</div><div>Voucher Type</div><div>Ledger</div><div style="text-align:right">Amount</div><div style="text-align:center">Export</div>
        </div>
        
        <?php if (!empty($payments)): ?>
          <?php foreach ($payments as $p): ?>
            <div class="lrow" style="grid-template-columns:100px 130px 1fr 110px 100px;">
              <div class="date"><?= date('d M', strtotime($p['payment_date'])) ?></div>
              <div class="vendor">Receipt</div>
              <div class="owner">Flat <?= htmlspecialchars($p['flat_number']) ?> · Maintenance Income (<?= htmlspecialchars($p['owner_name']) ?>)</div>
              <div class="amt">₹ <?= number_format($p['amount'], 2) ?></div>
              <div style="display:flex; justify-content:center"><span class="status pending">Queued</span></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($expenses)): ?>
          <?php foreach ($expenses as $e): ?>
            <div class="lrow" style="grid-template-columns:100px 130px 1fr 110px 100px;">
              <div class="date"><?= date('d M', strtotime($e['expense_date'])) ?></div>
              <div class="vendor">Payment</div>
              <div class="owner"><?= htmlspecialchars($e['vendor_name']) ?> · <?= htmlspecialchars($e['category']) ?> Expense</div>
              <div class="amt">₹ <?= number_format($e['amount'], 2) ?></div>
              <div style="display:flex; justify-content:center"><span class="status paid">Exported</span></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if (empty($payments) && empty($expenses)): ?>
          <div class="lrow" style="grid-template-columns:100px 130px 1fr 110px 100px;">
            <div class="date">21 Aug</div><div class="vendor">Receipt</div><div class="owner">A-102 · Maintenance Income (Rekha Iyer)</div><div class="amt">₹ 10,000.00</div>
            <div style="display:flex; justify-content:center"><span class="status pending">Queued</span></div>
          </div>
          <div class="lrow" style="grid-template-columns:100px 130px 1fr 110px 100px;">
            <div class="date">14 Aug</div><div class="vendor">Payment</div><div class="owner">DHBVN Ltd. · Electricity Expense</div><div class="amt">₹ 18,420.00</div>
            <div style="display:flex; justify-content:center"><span class="status paid">Exported</span></div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
