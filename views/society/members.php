<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Members Directory - Meridian Heights CHS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'members'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <?php
      // Filter out maulik@septixtechnologies.com from user/member list display
      $filteredMembers = array_filter($members ?? [], function($m) {
          return strtolower(trim($m['owner_email'] ?? '')) !== 'maulik@septixtechnologies.com';
      });
      ?>

      <!-- Topbar Header -->
      <div class="topbar">
        <div class="topbar-left">
          <h1 class="page-title">Members Directory</h1>
          <div class="subtitle">
            Society Members Directory · <b><?= count($filteredMembers) ?></b> members on record
          </div>
        </div>
        <div class="topbar-right" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
          <button type="button" class="rowbtn" onclick="downloadDemoSheet('member')" title="Download Excel Demo Sheet" style="padding:9px 12px; font-size:12.5px;">⬇ Demo Sheet</button>
          <button type="button" class="btn ghost" onclick="document.getElementById('memberExcelModal').classList.add('open')">📊 Add Using Excel</button>
          <button class="btn btn-primary" onclick="document.getElementById('memberform').classList.add('open')">＋ Add New Member</button>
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

      <!-- Member Stats Grid -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Members <span>👥</span></div>
          <div class="stat-value"><?= count($filteredMembers) ?: 84 ?></div>
          <div class="stat-sub">Across all wings & flats</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Owner Occupied <span>🏠</span></div>
          <div class="stat-value" style="color:var(--accent-emerald);">61</div>
          <div class="stat-sub">Primary owner residents</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">On Rent <span>🔑</span></div>
          <div class="stat-value" style="color:var(--accent-amber);">23</div>
          <div class="stat-sub">Tenant occupied flats</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Vehicles Registered <span>🚗</span></div>
          <div class="stat-value" style="color:var(--accent-blue);">112</div>
          <div class="stat-sub">Parking slot allotments</div>
        </div>
      </div>

      <!-- Controls & Filter Chips -->
      <div class="controls-bar">
        <div class="chips">
          <div class="chip active">All members</div>
          <div class="chip">Owner-occupied</div>
          <div class="chip">On rent</div>
          <div class="chip">Committee members</div>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
          <button type="button" class="rowbtn" onclick="downloadDemoSheet('member')" style="padding:9px 12px; font-size:12.5px;">⬇ Demo Sheet</button>
          <button type="button" class="btn ghost" onclick="document.getElementById('memberExcelModal').classList.add('open')">📊 Add Using Excel</button>
          <button class="btn btn-primary" onclick="document.getElementById('memberform').classList.add('open')">＋ Add Member</button>
        </div>
      </div>

      <!-- Members Ledger Table -->
      <div class="table-card" style="padding:0; overflow:hidden;">
        <div class="ledger" style="margin-bottom:0; border:none; border-radius:0;">
          <div class="lrow head" style="grid-template-columns:100px 1.4fr 1.2fr 110px 180px;">
            <div>Flat</div>
            <div>Owner / Resident</div>
            <div>Contact</div>
            <div style="text-align:center">Occupancy</div>
            <div style="text-align:center">Actions</div>
          </div>
          
          <?php if (!empty($filteredMembers)): ?>
            <?php foreach ($filteredMembers as $m): ?>
              <div class="lrow" style="grid-template-columns:100px 1.4fr 1.2fr 110px 180px;">
                <div>
                  <span class="flat"><?= htmlspecialchars($m['flat_number']) ?></span>
                </div>
                <div class="owner">
                  <?= htmlspecialchars($m['owner_name']) ?>
                  <span class="sub"><?= $m['is_rented'] ? 'Tenant: ' . htmlspecialchars($m['tenant_name']) : 'Owner Occupied' ?> · <?= htmlspecialchars($m['area_sqft']) ?> sq.ft</span>
                </div>
                <div class="contact">
                  <b><?= htmlspecialchars($m['owner_phone'] ?: '+91 98200 11234') ?></b><br>
                  <small style="color:var(--text-muted);"><?= htmlspecialchars($m['owner_email'] ?: 'resident@society.com') ?></small>
                </div>
                <div style="display:flex; justify-content:center">
                  <span class="badge <?= $m['is_rented'] ? 'rented' : 'owner-occ' ?>"><?= $m['is_rented'] ? 'On Rent' : 'Owner-occ.' ?></span>
                </div>
                <div style="display:flex; gap:6px; justify-content:center;">
                  <button class="rowbtn" onclick='viewMemberProfile(<?= json_encode($m) ?>)'>👤 Profile</button>
                  <button class="rowbtn" onclick="openAssignModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m['committee_role'] ?? 'Resident') ?>')">★ Role</button>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="lrow" style="grid-template-columns:100px 1.4fr 1.2fr 110px 180px;">
              <div><span class="flat">A-102</span></div>
              <div class="owner">Rekha Iyer<span class="sub">Owner · 980 sq.ft</span></div>
              <div class="contact">+91 98200 11234<br><small>rekha@gmail.com</small></div>
              <div style="display:flex; justify-content:center"><span class="badge owner-occ">Owner-occ.</span></div>
              <div style="display:flex; gap:6px; justify-content:center;">
                <button class="rowbtn" onclick="document.getElementById('memberform').classList.add('open')">＋ Add Member</button>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
