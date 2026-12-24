<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class Database
{
    private ?PDO $pdo = null;

    /**
     * @param array{host:string,port:int,database:string,username:string,password:string,charset:string} $config
     */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Establish the connection on first use, so request handling and the
     * health endpoint can handle a database outage gracefully.
     */
    public function pdo(): PDO
    {
        return $this->pdo ??= self::connect($this->config);
    }

    /**
     * @param array{host:string,port:int,database:string,username:string,password:string,charset:string} $config
     */
    public static function connect(array $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    }
}
