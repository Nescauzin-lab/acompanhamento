<?php

declare(strict_types=1);

/**
 * Copie este arquivo para config/config.php e ajuste os valores no ambiente local.
 * Nunca versionar config/config.php com credenciais reais.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'controle',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => '/controle',
        'session_name' => 'controle_sessao',
    ],
];
