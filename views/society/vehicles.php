<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Parking Allocation & Vehicles - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'vehicles'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <?php
      $allocList = $allocations ?? [];
      $vehList = $vehicles ?? [];
      $memberList = $members ?? [];

      $totalSlots = count($allocList);
      $allocatedCount = count(array_filter($allocList, fn($a) => ($a['status'] ?? 'Allocated') === 'Allocated'));
      $coveredCount = count(array_filter($allocList, fn($a) => in_array($a['slot_type'] ?? '', ['Covered', 'Stilt', 'Basement'])));
      $totalVehicles = count($vehList);
      ?>

      <div class="topbar">
        <div>
          <h1>Parking Allocation & Vehicles</h1>
          <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">Assign and manage parking numbers for each flat & track resident vehicles.</div>
        </div>
        <div class="meta">Parking Slots<br><b><?= $allocatedCount ?></b> allocated / <b><?= $totalVehicles ?></b> vehicles</div>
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

      <div class="stats-grid">
        <div class="stat-card">
          <div class="label">Total Parking Slots</div>
          <div class="val"><?= $totalSlots ?></div>
          <div class="sub">Configured slots</div>
        </div>
        <div class="stat-card">
          <div class="label">Allocated to Flats</div>
          <div class="val" style="color:var(--primary);"><?= $allocatedCount ?></div>
          <div class="sub">Active flat assignments</div>
        </div>
        <div class="stat-card">
          <div class="label">Covered / Stilt / Basement</div>
          <div class="val"><?= $coveredCount ?></div>
          <div class="sub">Sheltered slots</div>
        </div>
        <div class="stat-card">
          <div class="label">Registered Vehicles</div>
          <div class="val"><?= $totalVehicles ?></div>
          <div class="sub">Cars & Two-wheelers</div>
        </div>
      </div>

      <!-- Module Tabs -->
      <div class="controls" style="margin-bottom:20px;">
        <div class="chips">
          <button type="button" class="chip active" id="tabParkingBtn" onclick="switchParkingTab('parking')">🅿️ Parking Allocation (<?= $totalSlots ?>)</button>
          <button type="button" class="chip" id="tabVehiclesBtn" onclick="switchParkingTab('vehicles')">🚗 Registered Vehicles (<?= $totalVehicles ?>)</button>
        </div>
        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
          <input type="text" id="parkingSearch" class="form-control" placeholder="Search flat or parking no..." oninput="filterParkingRows()" style="width:220px; padding:9px 14px; font-size:13px;">
          <button type="button" class="btn" onclick="openAllocateDrawer()">＋ Allocate Parking</button>
          <button type="button" class="btn ghost" onclick="document.getElementById('regform').classList.add('open')">＋ Register Vehicle</button>
        </div>
      </div>

      <!-- TAB 1: PARKING ALLOCATION -->
      <div id="parkingSection">
        <div class="ledger">
          <div class="lrow head" style="grid-template-columns:110px 130px 120px 120px 1fr 100px 150px;">
            <div>Flat No.</div>
            <div>Parking No.</div>
            <div>Slot Type</div>
            <div>Vehicle Type</div>
            <div>Resident / Notes</div>
            <div style="text-align:center;">Status</div>
            <div style="text-align:right;">Manage</div>
          </div>

          <?php if (!empty($allocList)): ?>
            <?php foreach ($allocList as $a): ?>
              <?php
                $st = $a['status'] ?? 'Allocated';
                $stClass = ($st === 'Allocated') ? 'paid' : (($st === 'Reserved') ? 'pending' : 'open');
              ?>
              <div class="lrow parking-row"
                   data-search="<?= htmlspecialchars(strtolower(($a['flat_number'] ?? '') . ' ' . ($a['parking_number'] ?? '') . ' ' . ($a['allocated_to'] ?? ''))) ?>"
                   style="grid-template-columns:110px 130px 120px 120px 1fr 100px 150px;">
                <div class="flat"><?= htmlspecialchars($a['flat_number']) ?></div>
                <div class="slot"><?= htmlspecialchars($a['parking_number']) ?></div>
                <div style="font-size:13px; font-weight:500;"><?= htmlspecialchars($a['slot_type'] ?? 'Covered') ?></div>
                <div style="font-size:13px; color:var(--text-muted);"><?= htmlspecialchars($a['vehicle_type'] ?? 'Car') ?></div>
                <div class="vmodel">
                  <?= htmlspecialchars($a['allocated_to'] ?: 'Flat Owner') ?>
                  <?php if (!empty($a['notes'])): ?>
                    <span class="sub"><?= htmlspecialchars($a['notes']) ?></span>
                  <?php endif; ?>
                </div>
                <div style="display:flex; justify-content:center;">
                  <span class="status <?= $stClass ?>"><?= htmlspecialchars($st) ?></span>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:6px;">
                  <button type="button" class="rowbtn"
                          onclick='openEditParking(<?= json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                  <form action="/parking/delete" method="POST" style="display:inline;" onsubmit="return confirm('Remove parking allocation <?= htmlspecialchars($a['parking_number']) ?>?');">
                    <input type="hidden" name="id" value="<?= intval($a['id']) ?>">
                    <button type="submit" class="rowbtn" style="color:var(--accent-rose); border-color:rgba(225,29,72,0.3);">Remove</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="padding:36px 20px; text-align:center; color:var(--text-muted);">
              <div style="font-size:28px; margin-bottom:8px;">🅿️</div>
              <div style="font-weight:600; color:var(--text-main); margin-bottom:4px;">No parking numbers allocated yet</div>
              <div style="font-size:13px; margin-bottom:14px;">Click <b>＋ Allocate Parking</b> to assign a parking number to any flat.</div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- TAB 2: REGISTERED VEHICLES -->
      <div id="vehiclesSection" style="display:none;">
        <div class="ledger">
          <div class="lrow head" style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
            <div>Vehicle no.</div><div>Make & Model</div><div>Flat</div><div>Parking slot</div><div style="text-align:center">Status</div>
          </div>
          
          <?php if (!empty($vehList)): ?>
            <?php foreach ($vehList as $v): ?>
              <div class="lrow vehicle-row"
                   data-search="<?= htmlspecialchars(strtolower(($v['flat_number'] ?? '') . ' ' . ($v['vehicle_number'] ?? '') . ' ' . ($v['parking_slot'] ?? ''))) ?>"
                   style="grid-template-columns:140px 1.2fr 90px 110px 90px;">
                <div class="vnum"><?= htmlspecialchars($v['vehicle_number']) ?></div>
                <div class="vmodel">
                  <?= htmlspecialchars($v['make_model'] ?: 'Vehicle') ?>
                  <span class="sub"><?= htmlspecialchars($v['vehicle_type']) ?> · <?= htmlspecialchars($v['colour'] ?: 'Standard') ?></span>
                </div>
                <div class="flat"><?= htmlspecialchars($v['flat_number']) ?></div>
                <div class="slot"><?= htmlspecialchars($v['parking_slot'] ?: 'Unassigned') ?></div>
                <div style="display:flex; justify-content:center">
                  <span class="status <?= strtolower($v['status']) === 'guest' ? 'guest' : 'active' ?>"><?= htmlspecialchars($v['status']) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="padding:36px 20px; text-align:center; color:var(--text-muted);">
              <div style="font-size:28px; margin-bottom:8px;">🚗</div>
              <div style="font-weight:600; color:var(--text-main); margin-bottom:4px;">No vehicles registered yet</div>
              <div style="font-size:13px;">Click <b>＋ Register Vehicle</b> to add a resident vehicle.</div>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Allocate / Edit Parking Drawer -->
<div class="overlay" id="parkingModal">
  <form class="drawer" id="parkingForm" action="/parking/allocate" method="POST">
    <button type="button" class="close-btn" onclick="document.getElementById('parkingModal').classList.remove('open')">✕</button>
    <h2 id="parkingModalTitle">Allocate Parking Slot</h2>
    <div class="hint" id="parkingModalHint">Assign a dedicated parking number to a society flat.</div>
    <input type="hidden" name="id" id="parkingEditId" value="">

    <div class="row2">
      <div class="field">
        <label>Flat Number *</label>
        <input type="text" name="flat_number" id="pFlatNumber" list="societyFlatsList" placeholder="e.g. A-101" required>
        <datalist id="societyFlatsList">
          <?php foreach ($memberList as $m): ?>
            <option value="<?= htmlspecialchars($m['flat_number']) ?>"><?= htmlspecialchars($m['flat_number'] . ' - ' . ($m['owner_name'] ?? '')) ?></option>
          <?php endforeach; ?>
        </datalist>
      </div>
      <div class="field">
        <label>Parking Number *</label>
        <input type="text" name="parking_number" id="pParkingNumber" placeholder="e.g. P-101 or A-P01" required>
      </div>
    </div>

    <div class="row2">
      <div class="field">
        <label>Slot Type</label>
        <select name="slot_type" id="pSlotType">
          <option value="Covered">Covered</option>
          <option value="Stilt">Stilt</option>
          <option value="Basement">Basement</option>
          <option value="Open">Open</option>
          <option value="Two-Wheeler">Two-Wheeler Bay</option>
          <option value="EV">EV Charging Slot</option>
        </select>
      </div>
      <div class="field">
        <label>Vehicle Type</label>
        <select name="vehicle_type" id="pVehicleType">
          <option value="Car">Car (4-Wheeler)</option>
          <option value="Two-wheeler">Two-Wheeler</option>
          <option value="Both">Both / Tandem</option>
        </select>
      </div>
    </div>

    <div class="row2">
      <div class="field">
        <label>Allocated To (Owner / Resident)</label>
        <input type="text" name="allocated_to" id="pAllocatedTo" placeholder="Optional resident name">
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status" id="pStatus">
          <option value="Allocated">Allocated</option>
          <option value="Reserved">Reserved</option>
          <option value="Vacant">Vacant</option>
        </select>
      </div>
    </div>

    <div class="field">
      <label>Notes</label>
      <input type="text" name="notes" id="pNotes" placeholder="e.g. Near Wing A lift, EV point installed">
    </div>

    <button type="submit" class="save-btn" id="parkingSubmitBtn">Save Parking Allocation</button>
  </form>
</div>

<script>
function switchParkingTab(tab) {
  const pSec = document.getElementById('parkingSection');
  const vSec = document.getElementById('vehiclesSection');
  const pBtn = document.getElementById('tabParkingBtn');
  const vBtn = document.getElementById('tabVehiclesBtn');

  if (tab === 'vehicles') {
    pSec.style.display = 'none';
    vSec.style.display = 'block';
    vBtn.classList.add('active');
    pBtn.classList.remove('active');
  } else {
    pSec.style.display = 'block';
    vSec.style.display = 'none';
    pBtn.classList.add('active');
    vBtn.classList.remove('active');
  }
}

function filterParkingRows() {
  const q = (document.getElementById('parkingSearch').value || '').trim().toLowerCase();
  document.querySelectorAll('.parking-row, .vehicle-row').forEach(row => {
    const text = row.getAttribute('data-search') || '';
    const match = (!q || text.includes(q));
    row.dataset.filterHidden = match ? '' : '1';
  });
  if (typeof window.refreshPagination === 'function') {
    window.refreshPagination(true);
  }
}

function openAllocateDrawer() {
  document.getElementById('parkingForm').action = '/parking/allocate';
  document.getElementById('parkingModalTitle').textContent = 'Allocate Parking Slot';
  document.getElementById('parkingModalHint').textContent = 'Assign a dedicated parking number to a society flat.';
  document.getElementById('parkingSubmitBtn').textContent = 'Allocate Parking Slot';
  document.getElementById('parkingEditId').value = '';
  document.getElementById('pFlatNumber').value = '';
  document.getElementById('pParkingNumber').value = '';
  document.getElementById('pSlotType').value = 'Covered';
  document.getElementById('pVehicleType').value = 'Car';
  document.getElementById('pAllocatedTo').value = '';
  document.getElementById('pStatus').value = 'Allocated';
  document.getElementById('pNotes').value = '';
  document.getElementById('parkingModal').classList.add('open');
}

function openEditParking(data) {
  document.getElementById('parkingForm').action = '/parking/update';
  document.getElementById('parkingModalTitle').textContent = 'Manage Parking Allocation';
  document.getElementById('parkingModalHint').textContent = 'Update flat assignment, parking number, or status.';
  document.getElementById('parkingSubmitBtn').textContent = 'Update Allocation';
  document.getElementById('parkingEditId').value = data.id || '';
  document.getElementById('pFlatNumber').value = data.flat_number || '';
  document.getElementById('pParkingNumber').value = data.parking_number || '';
  document.getElementById('pSlotType').value = data.slot_type || 'Covered';
  document.getElementById('pVehicleType').value = data.vehicle_type || 'Car';
  document.getElementById('pAllocatedTo').value = data.allocated_to || '';
  document.getElementById('pStatus').value = data.status || 'Allocated';
  document.getElementById('pNotes').value = data.notes || '';
  document.getElementById('parkingModal').classList.add('open');
}
</script>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
