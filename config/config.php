<?php
/**
 * Configurazione base — Il Quercetino di Momo.
 * Le credenziali vere stanno in config/config.local.php (NON va su GitHub).
 * Copia config.local.php.example in config.local.php e compila.
 */
$cfg = [
    'db_host'  => '127.0.0.1',
    'db_name'  => 'quercetino',
    'db_user'  => 'root',
    'db_pass'  => '',
    'secret'   => 'cambia-questa-chiave',   // usata per token e cron
    'base_url' => '',                        // es. https://quercetino.devoo.it (vuoto = automatico)
    'debug'    => false,
];
if (is_file(__DIR__ . '/config.local.php')) {
    $cfg = array_merge($cfg, (array) require __DIR__ . '/config.local.php');
}
return $cfg;
