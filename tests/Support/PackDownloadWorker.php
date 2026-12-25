<?php

use App\Models\AuditPackShare;
use App\Models\ClientUser;
use App\Services\Compliance\Packs\PackAccess;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
if (! $app->environment('testing') || ($input['connection']['database'] ?? '') !== 'archive_laravel_testing') {
    throw new RuntimeException('Pack worker requires the isolated integration database.');
}
config(['database.default' => 'mysql', 'database.connections.mysql' => $input['connection'], 'filesystems.disks.local.root' => $input['storage_root']]);
DB::purge('mysql');
$actor = ClientUser::findOrFail($input['actor_id']);
$share = AuditPackShare::findOrFail($input['share_id']);
file_put_contents($input['ready'], (string) DB::selectOne('select connection_id() as id')->id);
try {
    $response = app(PackAccess::class)->attachment($actor, $share, $input['evidence_id']);
    echo $response->getStatusCode();
} catch (HttpExceptionInterface $e) {
    echo $e->getStatusCode();
}
