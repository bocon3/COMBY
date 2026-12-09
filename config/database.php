<?php
declare(strict_types=1);
function db(): PDO {
    static $pdo;
    if (!$pdo) {
      $host = 'sql302.infinityfree.com';
      $name = 'if0_43437574_combaty';
      $user = 'if0_43437574';
      $password = 'Raldy313132';
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false
        ]);
    }
    return $pdo;
}
