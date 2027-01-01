<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Maintenance Payments & Approvals - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'payments'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <?php
      $paymentList = $payments ?? [];
      $paidList = array_filter($paymentList, fn($p) => ($p['status'] ?? '') === 'Paid');
      $pendingList = array_filter($paymentList, fn($p) => ($p['status'] ?? '') === 'Pending');
      $paidTotal = array_sum(array_map(fn($p) => floatval($p['amount'] ?? 0), $paidList));
      $pendingTotal = array_sum(array_map(fn($p) => floatval($p['amount'] ?? 0), $pendingList));
      $upiBankTotal = array_sum(array_map(fn($p) => in_array($p['payment_mode'] ?? '', ['UPI', 'Bank Transfer', 'Bank transfer']) ? floatval($p['amount'] ?? 0) : 0, $paidList));
      $cashChequeTotal = array_sum(array_map(fn($p) => in_array($p['payment_mode'] ?? '', ['Cash', 'Cheque']) ? floatval($p['amount'] ?? 0) : 0, $paidList));
      ?>

      <div class="topbar">
        <div>
          <h1>Maintenance Payments & Approvals</h1>
          <div class="subtitle">Pay via Cash, Cheque, UPI QR, or Bank Transfer · Verified by Chairman / Secretary / Treasurer</div>
        </div>
        <div class="topbar-right">
          <button class="btn" onclick="openPayMaintenanceModal()">＋ Pay Maintenance</button>
        </div>
      </div>

      <?php
      $flashSuccess = Session::getFlash('success');
      $flashError = Session::getFlash('error');
      ?>
      <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><span>✓</span> <?= htmlspecialchars($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="alert alert-danger"><span>⚠</span> <?= htmlspecialchars($flashError) ?></div>
      <?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Approved & Collected <span>✓</span></div>
          <div class="stat-value">₹ <?= number_format($paidTotal, 0) ?></div>
          <div class="stat-sub"><?= count($paidList) ?> verified payments</div>
        </div>
        <div class="stat-card warn">
          <div class="stat-label">Pending Approval <span>⏳</span></div>
          <div class="stat-value">₹ <?= number_format($pendingTotal, 0) ?></div>
          <div class="stat-sub"><?= count($pendingList) ?> awaiting verification</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">UPI / Bank Transfer <span>📱</span></div>
          <div class="stat-value">₹ <?= number_format($upiBankTotal, 0) ?></div>
          <div class="stat-sub">Digital verified</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Cash / Cheque <span>💵</span></div>
          <div class="stat-value">₹ <?= number_format($cashChequeTotal, 0) ?></div>
          <div class="stat-sub">Offline / Cleared</div>
        </div>
      </div>

      <div class="controls">
        <div class="chips" id="paymentFilterChips">
          <div class="chip active" onclick="filterPayments('all', this)">All (<?= count($paymentList) ?>)</div>
          <div class="chip" onclick="filterPayments('pending', this)">Pending Approval (<?= count($pendingList) ?>)</div>
          <div class="chip" onclick="filterPayments('paid', this)">Paid (<?= count($paidList) ?>)</div>
          <div class="chip" onclick="filterPayments('cash', this)">Cash</div>
          <div class="chip" onclick="filterPayments('cheque', this)">Cheque</div>
          <div class="chip" onclick="filterPayments('upi', this)">UPI</div>
          <div class="chip" onclick="filterPayments('bank transfer', this)">Bank Transfer</div>
        </div>
        <button class="btn" onclick="openPayMaintenanceModal()">＋ Pay / Collect Payment</button>
      </div>

      <div class="ledger" data-title="Maintenance Payments Directory">
        <div class="lrow head" style="grid-template-columns:130px 85px 1.2fr 140px 110px 120px 210px;">
          <div>Receipt No</div>
          <div>Flat</div>
          <div>Resident & Date</div>
          <div>Mode & Ref</div>
          <div style="text-align:right">Amount</div>
          <div style="text-align:center">Status</div>
          <div style="text-align:right">Action / Approval</div>
        </div>
        
        <?php if (!empty($paymentList)): ?>
          <?php foreach ($paymentList as $p): ?>
            <?php
              $st = $p['status'] ?? 'Pending';
              $mode = $p['payment_mode'] ?? 'UPI';
              $stLower = strtolower($st);
              $modeLower = strtolower($mode);
              $badgeClass = ($st === 'Paid') ? 'paid' : (($st === 'Pending') ? 'pending' : 'overdue');
              $statusLabel = ($st === 'Pending')
                ? (($mode === 'Cheque') ? 'Pending Clearance' : 'Pending Approval')
                : $st;
              $refText = $p['cheque_number'] ?: ($p['reference_no'] ?: '');
            ?>
            <div class="lrow payment-row"
                 data-status="<?= htmlspecialchars($stLower) ?>"
                 data-mode="<?= htmlspecialchars($modeLower) ?>"
                 data-search="<?= htmlspecialchars(strtolower(($p['receipt_number'] ?? '') . ' ' . ($p['flat_number'] ?? '') . ' ' . ($p['owner_name'] ?? '') . ' ' . $mode . ' ' . $refText . ' ' . $st)) ?>"
                 style="grid-template-columns:130px 85px 1.2fr 140px 110px 120px 210px;">
              <div>
                <span class="flat"><?= htmlspecialchars($p['receipt_number']) ?></span>
              </div>
              <div class="flat"><?= htmlspecialchars($p['flat_number']) ?></div>
              <div class="owner">
                <?= htmlspecialchars($p['owner_name']) ?>
                <span class="sub" style="display:block; font-size:11.5px; color:var(--text-muted);"><?= htmlspecialchars($p['payment_date']) ?></span>
              </div>
              <div style="font-size:12.5px;">
                <strong><?= htmlspecialchars($mode) ?></strong>
                <?php if (!empty($refText)): ?>
                  <span style="display:block; font-size:11px; color:var(--text-muted); font-family:'IBM Plex Mono', monospace;">Ref: <?= htmlspecialchars($refText) ?></span>
                <?php endif; ?>
              </div>
              <div class="amt" style="color:var(--primary-dark);">₹ <?= number_format(floatval($p['amount']), 2) ?></div>
              <div style="display:flex; flex-direction:column; align-items:center; gap:3px;">
                <span class="status <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                <?php if (!empty($p['approved_by_name']) && $st === 'Paid'): ?>
                  <span style="font-size:10px; color:var(--text-muted);">By <?= htmlspecialchars($p['approved_by_name']) ?></span>
                <?php endif; ?>
              </div>
              <div style="display:flex; justify-content:flex-end; gap:6px; flex-wrap:wrap;">
                <?php if (!empty($p['proof_image_path'])): ?>
                  <button type="button" class="rowbtn" onclick="viewPaymentProof(<?= intval($p['id']) ?>, '<?= htmlspecialchars($p['receipt_number'], ENT_QUOTES) ?>', '<?= htmlspecialchars($mode, ENT_QUOTES) ?>')">🖼 Proof</button>
                <?php endif; ?>

                <?php if ($st === 'Pending' && !empty($canApprovePayment)): ?>
                  <form action="/payments/approve" method="POST" style="display:inline;" onsubmit="return confirm('Confirm <?= htmlspecialchars($mode === 'Cash' ? 'Cash Received' : ($mode === 'Cheque' ? 'Cheque Cleared' : $mode . ' Verified')) ?> for <?= htmlspecialchars($p['flat_number']) ?>?');">
                    <input type="hidden" name="id" value="<?= intval($p['id']) ?>">
                    <button type="submit" class="btn" style="padding:5px 10px; font-size:11.5px;">✓ Approve</button>
                  </form>
                  <form action="/payments/reject" method="POST" style="display:inline;" onsubmit="return confirm('Reject this payment entry?');">
                    <input type="hidden" name="id" value="<?= intval($p['id']) ?>">
                    <button type="submit" class="rowbtn" title="Reject">✕</button>
                  </form>
                <?php elseif ($st === 'Paid'): ?>
                  <button type="button" class="rowbtn" onclick="openReceipt('<?= htmlspecialchars($p['receipt_number'], ENT_QUOTES) ?>', '<?= htmlspecialchars($p['flat_number'], ENT_QUOTES) ?>', '<?= number_format(floatval($p['amount']), 2) ?>')">Receipt</button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="padding:40px 20px; text-align:center; color:var(--text-muted);">
            <div style="font-size:28px; margin-bottom:8px;">💳</div>
            <div style="font-weight:600; color:var(--text-main); margin-bottom:4px;">No maintenance payments recorded yet</div>
            <div style="font-size:13px;">Click <b>＋ Pay Maintenance</b> to pay via Cash, Cheque, UPI QR, or Bank Transfer.</div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<script>
function filterPayments(filter, chipEl) {
  document.querySelectorAll('#paymentFilterChips .chip').forEach(c => c.classList.remove('active'));
  if (chipEl) chipEl.classList.add('active');

  document.querySelectorAll('.payment-row').forEach(row => {
    const st = row.getAttribute('data-status') || '';
    const mode = row.getAttribute('data-mode') || '';
    let match = true;
    if (filter === 'pending') match = (st === 'pending');
    else if (filter === 'paid') match = (st === 'paid');
    else if (filter !== 'all') match = (mode.includes(filter));
    row.dataset.filterHidden = match ? '' : '1';
  });

  if (typeof window.refreshPagination === 'function') {
    window.refreshPagination(true);
  }
}
</script>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
