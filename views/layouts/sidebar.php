<?php
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$baseUrl = ($scriptName === '/' || $scriptName === '\\') ? '' : rtrim(str_replace('\\', '/', $scriptName), '/');
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$activeSocietyName = Session::get('active_society_name') ?? 'Meridian Heights';
$activeUserRole = Session::get('user_role') ?? 'Resident';
$isAdmin = !empty(Session::get('is_admin'));
?>
<!-- ===== DigiClann Modern Sidebar ===== -->
<aside class="sidebar">
  <div class="brand-wrap">
    <div class="brand-logo">
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M4 6.5C4 5.11929 5.11929 4 6.5 4H10.5C11.8807 4 13 5.11929 13 6.5V17.5C13 18.8807 11.8807 20 10.5 20H6.5C5.11929 20 4 18.8807 4 17.5V6.5Z" fill="#0D9488"/>
        <path d="M13.5 10.5C13.5 9.11929 14.6193 8 16 8H17.5C18.8807 8 20 9.11929 20 10.5V17.5C20 18.8807 18.8807 20 17.5 20H16C14.6193 20 13.5 18.8807 13.5 17.5V10.5Z" fill="#F59E0B"/>
        <circle cx="16.5" cy="5" r="1.5" fill="#0284C7"/>
      </svg>
    </div>
    <div style="overflow:hidden;">
      <div class="brand" title="<?= htmlspecialchars($isAdmin ? 'System Admin Portal' : $activeSocietyName) ?>">
        <?= htmlspecialchars($isAdmin ? 'Admin Portal' : $activeSocietyName) ?>
      </div>
      <div class="subbrand">
        <span><?= $isAdmin ? 'Management' : 'DigiClann System' ?></span>
        <?php if (Session::has('user_societies') && count(Session::get('user_societies')) > 1): ?>
          <a href="/select-society" title="Switch Society">🔁 Switch</a>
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
      <span class="ic">⊞</span>
      <span>Overview</span>
    </a>
  </div>

  <?php if ($isAdmin): ?>
  <div class="navgroup">
    <div class="navlabel">Admin Console</div>
    <a href="/registration?new=1" data-page="registration" class="navitem <?= (isset($activePage) && $activePage === 'registration') ? 'active' : '' ?>">
      <span class="ic">⚙</span>
      <span>Register Society</span>
    </a>
    <a href="/members" data-page="members" class="navitem <?= (isset($activePage) && $activePage === 'members') ? 'active' : '' ?>">
      <span class="ic">👥</span>
      <span>All Members</span>
    </a>
    <a href="/committee" data-page="committee" class="navitem <?= (isset($activePage) && $activePage === 'committee') ? 'active' : '' ?>">
      <span class="ic">★</span>
      <span>Committee Roles</span>
    </a>
    <a href="/vehicles" data-page="vehicles" class="navitem <?= (isset($activePage) && $activePage === 'vehicles') ? 'active' : '' ?>">
      <span class="ic">🚗</span>
      <span>Parking & Vehicles</span>
    </a>
    <a href="/vouchers" data-page="vouchers" class="navitem <?= (isset($activePage) && $activePage === 'vouchers') ? 'active' : '' ?>">
      <span class="ic">🧾</span>
      <span>Voucher Generation</span>
    </a>
  </div>
  <?php else: ?>
  <div class="navgroup">
    <div class="navlabel">Society Management</div>
    <a href="/members" data-page="members" class="navitem <?= (isset($activePage) && $activePage === 'members') ? 'active' : '' ?>">
      <span class="ic">👥</span>
      <span>Members</span>
    </a>
    <a href="/committee" data-page="committee" class="navitem <?= (isset($activePage) && $activePage === 'committee') ? 'active' : '' ?>">
      <span class="ic">🛡️</span>
      <span>Committee</span>
    </a>
    <a href="/complaints" data-page="complaints" class="navitem <?= (isset($activePage) && $activePage === 'complaints') ? 'active' : '' ?>">
      <span class="ic">💬</span>
      <span>Complaints</span>
    </a>
    <a href="/notices" data-page="notices" class="navitem <?= (isset($activePage) && $activePage === 'notices') ? 'active' : '' ?>">
      <span class="ic">📢</span>
      <span>Notice Board</span>
    </a>
    <a href="/vehicles" data-page="vehicles" class="navitem <?= (isset($activePage) && $activePage === 'vehicles') ? 'active' : '' ?>">
      <span class="ic">🚗</span>
      <span>Parking & Vehicles</span>
    </a>
  </div>

  <div class="navgroup">
    <div class="navlabel">Finances & Bills</div>
    <a href="/maintenance" data-page="maintenance" class="navitem <?= (isset($activePage) && $activePage === 'maintenance') ? 'active' : '' ?>">
      <span class="ic">📋</span>
      <span>Maintenance Bills</span>
    </a>
    <a href="/payments" data-page="payments" class="navitem <?= (isset($activePage) && $activePage === 'payments') ? 'active' : '' ?>">
      <span class="ic">💳</span>
      <span>Payments</span>
    </a>
    <a href="/expenses" data-page="expenses" class="navitem <?= (isset($activePage) && $activePage === 'expenses') ? 'active' : '' ?>">
      <span class="ic">📉</span>
      <span>Society Expenses</span>
    </a>
    <a href="/vouchers" data-page="vouchers" class="navitem <?= (isset($activePage) && $activePage === 'vouchers') ? 'active' : '' ?>">
      <span class="ic">🧾</span>
      <span>Vouchers</span>
    </a>
    <a href="/reports" data-page="reports" class="navitem <?= (isset($activePage) && $activePage === 'reports') ? 'active' : '' ?>">
      <span class="ic">📊</span>
      <span>Reports & Tally</span>
    </a>
  </div>
  <?php endif; ?>

  <div class="sidebar-foot">
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr(Session::get('user_name') ?? 'MH', 0, 2)) ?></div>
      <div class="user-info">
        <div class="user-name" title="<?= htmlspecialchars(Session::get('user_name') ?? 'User') ?>">
          <?= htmlspecialchars(Session::get('user_name') ?? 'User') ?>
        </div>
        <div class="user-role"><?= htmlspecialchars($activeUserRole) ?></div>
      </div>
    </div>
    
    <div class="sidebar-actions">
      <?php if (Session::has('user_societies') && count(Session::get('user_societies')) > 1): ?>
        <a href="/select-society" class="sidebar-btn" title="Switch Society">🔁 Switch</a>
      <?php endif; ?>
      <a href="/logout" onclick="localStorage.clear();" class="sidebar-btn" style="background: rgba(239, 68, 68, 0.25); border-color: rgba(239, 68, 68, 0.4);" title="Sign out">Logout</a>
    </div>
  </div>
</aside>

<script>
// Sync session values to localStorage on page render
(function syncLocalStorage() {
    <?php if (Session::has('user_id')): ?>
        localStorage.setItem('user_id', <?= json_encode(Session::get('user_id')) ?>);
        localStorage.setItem('user_name', <?= json_encode(Session::get('user_name')) ?>);
        localStorage.setItem('user_mobile', <?= json_encode(Session::get('user_mobile')) ?>);
        localStorage.setItem('active_society_id', <?= json_encode(Session::get('active_society_id') ?? 1) ?>);
        localStorage.setItem('active_society_name', <?= json_encode(Session::get('active_society_name') ?? 'Meridian Heights') ?>);
        localStorage.setItem('user_role', <?= json_encode(Session::get('user_role') ?? 'Resident') ?>);
        localStorage.setItem('is_admin', <?= json_encode(Session::get('is_admin') ?? 0) ?>);
    <?php endif; ?>
})();

document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) return;

    sidebar.addEventListener('click', function(e) {
        const item = e.target.closest('.navitem');
        if (!item) return;

        const page = item.getAttribute('data-page') || item.getAttribute('href');
        if (page && page !== '#') {
            e.preventDefault();
            let target = page.replace(/^#/, '');
            if (!target.startsWith('/') && !target.startsWith('http')) {
                target = '/' + target;
            }
            window.location.href = target;
        }
    });
});
</script>
