<?php
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$baseUrl = ($scriptName === '/' || $scriptName === '\\') ? '' : rtrim(str_replace('\\', '/', $scriptName), '/');
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$activeSocietyName = Session::get('active_society_name') ?? 'Meridian Heights';
$activeUserRole = Session::get('user_role') ?? 'Resident';
$isAdmin = !empty(Session::get('is_admin'));
$userName = Session::get('user_name') ?? 'User';
$userInitials = strtoupper(substr($userName, 0, 2));
?>
<!-- Mobile / Tablet Sticky Header Bar -->
<div class="mobile-header">
  <button type="button" class="mobile-menu-btn" onclick="toggleMobileSidebar()" aria-label="Open menu">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="mobile-brand-title"><?= htmlspecialchars($isAdmin ? 'Admin Portal' : $activeSocietyName) ?></div>
  <div class="avatar" style="width:32px; height:32px; font-size:12px; background:var(--primary); color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700;">
    <?= htmlspecialchars($userInitials) ?>
  </div>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleMobileSidebar(false)"></div>

<!-- ===== Clean White & Purple SaaS Sidebar ===== -->
<aside class="sidebar" id="appSidebar">
  <button type="button" class="sidebar-close-btn" onclick="toggleMobileSidebar(false)" aria-label="Close menu">✕</button>
  <div class="brand-wrap">
    <div class="brand-logo">
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M4 6.5C4 5.11929 5.11929 4 6.5 4H10.5C11.8807 4 13 5.11929 13 6.5V17.5C13 18.8807 11.8807 20 10.5 20H6.5C5.11929 20 4 18.8807 4 17.5V6.5Z" fill="#7C3AED"/>
        <path d="M13.5 10.5C13.5 9.11929 14.6193 8 16 8H17.5C18.8807 8 20 9.11929 20 10.5V17.5C20 18.8807 18.8807 20 17.5 20H16C14.6193 20 13.5 18.8807 13.5 17.5V10.5Z" fill="#A78BFA"/>
        <circle cx="16.5" cy="5" r="1.5" fill="#6D28D9"/>
      </svg>
    </div>
    <div style="overflow:hidden; flex:1;">
      <div class="brand" title="<?= htmlspecialchars($isAdmin ? 'System Admin Portal' : $activeSocietyName) ?>">
        <?= htmlspecialchars($isAdmin ? 'Admin Portal' : $activeSocietyName) ?>
      </div>
      <div class="subbrand">
        <span><?= $isAdmin ? 'Management' : 'Society Portal' ?></span>
        <?php if (Session::has('user_societies') && count(Session::get('user_societies')) > 1): ?>
          <a href="/select-society" title="Switch Society">Switch</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="langswitch">
    <div class="active">English</div>
    <div>ગુજરાતી</div>
  </div>

  <div class="navgroup">
    <div class="navlabel">Main</div>
    <a href="/dashboard" data-page="dashboard" class="navitem <?= (isset($activePage) && $activePage === 'dashboard') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
      </span>
      <span>Dashboard</span>
    </a>
  </div>

  <?php if ($isAdmin): ?>
  <div class="navgroup">
    <div class="navlabel">Admin Console</div>
    <a href="/registration?new=1" data-page="registration" class="navitem <?= (isset($activePage) && $activePage === 'registration') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
      </span>
      <span>Register Society</span>
    </a>
    <a href="/members" data-page="members" class="navitem <?= (isset($activePage) && $activePage === 'members') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </span>
      <span>All Members</span>
    </a>
    <a href="/committee" data-page="committee" class="navitem <?= (isset($activePage) && $activePage === 'committee') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      </span>
      <span>Committee Roles</span>
    </a>
    <a href="/vehicles" data-page="vehicles" class="navitem <?= (isset($activePage) && $activePage === 'vehicles') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/></svg>
      </span>
      <span>Parking & Vehicles</span>
    </a>
    <a href="/vouchers" data-page="vouchers" class="navitem <?= (isset($activePage) && $activePage === 'vouchers') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      </span>
      <span>Voucher Generation</span>
    </a>
  </div>
  <?php else: ?>
  <div class="navgroup">
    <div class="navlabel">Society Management</div>
    <a href="/members" data-page="members" class="navitem <?= (isset($activePage) && $activePage === 'members') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </span>
      <span>Members</span>
    </a>
    <a href="/committee" data-page="committee" class="navitem <?= (isset($activePage) && $activePage === 'committee') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      </span>
      <span>Committee</span>
    </a>
    <a href="/complaints" data-page="complaints" class="navitem <?= (isset($activePage) && $activePage === 'complaints') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      </span>
      <span>Complaints</span>
    </a>
    <a href="/notices" data-page="notices" class="navitem <?= (isset($activePage) && $activePage === 'notices') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      </span>
      <span>Notice Board</span>
    </a>
    <a href="/vehicles" data-page="vehicles" class="navitem <?= (isset($activePage) && $activePage === 'vehicles') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/></svg>
      </span>
      <span>Parking & Vehicles</span>
    </a>
  </div>

  <div class="navgroup">
    <div class="navlabel">Finances & Bills</div>
    <a href="/maintenance" data-page="maintenance" class="navitem <?= (isset($activePage) && $activePage === 'maintenance') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      </span>
      <span>Maintenance Bills</span>
    </a>
    <a href="/payments" data-page="payments" class="navitem <?= (isset($activePage) && $activePage === 'payments') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
      </span>
      <span>Payments</span>
    </a>
    <a href="/expenses" data-page="expenses" class="navitem <?= (isset($activePage) && $activePage === 'expenses') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
      </span>
      <span>Society Expenses</span>
    </a>
    <a href="/vouchers" data-page="vouchers" class="navitem <?= (isset($activePage) && $activePage === 'vouchers') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      </span>
      <span>Vouchers</span>
    </a>
    <a href="/reports" data-page="reports" class="navitem <?= (isset($activePage) && $activePage === 'reports') ? 'active' : '' ?>">
      <span class="ic">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      </span>
      <span>Reports & Tally</span>
    </a>
  </div>
  <?php endif; ?>

  <div class="sidebar-foot">
    <div class="user-badge" style="justify-content:space-between;">
      <div style="display:flex; align-items:center; gap:10px; overflow:hidden;">
        <div class="avatar"><?= htmlspecialchars($userInitials) ?></div>
        <div class="user-info">
          <div class="user-name" title="<?= htmlspecialchars($userName) ?>">
            <?= htmlspecialchars($userName) ?>
          </div>
          <div class="user-role"><?= htmlspecialchars($isAdmin ? 'Administrator' : $activeUserRole) ?></div>
        </div>
      </div>
      <a href="/logout" title="Logout" style="width:32px; height:32px; border-radius:8px; border:1px solid var(--border); background:#fff; color:var(--primary); display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      </a>
    </div>
    <?php if (Session::has('user_societies') && count(Session::get('user_societies')) > 1): ?>
      <div class="sidebar-actions">
        <a href="/select-society" class="sidebar-btn" title="Switch Society">Switch Society</a>
      </div>
    <?php endif; ?>
  </div>
</aside>
<script data-global-script="1">
function toggleMobileSidebar(forceState) {
  const sb = document.getElementById('appSidebar');
  const bd = document.getElementById('sidebarBackdrop');
  if (!sb || !bd) return;
  const shouldOpen = (typeof forceState === 'boolean') ? forceState : !sb.classList.contains('open');
  sb.classList.toggle('open', shouldOpen);
  bd.classList.toggle('open', shouldOpen);
}
</script>
