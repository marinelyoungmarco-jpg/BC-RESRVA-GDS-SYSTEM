<?php
/**
 * Copy this file to database.local.php on the server (same folder as database.php).
 * Hostinger never uses MySQL user "root" — use the user shown in hPanel → Databases (e.g. u123456789_bcuser).
 *
 * If you see: Access denied for user 'root'@'localhost' (using password: NO)
 * then database.local.php is missing, unreadable, or not uploaded under public_html/.../config/
 *
 * do not commit database.local.php if it contains secrets
 *
 * hPanel → Databases → MySQL: copy Host, Database name, Username, Password.
 * Host for PHP on the same account is usually localhost.
 * dbname must match phpMyAdmin (often u123456789_projectname).
 */

return [
    'host' => 'localhost',
    'dbname' => 'u123456789_your_database_name',
    'username' => 'u123456789_your_mysql_user',
    'password' => 'your_mysql_password_here',
];
