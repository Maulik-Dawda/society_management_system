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

      <?php
        $expList = $expenses ?? [];
        $totalExpAmt = array_sum(array_map(fn($e) => floatval($e['amount'] ?? 0), $expList));
        $pendingExpList = array_filter($expList, fn($e) => strtolower($e['status'] ?? '') === 'pending');
        $pendingExpAmt = array_sum(array_map(fn($e) => floatval($e['amount'] ?? 0), $pendingExpList));
        $paidExpList = array_filter($expList, fn($e) => strtolower($e['status'] ?? 'paid') === 'paid');
        $paidExpAmt = array_sum(array_map(fn($e) => floatval($e['amount'] ?? 0), $paidExpList));
        $uniqueVendors = count(array_unique(array_filter(array_map(fn($e) => strtolower(trim($e['vendor_name'] ?? '')), $expList))));
      ?>
      <div class="stats">
        <div class="stat"><div class="label">Total Expenses</div><div class="val">₹ <?= number_format($totalExpAmt, 0) ?></div><div class="sub"><?= count($expList) ?> entries</div></div>
        <div class="stat warn"><div class="label">Pending Approval</div><div class="val">₹ <?= number_format($pendingExpAmt, 0) ?></div><div class="sub"><?= count($pendingExpList) ?> bills waiting</div></div>
        <div class="stat"><div class="label">Approved & Paid</div><div class="val">₹ <?= number_format($paidExpAmt, 0) ?></div><div class="sub"><?= count($paidExpList) ?> bills cleared</div></div>
        <div class="stat"><div class="label">Vendors On File</div><div class="val"><?= $uniqueVendors ?></div><div class="sub">active vendors</div></div>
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
          <div style="padding:36px 20px; text-align:center; color:var(--text-muted);">
            No expenses recorded yet. Click <b>＋ Add Expense</b> to record an expense.
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
