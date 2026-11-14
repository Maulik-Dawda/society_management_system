<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Managing Committee - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'committee'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <?php
      // Filter out maulik@septixtechnologies.com from user/member list display
      $filteredMembers = array_filter($allMembers ?? [], function($m) {
          return strtolower(trim($m['owner_email'] ?? '')) !== 'maulik@septixtechnologies.com';
      });

      // Extract specific office bearers
      $chairman = null;
      $secretary = null;
      $treasurer = null;
      $generalCommittee = [];
      $normalResidents = [];

      foreach ($filteredMembers as $m) {
          $role = $m['committee_role'] ?? 'Resident';
          if ($role === 'Chairman') $chairman = $m;
          elseif ($role === 'Secretary') $secretary = $m;
          elseif ($role === 'Treasurer') $treasurer = $m;
          elseif ($role === 'Committee Member') $generalCommittee[] = $m;
          else $normalResidents[] = $m;
      }
      ?>

      <div class="topbar">
        <h1>Managing Committee</h1>
        <div class="meta">Society Executive Body<br><b><?= count($filteredMembers) ?></b> residents total</div>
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

      <!-- Statistics Bar -->
      <div class="stats">
        <div class="stat"><div class="label">Office Bearers</div><div class="val"><?= ($chairman ? 1 : 0) + ($secretary ? 1 : 0) + ($treasurer ? 1 : 0) ?></div><div class="sub">Chairman, Sec., Treas.</div></div>
        <div class="stat"><div class="label">Committee Members</div><div class="val"><?= count($generalCommittee) ?></div><div class="sub">Executive members</div></div>
        <div class="stat"><div class="label">Normal Residents</div><div class="val"><?= count($normalResidents) ?></div><div class="sub">General members</div></div>
        <div class="stat"><div class="label">Total Roster</div><div class="val"><?= count($filteredMembers) ?></div><div class="sub">Active flat records</div></div>
      </div>

      <!-- Executive Office Bearers Cards -->
      <h2 style="font-family:'Fraunces',serif; font-size:20px; margin-bottom:16px; color:var(--green-dark);">Executive Office Bearers</h2>
      <div class="exec-grid">
        
        <!-- Chairman Card -->
        <div class="exec-card chairman">
          <span class="role-tag">★ Society Chairman</span>
          <div class="person">
            <div class="person-avatar"><?= $chairman ? strtoupper(substr($chairman['owner_name'], 0, 1)) : '?' ?></div>
            <div>
              <div class="name"><?= $chairman ? htmlspecialchars($chairman['owner_name']) : 'Not Appointed' ?></div>
              <div class="flat-info">Flat: <?= $chairman ? htmlspecialchars($chairman['flat_number']) : 'N/A' ?></div>
            </div>
          </div>
          <div class="contact-info">
            📞 Phone: <?= $chairman ? htmlspecialchars($chairman['owner_phone'] ?: 'N/A') : 'N/A' ?><br>
            ✉ Email: <?= $chairman ? htmlspecialchars($chairman['owner_email'] ?: 'N/A') : 'N/A' ?>
          </div>
          <button class="action-btn" onclick="openAssignModal(<?= $chairman ? $chairman['id'] : '' ?>, 'Chairman')">Assign / Change Chairman</button>
        </div>

        <!-- Secretary Card -->
        <div class="exec-card secretary">
          <span class="role-tag">📜 General Secretary</span>
          <div class="person">
            <div class="person-avatar"><?= $secretary ? strtoupper(substr($secretary['owner_name'], 0, 1)) : '?' ?></div>
            <div>
              <div class="name"><?= $secretary ? htmlspecialchars($secretary['owner_name']) : 'Not Appointed' ?></div>
              <div class="flat-info">Flat: <?= $secretary ? htmlspecialchars($secretary['flat_number']) : 'N/A' ?></div>
            </div>
          </div>
          <div class="contact-info">
            📞 Phone: <?= $secretary ? htmlspecialchars($secretary['owner_phone'] ?: 'N/A') : 'N/A' ?><br>
            ✉ Email: <?= $secretary ? htmlspecialchars($secretary['owner_email'] ?: 'N/A') : 'N/A' ?>
          </div>
          <button class="action-btn" onclick="openAssignModal(<?= $secretary ? $secretary['id'] : '' ?>, 'Secretary')">Assign / Change Secretary</button>
        </div>

        <!-- Treasurer Card -->
        <div class="exec-card treasurer">
          <span class="role-tag">💰 Society Treasurer</span>
          <div class="person">
            <div class="person-avatar"><?= $treasurer ? strtoupper(substr($treasurer['owner_name'], 0, 1)) : '?' ?></div>
            <div>
              <div class="name"><?= $treasurer ? htmlspecialchars($treasurer['owner_name']) : 'Not Appointed' ?></div>
              <div class="flat-info">Flat: <?= $treasurer ? htmlspecialchars($treasurer['flat_number']) : 'N/A' ?></div>
            </div>
          </div>
          <div class="contact-info">
            📞 Phone: <?= $treasurer ? htmlspecialchars($treasurer['owner_phone'] ?: 'N/A') : 'N/A' ?><br>
            ✉ Email: <?= $treasurer ? htmlspecialchars($treasurer['owner_email'] ?: 'N/A') : 'N/A' ?>
          </div>
          <button class="action-btn" onclick="openAssignModal(<?= $treasurer ? $treasurer['id'] : '' ?>, 'Treasurer')">Assign / Change Treasurer</button>
        </div>

      </div>

      <!-- Controls & Roster Filter -->
      <div class="controls">
        <h2 style="font-family:'Fraunces',serif; font-size:20px; color:var(--green-dark);">Society Roster & Designation Assignment</h2>
        <button class="btn" onclick="document.getElementById('assignCommitteeModal').classList.add('open')">＋ Assign Committee Role</button>
      </div>

      <!-- Complete Society Roster Ledger -->
      <div class="ledger">
        <div class="lrow head" style="grid-template-columns:90px 1.2fr 1.2fr 140px 110px;">
          <div>Flat</div><div>Member Name</div><div>Contact</div><div style="text-align:center">Designated Role</div><div style="text-align:center">Action</div>
        </div>
        
        <?php if (!empty($filteredMembers)): ?>
          <?php foreach ($filteredMembers as $m): ?>
            <?php 
              $role = $m['committee_role'] ?? 'Resident';
              $badgeClass = 'resident';
              if ($role === 'Chairman') $badgeClass = 'chairman';
              elseif ($role === 'Secretary') $badgeClass = 'secretary';
              elseif ($role === 'Treasurer') $badgeClass = 'treasurer';
              elseif ($role === 'Committee Member') $badgeClass = 'committee';
            ?>
            <div class="lrow" style="grid-template-columns:90px 1.2fr 1.2fr 140px 110px;">
              <div class="flat"><?= htmlspecialchars($m['flat_number']) ?></div>
              <div class="owner">
                <?= htmlspecialchars($m['owner_name']) ?>
                <span class="sub"><?= $m['is_rented'] ? 'Tenant: ' . htmlspecialchars($m['tenant_name']) : 'Owner Occupied' ?> · <?= htmlspecialchars($m['area_sqft']) ?> sq.ft</span>
              </div>
              <div class="contact">
                <?= htmlspecialchars($m['owner_phone'] ?: '+91 98200 11234') ?><br>
                <small><?= htmlspecialchars($m['owner_email'] ?: 'resident@society.com') ?></small>
              </div>
              <div style="display:flex; justify-content:center">
                <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($role) ?></span>
              </div>
              <div style="text-align:center">
                <button class="rowbtn" onclick="openAssignModal(<?= $m['id'] ?>, '<?= htmlspecialchars($role) ?>')">Edit Role</button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="lrow" style="grid-template-columns:90px 1.2fr 1.2fr 140px 110px;">
            <div class="flat">A-102</div><div class="owner">Rekha Iyer<span class="sub">Owner · 980 sq.ft</span></div>
            <div class="contact">+91 98200 11234</div>
            <div style="display:flex; justify-content:center"><span class="badge resident">Resident</span></div>
            <div style="text-align:center"><button class="rowbtn" onclick="document.getElementById('assignCommitteeModal').classList.add('open')">Edit Role</button></div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>

<script>
function openAssignModal(memberId, role) {
    if (memberId) {
        const select = document.getElementById('assignMemberId');
        if (select) select.value = memberId;
    }
    if (role) {
        const roleSelect = document.getElementById('assignCommitteeRoleSelect');
        if (roleSelect) roleSelect.value = role;
    }
    const modal = document.getElementById('assignCommitteeModal');
    if (modal) modal.classList.add('open');
}
</script>
</body>
</html>
