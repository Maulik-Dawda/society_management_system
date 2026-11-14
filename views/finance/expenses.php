<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Expenses - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'expenses'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <h1>Expense Ledger</h1>
        <div class="meta">Society Expenditures<br><b><?= count($expenses ?? []) ?></b> entries recorded</div>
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
        <div class="stat"><div class="label">Total Expenses</div><div class="val">₹ 1,84,200</div><div class="sub">this month</div></div>
        <div class="stat warn"><div class="label">Pending Approval</div><div class="val">₹ 32,500</div><div class="sub">4 bills waiting</div></div>
        <div class="stat"><div class="label">Approved & Paid</div><div class="val">₹ 1,51,700</div><div class="sub">14 bills cleared</div></div>
        <div class="stat"><div class="label">Vendors On File</div><div class="val">27</div><div class="sub">active vendors</div></div>
      </div>

      <div class="controls">
        <div class="chips">
          <div class="chip active">All categories</div>
          <div class="chip">Electricity</div>
          <div class="chip">Housekeeping</div>
          <div class="chip">Lift AMC</div>
          <div class="chip">Repairs</div>
        </div>
        <button class="btn" onclick="document.getElementById('overlay-exp').classList.add('open')">＋ Add Expense</button>
      </div>

      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:90px 1.2fr 1.2fr 100px 110px 90px;">
          <div>Date</div><div>Category</div><div>Vendor</div><div>Bill No.</div><div style="text-align:right">Amount</div><div style="text-align:center">Status</div>
        </div>
        
        <?php if (!empty($expenses)): ?>
          <?php foreach ($expenses as $e): ?>
            <div class="lrow" style="grid-template-columns:90px 1.2fr 1.2fr 100px 110px 90px;">
              <div class="date"><?= date('d M', strtotime($e['expense_date'])) ?></div>
              <div class="cat"><?= htmlspecialchars($e['category']) ?><span class="sub"><?= htmlspecialchars($e['notes'] ?: 'Society Maintenance') ?></span></div>
              <div class="vendor"><?= htmlspecialchars($e['vendor_name']) ?></div>
              <div class="bill"><?= htmlspecialchars($e['bill_number'] ?: 'INV-001') ?></div>
              <div class="amt">- ₹ <?= number_format($e['amount'], 2) ?></div>
              <div style="display:flex; justify-content:center">
                <span class="status paid"><?= htmlspecialchars($e['status']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Demo expenses if DB is fresh -->
          <div class="lrow" style="grid-template-columns:90px 1.2fr 1.2fr 100px 110px 90px;">
            <div class="date">14 Aug</div><div class="cat">Electricity<span class="sub">Common area · DHBVN</span></div>
            <div class="vendor">DHBVN Ltd.</div><div class="bill">EL-0921</div>
            <div class="amt">- ₹ 18,420.00</div><div style="display:flex; justify-content:center"><span class="status paid">Paid</span></div>
          </div>
          <div class="lrow" style="grid-template-columns:90px 1.2fr 1.2fr 100px 110px 90px;">
            <div class="date">12 Aug</div><div class="cat">Housekeeping<span class="sub">Monthly contract</span></div>
            <div class="vendor">CleanPro Services</div><div class="bill">HK-0442</div>
            <div class="amt">- ₹ 42,000.00</div><div style="display:flex; justify-content:center"><span class="status paid">Paid</span></div>
          </div>
          <div class="lrow" style="grid-template-columns:90px 1.2fr 1.2fr 100px 110px 90px;">
            <div class="date">10 Aug</div><div class="cat">Lift AMC<span class="sub">Quarterly service</span></div>
            <div class="vendor">OTIS Elevators</div><div class="bill">AMC-118</div>
            <div class="amt">- ₹ 27,850.00</div><div style="display:flex; justify-content:center"><span class="status paid">Paid</span></div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
