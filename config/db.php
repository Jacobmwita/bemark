<?php
// ============================================================
//  BEMAK Real Estate - Database Configuration
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'bemak_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'Bemak Real Estate Agency');
define('SITE_TAGLINE', 'Property Management System');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;background:#1a0a0a;color:#ff6b6b;border-radius:10px;max-width:600px;margin:60px auto">
        <h2>Database Connection Failed</h2>
        <p>Could not connect to the database. Please check your settings in <code>config/db.php</code>.</p>
        <p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>
        <p>Make sure MySQL is running and the database <strong>bemak_db</strong> exists.</p>
    </div>');
}
