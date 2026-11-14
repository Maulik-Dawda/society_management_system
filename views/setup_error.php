<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database Setup Required - Meridian Heights CHS</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
</head>
<body style="background:var(--bg-main); padding: 40px 20px;">
<div class="setup-error-card">
    <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
      <span style="font-size:28px;">⚠️</span>
      <h1 style="margin:0;">Database Setup Required</h1>
    </div>
    <p>The application could not connect to your MySQL Database on your hosting server.</p>
    
    <div class="setup-error-box">
        <strong>Error details:</strong><br>
        <?= htmlspecialchars($errorMessage) ?>
    </div>

    <div class="setup-steps">
        <h3>🛠️ How to configure Database Credentials on Hostinger / Web Host:</h3>
        <ol>
            <li>Log into your <b>Hostinger Control Panel (hPanel)</b> and navigate to <b>Databases &gt; MySQL Databases</b>.</li>
            <li>Create a new MySQL Database, Database User, and Password.</li>
            <li>Create a file named <code>.env</code> in your root directory (same folder as <code>index.php</code>) with the following contents:
                <div class="setup-code-block">
DB_HOST=localhost
DB_NAME=your_hostinger_db_name
DB_USER=your_hostinger_db_user
DB_PASS=your_hostinger_db_password
                </div>
            </li>
            <li>Import <code>database/schema.sql</code> into your database using <b>phpMyAdmin</b> if tables are not created automatically.</li>
            <li>Refresh this page!</li>
        </ol>
    </div>
</div>
</body>
</html>
