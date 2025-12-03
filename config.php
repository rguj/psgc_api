<?php
// config.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'psgc');
define('DB_USER', 'root');
define('DB_PASS', '');

// Rate limiting config
define('RATE_LIMIT_REQUESTS', 60);       // max requests
define('RATE_LIMIT_WINDOW_SEC', 60);     // per N seconds
