<?php

// Creates only this application's development/test databases and scoped account.
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('local')) {
    throw new RuntimeException('Local provisioning requires APP_ENV=local.');
}

$connection = config('database.connections.mysql');
$database = $connection['database'];
$username = $connection['username'];
if (blank($connection['password'])) {
    throw new RuntimeException('Set a local DB_PASSWORD in .env before provisioning the application account.');
}
if ($database !== 'archive_laravel' || $username !== 'archive_laravel' || ! in_array($connection['host'], ['localhost', '127.0.0.1'], true)) {
    throw new RuntimeException('Provisioning is restricted to the local archive_laravel database and account.');
}

$root = new PDO('mysql:host=127.0.0.1;port='.$connection['port'], 'root', getenv('LOCAL_MYSQL_ROOT_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach (['archive_laravel', 'archive_laravel_testing'] as $name) {
    $root->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}
foreach (['localhost', '127.0.0.1'] as $host) {
    $account = $root->quote($username).'@'.$root->quote($host);
    $root->exec('CREATE USER IF NOT EXISTS '.$account.' IDENTIFIED BY '.$root->quote($connection['password']));
    foreach (['archive_laravel', 'archive_laravel_testing'] as $name) {
        $root->exec("GRANT ALL PRIVILEGES ON `{$name}`.* TO ".$account);
    }
}
echo "Local application and isolated integration databases are available.\n";
