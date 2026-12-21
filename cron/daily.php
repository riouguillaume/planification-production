<?php

/*
|--------------------------------------------------------------------------
| Tâche planifiée quotidienne (ADR 0006)
|--------------------------------------------------------------------------
|
| Point d'entrée de la tâche planifiée OVH, qui exécute un fichier PHP sans
| argument. Ce fichier est hors de public/ : il n'est pas accessible par le
| web. Il démarre le noyau console de Laravel, lance la commande
| app:daily-maintenance et se termine avec son code retour (0 = succès).
|
| En local : php cron/daily.php
|
*/

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$status = $app->handleCommand(new ArgvInput(['cron/daily.php', 'app:daily-maintenance']));

exit($status);
