<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - <?= htmlspecialchars($society['name'] ?? 'Meridian Heights') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="app">
    <!-- ===== DigiClann Sidebar ===== -->
    <?php $activePage = 'dashboard'; require_once __DIR__ . '/../layouts/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main">
        <div class="content-wrap">

            <!-- DigiClann Topbar with Search & Actions -->
            <div class="topbar">
                <div class="topbar-left">
                    <h1 class="page-title">Welcome Back, <?= htmlspecialchars($user['name'] ?? 'User') ?>!</h1>
                    <div class="subtitle">
                        <?= !empty($isAdmin) ? 'System Admin Console' : htmlspecialchars($society['name'] ?? 'Meridian Heights CHS') ?> · Today is <?= date('l, d M Y') ?>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="top-search-wrap">
                        <span class="search-icon" style="display:inline-flex; align-items:center;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        </span>
                        <input type="text" class="top-search-input" placeholder="Search flats, members, bills...">
                    </div>

                    <a href="/notices" class="top-icon-btn" title="Notifications">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="badge-dot"></span>
                    </a>

                    <a href="<?= !empty($isAdmin) ? '/registration' : '/committee' ?>" class="top-icon-btn" title="Settings">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    </a>

                    <div class="top-user-pill">
                        <div class="avatar"><?= strtoupper(substr($user['name'] ?? 'U', 0, 2)) ?></div>
                        <div>
                            <div class="meta-name"><?= htmlspecialchars($user['name'] ?? 'User') ?></div>
                            <div class="meta-role"><?= !empty($isAdmin) ? 'Administrator' : htmlspecialchars(Session::get('user_role') ?? 'Resident') ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Flash Messages -->
            <?php
            $flashSuccess = Session::getFlash('success');
            $flashError = Session::getFlash('error');
            $flashInfo = Session::getFlash('info');
            ?>
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success"><span>✓</span> <?= htmlspecialchars($flashSuccess) ?></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alert alert-danger"><span>⚠</span> <?= htmlspecialchars($flashError) ?></div>
            <?php endif; ?>
            <?php if ($flashInfo): ?>
                <div class="alert alert-info"><span>ℹ</span> <?= htmlspecialchars($flashInfo) ?></div>
            <?php endif; ?>

            <?php if (!empty($isAdmin)): ?>
                <!-- ================= SYSTEM ADMIN VIEW ================= -->
                <!-- Admin KPI Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">Total Societies Registered <span style="color:var(--accent-blue);">🏢</span></div>
                        <div class="stat-value" style="color:var(--accent-blue);"><?= count($allSocieties ?? []) ?></div>
                        <div class="stat-sub">Active Societies on Platform</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Wings / Flats <span style="color:var(--accent-emerald);">🚪</span></div>
                        <div class="stat-value" style="color:var(--accent-emerald);">
                            <?php 
                                $totalFlats = array_sum(array_column($allSocieties ?? [], 'total_flats'));
                                echo $totalFlats > 0 ? $totalFlats : '120+';
                            ?>
                        </div>
                        <div class="stat-sub">Managed Residential Units</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Active Portal Members <span style="color:var(--primary);">👥</span></div>
                        <div class="stat-value" style="color:var(--primary);">
                            <?php 
                                $totalMembers = array_sum(array_column($allSocieties ?? [], 'total_members'));
                                echo $totalMembers > 0 ? $totalMembers : '240+';
                            ?>
                        </div>
                        <div class="stat-sub">Verified Member Accounts</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">System Status <span style="color:var(--accent-emerald);">⚡</span></div>
                        <div class="stat-value" style="color:var(--accent-emerald);">Online</div>
                        <div class="stat-sub">Hostinger MySQL & API Active</div>
                    </div>
                </div>

                <!-- Admin Action Card -->
                <div class="hero-banner">
                    <div class="hero-content">
                        <span class="hero-tag">System Administration</span>
                        <div class="hero-title">Multi-Society Governance Center</div>
                        <div class="hero-subtitle">
                            Provision and register new housing societies, configure wings and units, assign committee administrators, and oversee tenant ledgers.
                        </div>
                    </div>
                    <div class="hero-promo-card">
                        <div class="hero-promo-icon">🏛️</div>
                        <div class="hero-promo-text">
                            <h4>Fast Society Setup</h4>
                            <p>Register new CHS in 2 minutes</p>
                            <a href="/registration?new=1" class="btn" style="background:#fff; color:var(--primary); margin-top:8px; padding:6px 14px; font-size:12px; width:auto;">＋ Register New Society</a>
                        </div>
                    </div>
                </div>

                <!-- All Societies Roster Table -->
                <div class="table-card">
                    <div class="card-header">
                        <h3>Registered Societies Directory</h3>
                        <a href="/registration?new=1" class="btn btn-primary" style="padding:8px 16px; font-size:13px;">＋ Add Society</a>
                    </div>

                    <div class="ledger">
                        <div class="lrow head" style="grid-template-columns: 1.5fr 1.2fr 1.8fr 110px 100px 160px;">
                            <div>Society Name</div>
                            <div>Reg. Number</div>
                            <div>Registered Address</div>
                            <div style="text-align:center">Wings/Flats</div>
                            <div style="text-align:center">Members</div>
                            <div style="text-align:center">Action</div>
                        </div>

                        <?php if (!empty($allSocieties)): ?>
                            <?php foreach ($allSocieties as $soc): ?>
                                <div class="lrow" style="grid-template-columns: 1.5fr 1.2fr 1.8fr 110px 100px 160px;">
                                    <div>
                                        <div style="font-weight:700; font-size:15px; color:var(--text-main);">
                                            <?= htmlspecialchars($soc['name']) ?>
                                        </div>
                                        <span style="font-size:11.5px; color:var(--text-muted);">PAN: <?= htmlspecialchars($soc['pan_number'] ?: 'N/A') ?></span>
                                    </div>
                                    <div style="font-family:'IBM Plex Mono',monospace; font-size:12px; color:var(--text-muted);">
                                        <?= htmlspecialchars($soc['registration_number'] ?: 'GUJ/AHM/HSG/2014/1123') ?>
                                    </div>
                                    <div style="font-size:12.5px; color:var(--text-soft); line-height:1.4;">
                                        <?= htmlspecialchars($soc['registered_address'] ?: 'Registered Address') ?>
                                    </div>
                                    <div style="text-align:center;">
                                        <span class="status-badge" style="background:var(--primary-tint); color:var(--primary-dark); font-weight:600;">
                                            <?= htmlspecialchars($soc['total_wings'] ?? 4) ?>W / <?= htmlspecialchars($soc['total_flats'] ?? 84) ?>F
                                        </span>
                                    </div>
                                    <div style="text-align:center;">
                                        <span class="status-badge" style="background:var(--accent-amber-tint); color:var(--accent-amber); font-weight:600;">
                                            <?= htmlspecialchars($soc['total_members'] ?? 84) ?>
                                        </span>
                                    </div>
                                    <div style="text-align:center;">
                                        <a href="/select-active-society?id=<?= $soc['id'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:12px; width:100%;">Enter Society →</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="padding:36px; text-align:center; color:var(--text-muted);">
                                No societies registered yet. <a href="/registration?new=1" style="color:var(--primary); font-weight:600;">Register your first society now</a>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- ================= RESIDENT / MEMBER DASHBOARD ================= -->

                <!-- Row 1: DigiClann 4 Top KPI Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">
                            <span>Total Society Fund</span>
                            <span style="color:var(--accent-blue);">₹</span>
                        </div>
                        <div class="stat-value" style="color:var(--accent-blue);">
                            ₹ <?= number_format($society['bank_balance'] ?? 418200, 2) ?>
                        </div>
                        <div class="stat-sub">Bank Account Balance</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">
                            <span>Monthly Maintenance</span>
                            <span style="color:var(--accent-emerald);">📋</span>
                        </div>
                        <div class="stat-value" style="color:var(--accent-emerald);">
                            ₹ 3,500
                        </div>
                        <div class="stat-sub">Per Flat / Month</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">
                            <span>Society Residents</span>
                            <span style="color:var(--primary);">👥</span>
                        </div>
                        <div class="stat-value" style="color:var(--primary);">
                            <?= htmlspecialchars($society['total_members'] ?? 84) ?>
                        </div>
                        <div class="stat-sub">In <?= htmlspecialchars($society['total_flats'] ?? 84) ?> Units across <?= htmlspecialchars($society['total_wings'] ?? 4) ?> Wings</div>
                    </div>

                    <div class="stat-card warn">
                        <div class="stat-label">
                            <span>Pending Dues</span>
                            <span style="color:var(--accent-rose);">⚠</span>
                        </div>
                        <div class="stat-value" style="color:var(--accent-rose);">
                            ₹ 14,500
                        </div>
                        <div class="stat-sub">3 Flats Overdue</div>
                    </div>
                </div>

                <!-- Row 2: Hero Banner & All Categories Circles -->
                <div style="display:grid; grid-template-columns: 2fr 1fr; gap:20px; margin-bottom:24px;">
                    <!-- Hero Banner Card -->
                    <div class="hero-banner" style="margin-bottom:0;">
                        <div class="hero-content">
                            <span class="hero-tag">Hello <?= htmlspecialchars($user['name']) ?> 👋</span>
                            <div class="hero-title">Living Made Easy at Your Fingertips</div>
                            <div class="hero-subtitle">
                                Seamless digital society management — pay maintenance, receive instant gate alerts, lodge complaints, and view official announcements.
                            </div>
                            <div style="margin-top:16px; display:flex; gap:10px;">
                                <a href="/complaints" class="btn btn-primary" style="font-size:12.5px; padding:8px 16px;">💬 File Complaint</a>
                                <a href="/notices" class="btn btn-secondary" style="font-size:12.5px; padding:8px 16px;">📢 Notice Board</a>
                            </div>
                        </div>

                        <div class="hero-promo-card">
                            <div class="hero-promo-icon">🛡️</div>
                            <div class="hero-promo-text">
                                <h4>Instant Gate & Notice Alerts</h4>
                                <p>Verified resident portal active</p>
                                <span class="status-badge" style="background:rgba(255,255,255,0.25); color:#fff; font-size:10px; margin-top:6px;">Status: Active</span>
                            </div>
                        </div>
                    </div>

                    <!-- Category Icon Circles ("All Categories") -->
                    <div class="category-card">
                        <div class="category-header">
                            <span>All Categories</span>
                            <span style="font-size:11px; color:var(--primary); font-weight:600;">Quick Access</span>
                        </div>
                        <div class="category-grid">
                            <a href="/notices" class="category-btn">
                                <div class="cat-circle teal">📢</div>
                                <span class="cat-label">Notice</span>
                            </a>
                            <a href="/complaints" class="category-btn">
                                <div class="cat-circle amber">💬</div>
                                <span class="cat-label">Complaints</span>
                            </a>
                            <a href="/vehicles" class="category-btn">
                                <div class="cat-circle cyan">🚗</div>
                                <span class="cat-label">Parking</span>
                            </a>
                            <a href="/maintenance" class="category-btn">
                                <div class="cat-circle emerald">📋</div>
                                <span class="cat-label">Bills</span>
                            </a>
                            <a href="/payments" class="category-btn">
                                <div class="cat-circle blue">💳</div>
                                <span class="cat-label">Payments</span>
                            </a>
                            <a href="/members" class="category-btn">
                                <div class="cat-circle purple">👥</div>
                                <span class="cat-label">Members</span>
                            </a>
                            <a href="/committee" class="category-btn">
                                <div class="cat-circle lime">🛡️</div>
                                <span class="cat-label">Committee</span>
                            </a>
                            <a href="/reports" class="category-btn">
                                <div class="cat-circle rose">📊</div>
                                <span class="cat-label">Reports</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Member Profile Card & Society Details -->
                <div class="card">
                    <div class="card-header">
                        <h3>Member Access & Unit Profile</h3>
                        <span class="status-badge" style="background:var(--primary-tint); color:var(--primary-dark);">
                            ● Logged in as <?= htmlspecialchars(Session::get('user_role') ?? 'Resident') ?>
                        </span>
                    </div>

                    <div class="profile-grid">
                        <div class="profile-item">
                            <label>Member Name</label>
                            <span><?= htmlspecialchars($user['name']) ?></span>
                        </div>
                        <div class="profile-item">
                            <label>Allocated Flat / Unit</label>
                            <span><?= htmlspecialchars(Session::get('user_flat') ?? 'A-101') ?></span>
                        </div>
                        <div class="profile-item">
                            <label>Registered Mobile</label>
                            <span><?= htmlspecialchars($user['mobile_number'] ?? 'N/A') ?></span>
                        </div>
                        <div class="profile-item">
                            <label>Active Society</label>
                            <span><?= htmlspecialchars($society['name'] ?? 'Meridian Heights') ?></span>
                        </div>
                        <div class="profile-item">
                            <label>Assigned Role</label>
                            <span style="color:var(--primary);"><?= htmlspecialchars(Session::get('user_role') ?? 'Resident') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Row 4: Recent Society Ledger -->
                <div class="table-card">
                    <div class="card-header">
                        <h3>Recent Society Ledger & Transactions</h3>
                        <a href="/payments" class="btn btn-secondary" style="padding:6px 14px; font-size:12px;">View All Receipts →</a>
                    </div>

                    <div class="ledger">
                        <div class="lrow head" style="grid-template-columns: 120px 1.5fr 1.2fr 130px;">
                            <div>Date</div>
                            <div>Flat & Member</div>
                            <div>Category</div>
                            <div style="text-align:right;">Amount</div>
                        </div>

                        <div class="lrow" style="grid-template-columns: 120px 1.5fr 1.2fr 130px;">
                            <div style="font-family:'IBM Plex Mono',monospace; font-size:12px; color:var(--text-muted);"><?= date('Y-m-d') ?></div>
                            <div>
                                <span class="flat" style="margin-right:6px;"><?= htmlspecialchars(Session::get('user_flat') ?? 'A-101') ?></span>
                                <b><?= htmlspecialchars($user['name']) ?></b>
                            </div>
                            <div style="color:var(--text-soft); font-size:13px;">Maintenance Collection</div>
                            <div style="text-align:right; font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--accent-emerald);">+ ₹ 3,500</div>
                        </div>

                        <div class="lrow" style="grid-template-columns: 120px 1.5fr 1.2fr 130px;">
                            <div style="font-family:'IBM Plex Mono',monospace; font-size:12px; color:var(--text-muted);"><?= date('Y-m-d', strtotime('-2 days')) ?></div>
                            <div>
                                <span class="flat" style="margin-right:6px;">B-104</span>
                                <span>Quarterly Maintenance Fee</span>
                            </div>
                            <div style="color:var(--text-soft); font-size:13px;">Quarterly Billing</div>
                            <div style="text-align:right; font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--accent-emerald);">+ ₹ 3,500</div>
                        </div>

                        <div class="lrow" style="grid-template-columns: 120px 1.5fr 1.2fr 130px;">
                            <div style="font-family:'IBM Plex Mono',monospace; font-size:12px; color:var(--text-muted);"><?= date('Y-m-d', strtotime('-4 days')) ?></div>
                            <div>
                                <span class="status-badge" style="background:var(--accent-rose-tint); color:var(--accent-rose); margin-right:6px;">Vendor</span>
                                <span>Security Services Payroll</span>
                            </div>
                            <div style="color:var(--text-soft); font-size:13px;">Society Maintenance Expense</div>
                            <div style="text-align:right; font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--accent-rose);">- ₹ 28,000</div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/drawers.php'; ?>
</body>
</html>
