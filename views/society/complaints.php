<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resident Complaints - Meridian Heights CHS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'complaints'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <div class="topbar-left">
          <h1 class="page-title">Resident Complaints & Helpdesk</h1>
          <div class="subtitle">
            Helpdesk & Support · <b><?= count($complaints ?? []) ?></b> issues registered
          </div>
        </div>
        <div class="topbar-right">
          <button class="btn btn-primary" onclick="document.getElementById('fileComplaintModal').classList.add('open')">＋ File New Complaint</button>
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

      <!-- KPI Stat Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Complaints <span>📋</span></div>
          <div class="stat-value"><?= count($complaints ?? []) ?></div>
          <div class="stat-sub">All registered tickets</div>
        </div>
        <div class="stat-card warn">
          <div class="stat-label">Open Issues <span>⏳</span></div>
          <div class="stat-value" style="color:var(--accent-rose);">
            <?= count(array_filter($complaints ?? [], fn($c) => ($c['status'] ?? 'Open') === 'Open')) ?>
          </div>
          <div class="stat-sub">Pending committee review</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">In Progress <span>🔧</span></div>
          <div class="stat-value" style="color:var(--accent-amber);">
            <?= count(array_filter($complaints ?? [], fn($c) => ($c['status'] ?? '') === 'In Progress')) ?>
          </div>
          <div class="stat-sub">Vendor work assigned</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Resolved <span>✓</span></div>
          <div class="stat-value" style="color:var(--accent-emerald);">
            <?= count(array_filter($complaints ?? [], fn($c) => in_array($c['status'] ?? '', ['Resolved', 'Closed']))) ?>
          </div>
          <div class="stat-sub">Closed successfully</div>
        </div>
      </div>

      <!-- Controls -->
      <div class="controls-bar">
        <div class="chips">
          <div class="chip active">All Tickets</div>
          <div class="chip">Open</div>
          <div class="chip">In Progress</div>
          <div class="chip">Resolved</div>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('fileComplaintModal').classList.add('open')">＋ File Complaint</button>
      </div>

      <!-- Complaints Table -->
      <div class="table-card" style="padding:0; overflow:hidden;">
        <div class="ledger" style="margin-bottom:0; border:none; border-radius:0;">
          <div class="lrow head" style="grid-template-columns:90px 1.4fr 1.2fr 110px 110px 130px;">
            <div>Flat</div>
            <div>Subject / Issue</div>
            <div>Description</div>
            <div style="text-align:center">Category</div>
            <div style="text-align:center">Status</div>
            <div style="text-align:center">Update Status</div>
          </div>
          
          <?php if (!empty($complaints)): ?>
            <?php foreach ($complaints as $comp): ?>
              <?php 
                $stVal = $comp['status'] ?? 'Open';
                $stClass = strtolower(str_replace(' ', '-', $stVal));
                $createdTime = !empty($comp['created_at']) ? date('d M Y, h:i A', strtotime($comp['created_at'])) : 'Recent';
              ?>
              <div class="lrow" style="grid-template-columns:90px 1.4fr 1.2fr 110px 110px 130px;">
                <div>
                  <span class="flat"><?= htmlspecialchars($comp['flat_number'] ?? 'N/A') ?></span>
                </div>
                <div>
                  <div style="font-weight:700; font-size:14px; color:var(--text-main);">
                    <?= htmlspecialchars($comp['title'] ?? 'Untitled') ?>
                  </div>
                  <span style="font-size:11.5px; color:var(--text-muted);"><?= $createdTime ?></span>
                </div>
                <div style="font-size:12.5px; color:var(--text-soft); line-height:1.4;">
                  <?= htmlspecialchars($comp['description'] ?? '') ?>
                  <?php
                    $compImgs = json_decode($comp['images_json'] ?? '[]', true);
                    if (!empty($compImgs) && is_array($compImgs)):
                  ?>
                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:6px;">
                      <?php foreach ($compImgs as $imgIdx => $imgPath): ?>
                        <a href="/<?= htmlspecialchars(ltrim($imgPath, '/')) ?>" target="_blank" class="rowbtn" style="font-size:10.5px; padding:3px 8px;">🖼 Photo <?= $imgIdx + 1 ?></a>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <div style="text-align:center; font-size:12px; color:var(--text-muted); font-weight:500;">
                  <?= htmlspecialchars($comp['category'] ?? 'General') ?>
                </div>
                <div style="display:flex; justify-content:center">
                  <span class="status <?= $stClass ?>"><?= htmlspecialchars($stVal) ?></span>
                </div>
                <div style="text-align:center">
                  <?php
                    $cRoleLower = strtolower($userRole ?? ($_SESSION['user_role'] ?? 'Resident'));
                    $canUpdateComp = !empty($_SESSION['is_admin']) || (
                        strpos($cRoleLower, 'chairman') !== false ||
                        strpos($cRoleLower, 'secretary') !== false ||
                        strpos($cRoleLower, 'treasurer') !== false ||
                        strpos($cRoleLower, 'committee member') !== false
                    );
                  ?>
                  <?php if ($canUpdateComp): ?>
                    <form action="/complaints/update-status" method="POST" style="display:inline-block;">
                      <input type="hidden" name="complaint_id" value="<?= $comp['id'] ?? 0 ?>">
                      <select name="status" onchange="this.form.submit()" style="font-size:11.5px; font-weight:600; padding:5px 8px; border-radius:6px; border:1px solid var(--border); background:#fff; cursor:pointer;">
                        <option value="Open" <?= $stVal === 'Open' ? 'selected' : '' ?>>Open</option>
                        <option value="In Progress" <?= $stVal === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="Resolved" <?= $stVal === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                      </select>
                    </form>
                  <?php else: ?>
                    <span style="font-size:11.5px; color:var(--text-muted);">Committee Only</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="padding:36px 20px; text-align:center; color:var(--text-muted);">
              No complaints registered yet.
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
