<?php
/**
 * config.php
 * Database Configuration & Connection setup
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'learning_bi_dashboard');

/**
 * Get Database Connection
 * Connects to the server, and returns PDO instance.
 * If the database doesn't exist, connects without dbname so installation scripts can run.
 */
function getDBConnection($selectDB = true) {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
    if ($selectDB) {
        $dsn .= ";dbname=" . DB_NAME;
    }
    
    try {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // If database does not exist (1049), and we wanted to select it, fall back to connecting without it
        if ($selectDB && $e->getCode() == 1049) {
            return getDBConnection(false);
        }
        throw new PDOException($e->getMessage(), (int)$e->getCode());
    }
}
?>
