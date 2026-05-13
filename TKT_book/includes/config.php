<?php
// ============================================================
//  TKT_book — DB Config
//  Adjust host/port/user/pass to match your XAMPP setup
// ============================================================
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');        // XAMPP custom port
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tkt_book');
define('SITE_NAME', 'CineMaster Pro');
define('CONVENIENCE_FEE_PCT', 2.0); // 2% convenience fee

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,3007
        ]);
    }
    return $pdo;
}

function audit(string $action, string $table, int $record_id, string $details = ''): void {
    try {
        $uid = $_SESSION['user_id'] ?? null;
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $st  = db()->prepare("INSERT INTO audit_log (user_id,action,table_name,record_id,details,ip_address) VALUES(?,?,?,?,?,?)");
        $st->execute([$uid, $action, $table, $record_id, $details, $ip]);
    } catch (Exception $e) { /* non-fatal */ }
}

function gen_ref(): string {
    return 'TKT' . strtoupper(substr(md5(uniqid('', true)), 0, 10));
}
?>
