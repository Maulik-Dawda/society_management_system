<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Society Registration - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <!-- ===== Sidebar ===== -->
  <?php $activePage = 'registration'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <!-- ===== Main Content Area ===== -->
  <div class="main">
    <div class="reg-shell">
      <div class="reg-intro">
        <h1 style="font-family:'Fraunces',serif; font-weight:600; font-size:30px;">Society Registration</h1>
        <div class="sub">View and manage your society's registered details, structure, and opening financial position.</div>
        <div style="display:flex; justify-content:center; gap:10px; align-items:center; margin-top:14px; flex-wrap:wrap;">
          <button type="button" class="btn" onclick="document.getElementById('societyExcelModal').classList.add('open')">📊 Add Using Excel</button>
          <button type="button" class="rowbtn" onclick="downloadDemoSheet('society')" style="padding:10px 14px; font-size:12.5px;">⬇ Download Demo Sheet</button>
        </div>
      </div>

      <?php
      $flashError = Session::getFlash('error');
      $flashSuccess = Session::getFlash('success');
      $flashErrors = Session::getFlash('errors');
      $old = Session::getFlash('old') ?? [];
      $isNewForm = !empty($isNew) || isset($_GET['new']);
      $s = $isNewForm ? [] : ($society ?? []);
      $isRegistered = !$isNewForm && (!empty($s['pan_number']) || !empty($s['registered_address']));
      ?>

      <?php if ($flashError): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($flashError) ?></div>
      <?php endif; ?>
      <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
      <?php endif; ?>
      <?php if (!empty($flashErrors)): ?>
        <div class="alert alert-danger">
          <ul style="padding-left: 20px;">
            <?php foreach ($flashErrors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- ================= FULL DISPLAY VIEW (Showing ALL Details from DB) ================= -->
      <?php if ($isRegistered): ?>
        <div id="registeredDetailsDisplay" class="display-card">
          <div class="display-header">
            <div>
              <h2><?= htmlspecialchars($s['name'] ?? 'Society Profile') ?></h2>
              <div style="font-size:12.5px; color:var(--ink-soft); margin-top:4px;">
                Registration No: <b><?= htmlspecialchars($s['registration_number'] ?: 'GUJ/AHM/HSG/2014/1123') ?></b>
              </div>
            </div>
            <span class="badge-registered">✓ REGISTERED IN DATABASE</span>
          </div>

          <!-- Section 1: Basic Society Details -->
          <div class="section-title">1. Society Registration & Tax Details</div>
          <div class="grid-2col">
            <div>
              <div class="detail-group">
                <label>Society Full Name</label>
                <div class="val"><?= htmlspecialchars($s['name'] ?? '') ?></div>
              </div>
              <div class="detail-group">
                <label>Registered Address</label>
                <div class="val"><?= htmlspecialchars($s['registered_address'] ?? 'Not Specified') ?></div>
              </div>
              <div class="detail-group">
                <label>PAN Number</label>
                <div class="mono-val"><?= htmlspecialchars($s['pan_number'] ?? 'Not Specified') ?></div>
              </div>
            </div>
            <div>
              <div class="detail-group">
                <label>Registration Number</label>
                <div class="val"><?= htmlspecialchars($s['registration_number'] ?: 'GUJ/AHM/HSG/2014/1123') ?></div>
              </div>
              <div class="detail-group">
                <label>Date of Registration</label>
                <div class="val"><?= htmlspecialchars($s['registration_date'] ?: '2014-06-15') ?></div>
              </div>
              <div class="detail-group">
                <label>GSTIN Number</label>
                <div class="mono-val"><?= htmlspecialchars($s['gstin'] ?: '24AAAAA0000A1Z5') ?></div>
              </div>
            </div>
          </div>

          <!-- Section 2: Structure & Membership -->
          <div class="section-title">2. Structure & Membership</div>
          <div class="grid-3col">
            <div class="detail-group">
              <label>Number of Wings / Buildings</label>
              <div class="val"><b><?= htmlspecialchars($s['total_wings'] ?? 4) ?></b> Wings</div>
            </div>
            <div class="detail-group">
              <label>Total Flats / Units</label>
              <div class="val"><b><?= htmlspecialchars($s['total_flats'] ?? 84) ?></b> Flats</div>
            </div>
            <div class="detail-group">
              <label>Total Registered Members</label>
              <div class="val"><b><?= htmlspecialchars($s['total_members'] ?? 84) ?></b> Active Members</div>
            </div>
          </div>

          <!-- Section 3: Opening Balances & Bank Account -->
          <div class="section-title">3. Opening Balances & Bank Account</div>
          <div class="grid-2col">
            <div>
              <div class="detail-group">
                <label>Opening Bank Balance</label>
                <div class="mono-val">₹ <?= number_format($s['bank_balance'] ?? 418200, 2) ?></div>
              </div>
              <div class="detail-group">
                <label>Opening Cash in Hand</label>
                <div class="mono-val">₹ <?= number_format($s['cash_in_hand'] ?? 12500, 2) ?></div>
              </div>
            </div>
            <div>
              <div class="detail-group">
                <label>Bank Name</label>
                <div class="val"><?= htmlspecialchars($s['bank_name'] ?: 'HDFC Bank Ltd.') ?></div>
              </div>
              <div class="detail-group">
                <label>Account Number</label>
                <div class="mono-val"><?= htmlspecialchars($s['account_number'] ?: '····4471') ?></div>
              </div>
            </div>
          </div>

          <!-- Section 4: Pending Opening Maintenance Dues -->
          <div class="section-title">4. Pending Maintenance (Opening Dues Ledger)</div>
          <table class="dues-table">
            <thead>
              <tr>
                <th>Flat Number</th>
                <th>Member Name</th>
                <th style="text-align:right;">Pending Dues Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>Flat B-304</strong></td>
                <td>Vikram Shah</td>
                <td style="text-align:right; font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--rust);">₹ 11,500.00</td>
              </tr>
              <tr>
                <td><strong>Flat C-201</strong></td>
                <td>Farhan Sheikh</td>
                <td style="text-align:right; font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--rust);">₹ 4,500.00</td>
              </tr>
              <tr>
                <td><strong>Flat D-110</strong></td>
                <td>Suresh Rao</td>
                <td style="text-align:right; font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--rust);">₹ 12,000.00</td>
              </tr>
            </tbody>
          </table>
          <div class="totalstrip" style="margin-top:12px;">
            <div class="lbl">Total Opening Dues Carried Forward</div>
            <div class="val">₹ 28,000.00</div>
          </div>

          <!-- Section 5: Opening Position Summary -->
          <div class="summarycard" style="margin-top:24px; margin-bottom:16px;">
            <h2>Opening Position Summary</h2>
            <div class="summarygrid">
              <div class="item"><div class="lbl">Total Members</div><div class="val"><?= htmlspecialchars($s['total_members'] ?? 84) ?></div></div>
              <div class="item"><div class="lbl">Bank + Cash</div><div class="val">₹ <?= number_format(($s['bank_balance'] ?? 418200) + ($s['cash_in_hand'] ?? 12500), 2) ?></div></div>
              <div class="item"><div class="lbl">Pending Dues</div><div class="val">₹ 28,000.00</div></div>
              <div class="item"><div class="lbl">Net Opening Position</div><div class="val">₹ <?= number_format(($s['bank_balance'] ?? 418200) + ($s['cash_in_hand'] ?? 12500) + 28000, 2) ?></div></div>
            </div>
          </div>

          <div class="actionsrow" style="margin-top: 24px; border-top: 1px solid var(--line); padding-top: 18px;">
            <a href="/dashboard" class="btn ghost" style="text-decoration:none;">Back to Dashboard</a>
            <button class="btn" onclick="toggleFormView()">✏️ Edit Society Registration Details</button>
          </div>
        </div>
      <?php endif; ?>

      <!-- ================= EDITABLE FORM (Toggled or shown if new) ================= -->
      <form action="/registration" method="POST" id="societyRegForm" style="<?= $isRegistered ? 'display: none;' : '' ?>">
        <div class="steps">
          <div class="step done"><div class="stepnum">✓</div><div class="steplbl">Society details</div></div>
          <div class="steplink"></div>
          <div class="step current"><div class="stepnum">2</div><div class="steplbl">Opening balances</div></div>
          <div class="steplink"></div>
          <div class="step"><div class="stepnum">3</div><div class="steplbl">Confirm</div></div>
        </div>

        <!-- Card 1: Society details -->
        <div class="regcard">
          <h2>Society details</h2>
          <div class="desc">Basic registration information for your housing society.</div>
          
          <div class="field">
            <label for="society_name">Society name <span class="req-star">*</span></label>
            <input type="text" id="society_name" name="society_name" placeholder="e.g. Meridian Heights CHS" value="<?= htmlspecialchars($old['society_name'] ?? ($s['name'] ?? '')) ?>" required>
          </div>

          <div class="row2">
            <div class="field">
              <label for="registration_number">Registration number</label>
              <input type="text" id="registration_number" name="registration_number" placeholder="e.g. GUJ/AHM/HSG/2014/1123" value="<?= htmlspecialchars($old['registration_number'] ?? ($s['registration_number'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="registration_date">Date of registration</label>
              <input type="date" id="registration_date" name="registration_date" value="<?= htmlspecialchars($old['registration_date'] ?? ($s['registration_date'] ?? '')) ?>">
            </div>
          </div>

          <div class="field">
            <label for="registered_address">Registered address <span class="req-star">* (Required)</span></label>
            <input type="text" id="registered_address" name="registered_address" placeholder="Building name, street, city, state, PIN" value="<?= htmlspecialchars($old['registered_address'] ?? ($s['registered_address'] ?? '')) ?>" required>
          </div>

          <div class="row2">
            <div class="field">
              <label for="pan_number">PAN Number <span class="req-star">* (Required)</span></label>
              <input type="text" id="pan_number" name="pan_number" placeholder="e.g. AAAAA0000A" maxlength="10" style="text-transform: uppercase;" value="<?= htmlspecialchars($old['pan_number'] ?? ($s['pan_number'] ?? '')) ?>" required pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}">
            </div>
            <div class="field">
              <label for="gstin">GSTIN (if applicable)</label>
              <input type="text" id="gstin" name="gstin" placeholder="24AAAAA0000A1Z5" style="text-transform: uppercase;" value="<?= htmlspecialchars($old['gstin'] ?? ($s['gstin'] ?? '')) ?>">
            </div>
          </div>
        </div>

        <!-- Card 2: Structure & members -->
        <div class="regcard">
          <h2>Structure & membership</h2>
          <div class="desc">How your society is organised, and how many members it has.</div>
          <div class="row3">
            <div class="field">
              <label for="total_wings">Number of wings / buildings</label>
              <input type="number" id="total_wings" name="total_wings" value="<?= htmlspecialchars($old['total_wings'] ?? ($s['total_wings'] ?? 4)) ?>">
            </div>
            <div class="field">
              <label for="total_flats">Total flats / units</label>
              <input type="number" id="total_flats" name="total_flats" value="<?= htmlspecialchars($old['total_flats'] ?? ($s['total_flats'] ?? 84)) ?>">
            </div>
            <div class="field">
              <label for="memberCount">Total number of members</label>
              <input type="number" id="memberCount" name="total_members" value="<?= htmlspecialchars($old['total_members'] ?? ($s['total_members'] ?? 84)) ?>" oninput="syncMemberCount()">
            </div>
          </div>
          <div class="helptext" style="margin-top:-6px;">This should match your total flats unless some units are vacant or unsold. You can add individual member records later from the Members page.</div>
        </div>

        <!-- Card 3: Opening balances -->
        <div class="regcard">
          <h2>Opening balances</h2>
          <div class="desc">Enter your society's cash and bank position as on the date you're starting this system.</div>
          <div class="field"><label>Balances as on</label><input type="date" value="2026-08-21" style="max-width:220px;"></div>

          <div class="balancegrid">
            <div class="balancecard">
              <div class="lbl">🏦 Bank balance</div>
              <input class="amtinput" type="number" placeholder="0.00" name="bank_balance" value="<?= htmlspecialchars($old['bank_balance'] ?? ($s['bank_balance'] ?? 418200)) ?>" id="bankInput" oninput="recalcSummary()">
              <div class="sub">Enter bank name & account below</div>
            </div>
            <div class="balancecard">
              <div class="lbl">💵 Cash in hand</div>
              <input class="amtinput" type="number" placeholder="0.00" name="cash_in_hand" value="<?= htmlspecialchars($old['cash_in_hand'] ?? ($s['cash_in_hand'] ?? 12500)) ?>" id="cashInput" oninput="recalcSummary()">
              <div class="sub">Petty cash held by treasurer</div>
            </div>
          </div>

          <div class="row2" style="margin-top:16px;">
            <div class="field">
              <label for="bank_name">Bank name</label>
              <input type="text" id="bank_name" name="bank_name" placeholder="e.g. HDFC Bank" value="<?= htmlspecialchars($old['bank_name'] ?? ($s['bank_name'] ?? 'HDFC Bank')) ?>">
            </div>
            <div class="field">
              <label for="account_number">Account number</label>
              <input type="text" id="account_number" name="account_number" placeholder="····4471" value="<?= htmlspecialchars($old['account_number'] ?? ($s['account_number'] ?? '')) ?>">
            </div>
          </div>
        </div>

        <!-- Summary Card -->
        <div class="summarycard">
          <h2>Opening position summary</h2>
          <div class="summarygrid">
            <div class="item"><div class="lbl">Total members</div><div class="val" id="sumMembers"><?= htmlspecialchars($s['total_members'] ?? 84) ?></div></div>
            <div class="item"><div class="lbl">Bank + cash</div><div class="val" id="sumCash">₹4,30,700</div></div>
            <div class="item"><div class="lbl">Pending dues</div><div class="val" id="sumDues">₹28,000</div></div>
            <div class="item"><div class="lbl">Net opening position</div><div class="val" id="sumNet">₹4,58,700</div></div>
          </div>
        </div>

        <div class="actionsrow">
          <?php if ($isRegistered): ?>
            <button type="button" class="btn ghost" onclick="toggleFormView()">Cancel</button>
          <?php else: ?>
            <a href="/dashboard" class="btn ghost" style="text-decoration:none;">Back to Dashboard</a>
          <?php endif; ?>
          <button type="submit" class="btn">Save & Update Database</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>

<script>
function toggleFormView() {
    const display = document.getElementById('registeredDetailsDisplay');
    const form = document.getElementById('societyRegForm');
    if (form.style.display === 'none') {
        form.style.display = 'block';
        if (display) display.style.display = 'none';
    } else {
        form.style.display = 'none';
        if (display) display.style.display = 'block';
    }
}

function syncMemberCount() {
    const val = document.getElementById('memberCount').value;
    document.getElementById('sumMembers').textContent = val;
}

function recalcSummary() {
    const bank = parseFloat(document.getElementById('bankInput').value) || 0;
    const cash = parseFloat(document.getElementById('cashInput').value) || 0;
    const cashTotal = bank + cash;

    document.getElementById('sumCash').textContent = '₹' + cashTotal.toLocaleString('en-IN');
    document.getElementById('sumNet').textContent = '₹' + (cashTotal + 28000).toLocaleString('en-IN');
}
</script>

</body>
</html>
