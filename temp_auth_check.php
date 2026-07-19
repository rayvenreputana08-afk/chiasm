<?php
$files = ['login.php','signup.php','forgot_password.php','config/auth_store.php'];
foreach ($files as $file) {
    $output = [];
    exec('C:\\xampp\\php\\php.exe -l "' . str_replace('\\', '/', $file) . '" 2>&1', $output, $code);
    file_put_contents('auth_check.log', implode(PHP_EOL, $output) . PHP_EOL, FILE_APPEND);
}
