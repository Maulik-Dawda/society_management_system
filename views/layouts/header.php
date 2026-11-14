<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?>Meridian Heights CHS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
    <script>
    // Automatic Synchronization of User Session State to Browser LocalStorage
    <?php if (Session::has('user_id')): ?>
        localStorage.setItem('user_id', <?= json_encode(Session::get('user_id')) ?>);
        localStorage.setItem('user_name', <?= json_encode(Session::get('user_name')) ?>);
        localStorage.setItem('user_mobile', <?= json_encode(Session::get('user_mobile')) ?>);
        localStorage.setItem('active_society_id', <?= json_encode(Session::get('active_society_id') ?? 1) ?>);
        localStorage.setItem('active_society_name', <?= json_encode(Session::get('active_society_name') ?? 'Meridian Heights') ?>);
        localStorage.setItem('user_role', <?= json_encode(Session::get('user_role') ?? 'Resident') ?>);
        localStorage.setItem('is_admin', <?= json_encode(Session::get('is_admin') ?? 0) ?>);
    <?php endif; ?>
    </script>
</head>
<body>
<?php
$flashError = Session::getFlash('error');
$flashSuccess = Session::getFlash('success');
$flashErrors = Session::getFlash('errors');
?>
<?php if ($flashError): ?>
    <div style="max-width: 600px; margin: 20px auto -10px; padding: 0 16px;">
        <div class="alert alert-danger"><?= htmlspecialchars($flashError) ?></div>
    </div>
<?php endif; ?>
<?php if ($flashSuccess): ?>
    <div style="max-width: 600px; margin: 20px auto -10px; padding: 0 16px;">
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
    </div>
<?php endif; ?>
<?php if (!empty($flashErrors)): ?>
    <div style="max-width: 600px; margin: 20px auto -10px; padding: 0 16px;">
        <div class="alert alert-danger">
            <ul style="padding-left: 20px;">
                <?php foreach ($flashErrors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>
