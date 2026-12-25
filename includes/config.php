<?php
// includes/config.php
// All the settings of the project in one place.
// Change these values when you move the project to another computer or a real server.

define('APP_NAME', 'DaryeelCare');
define('BASE_URL', '/daryeelcare');      // the folder name inside htdocs

// Database settings (XAMPP default: user root, no password)
define('DB_HOST', 'localhost');
define('DB_NAME', 'daryeelcare_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// true while we develop on our own computer, false on a real server
define('DEV_MODE', true);

if (DEV_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');      // never show errors to visitors (Chapter 7)
}
