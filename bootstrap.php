<?php
/* =============================================================
   ATTENDIFY BOOTSTRAP
   ============================================================= */
$root = __DIR__;
while (!file_exists($root . '/config/db.php') && dirname($root) !== $root) {
    $root = dirname($root);
}
define('ROOT_PATH', $root);
define('BASE_URL', '/Attendify/public/');  // Change if your folder name differs

require_once ROOT_PATH . '/config/db.php';
require_once ROOT_PATH . '/includes/security.php';
