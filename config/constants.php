<?php
// Application Constants
define('APP_NAME', 'Rental Motor');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/rental-motor/');

// Database Constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'rental_motor');
define('DB_USER', 'root');
define('DB_PASS', '');

// Path Constants
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('ASSETS_PATH', ROOT_PATH . '/assets/');

// File upload constants
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Rental constants
define('DEFAULT_DEPOSIT_PERCENTAGE', 200); // 200% of daily rate
define('LATE_FEE_PERCENTAGE', 20); // 20% per day
define('MAX_RENTAL_DAYS', 30);

// Session constants
define('SESSION_TIMEOUT', 3600); // 1 hour
?>