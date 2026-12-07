<?php
// Conexão com o MySQL via PDO (mesmo padrão da função conectar() da Aula 2)
function conectar()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=localhost;port=3306;dbname=petcare;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false, // prepared statements de verdade
            ]
        );
    }
    return $pdo;
}
