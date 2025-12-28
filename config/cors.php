<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', '*'], // Thêm dấu *
    'allowed_methods' => ['*'], // Cho phép GET, POST, PUT, DELETE...
    'allowed_origins' => ['*'], // Cho phép mọi nguồn (localhost:3000...)
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'], // Cho phép mọi header
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false, // Để false nếu dùng * ở allowed_origins
];