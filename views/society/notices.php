<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notice Board - Meridian Heights CHS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
  <?php $activePage = 'notices'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

  <div class="main">
    <div class="content-wrap">

      <div class="topbar">
        <div class="topbar-left">
          <h1 class="page-title">Notice Board & Circulars</h1>
          <div class="subtitle">
            Society Announcements · <b><?= count($notices ?? []) ?></b> published circulars
          </div>
        </div>
        <div class="topbar-right">
          <?php 
          $roleLower = strtolower($userRole ?? ($_SESSION['user_role'] ?? 'Resident'));
          $isAuthority = !empty($isAdmin) || !empty($_SESSION['is_admin']) || (
              strpos($roleLower, 'chairman') !== false ||
              strpos($roleLower, 'secretary') !== false ||
              strpos($roleLower, 'treasurer') !== false
          );
          if ($isAuthority): ?>
            <button class="btn btn-primary" onclick="document.getElementById('postNoticeModal').classList.add('open')">＋ Post Official Notice</button>
          <?php endif; ?>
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

      <div class="controls-bar">
        <div class="chips">
          <div class="chip active">All notices</div>
          <div class="chip">General</div>
          <div class="chip">Maintenance</div>
          <div class="chip">Urgent</div>
          <div class="chip">Events</div>
        </div>
        
        <?php if (!empty($isAuthority)): ?>
          <button class="btn btn-primary" onclick="document.getElementById('postNoticeModal').classList.add('open')">＋ Post Notice / Upload PDF</button>
        <?php else: ?>
          <span style="font-size:12.5px; color:var(--text-muted); font-style:italic;">★ Official notices are published by Chairman / Secretary / Treasurer</span>
        <?php endif; ?>
      </div>

      <div class="noticegrid">
        <?php if (!empty($notices)): ?>
          <?php foreach ($notices as $n): ?>
            <div class="ncard <?= !empty($n['is_urgent']) ? 'urgent' : '' ?>">
              <div class="tag"><?= !empty($n['is_urgent']) ? '⚠️ URGENT · ' : '' ?><?= htmlspecialchars($n['category'] ?? 'General') ?></div>
              <h2><?= htmlspecialchars($n['title'] ?? 'Notice') ?></h2>
              <div class="body"><?= nl2br(htmlspecialchars($n['content'] ?? '')) ?></div>
              <?php if (!empty($n['pdf_path'])): ?>
                <div style="margin-top:10px;">
                  <a href="/notices/pdf?id=<?= intval($n['id']) ?>" target="_blank" class="rowbtn" style="text-decoration:none;">📄 View / Download Notice PDF</a>
                </div>
              <?php endif; ?>
              <div class="foot">
                <span>Posted on <?= (!empty($n['notice_date']) && strtotime($n['notice_date'])) ? date('d M Y', strtotime($n['notice_date'])) : date('d M Y') ?></span>
                <span class="status-badge" style="background:var(--primary-light); color:var(--primary-dark);">Chairman Issued</span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Demo notices if DB is fresh -->
          <div class="ncard urgent">
            <div class="tag">⚠️ URGENT · Water Supply</div>
            <h2>Water Tank Cleaning Schedule</h2>
            <div class="body">Overhead water tank cleaning is scheduled for this Sunday from 9:00 AM to 2:00 PM. Water supply will remain suspended during this window. Please store sufficient water in advance.</div>
            <div class="foot"><span>Posted on <?= date('d M Y') ?></span><span class="status-badge" style="background:var(--accent-rose-tint); color:var(--accent-rose);">Urgent</span></div>
          </div>

          <div class="ncard">
            <div class="tag">General · Annual Meeting</div>
            <h2>Annual General Body Meeting (AGM)</h2>
            <div class="body">Notice is hereby given that the 12th Annual General Body Meeting of Meridian Heights CHS will be held on 15th September 2026 at the Clubhouse. All members are requested to attend.</div>
            <div class="foot"><span>Posted on <?= date('d M Y', strtotime('-3 days')) ?></span><span class="status-badge" style="background:var(--primary-light); color:var(--primary-dark);">Chairman</span></div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
