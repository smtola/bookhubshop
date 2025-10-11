<?php
echo "<pre>";
echo "Running Composer install...\n";

$phpPath = '/opt/alt/php82/usr/bin/php'; // PHP 8.2 path on cPanel
$composerPath = '/opt/cpanel/composer/bin/composer'; // global composer path on cPanel

$command = "cd /home/somtolas/public_html && $phpPath $composerPath install --no-dev --optimize-autoloader 2>&1";
echo shell_exec($command);

echo "\nDone!";
