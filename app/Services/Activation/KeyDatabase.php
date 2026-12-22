<?php

namespace App\Services\Activation;

use PDO;
use PDOException;
use RuntimeException;

/**
 * The separate MySQL database that holds the activation keys.
 *
 * Deliberately not in .env or config/: whoever installs the portal has nothing to
 * fill in or change. Everyone who has the code can read these values, so the MySQL
 * user must only be allowed to EXECUTE check_portal_key, never to read the table.
 *
 * While HOST is empty the portal does not ask for a key.
 */
class KeyDatabase
{
    private const HOST = '5.181.177.138';
    private const PORT = 3306;
    private const DATABASE = 's2_keys';
    private const USERNAME = 'portal_check';
    private const PASSWORD = 'Portalkeychecker5721!';

    public function configured(): bool
    {
        return $this->credentials()['host'] !== '';
    }

    /** Whether a key with this SHA-256 hash exists. Throws when the database cannot answer. */
    public function has(string $hash): bool
    {
        ['host' => $host, 'port' => $port, 'database' => $database, 'username' => $username, 'password' => $password] = $this->credentials();

        try {
            $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            $statement = $pdo->prepare("CALL `{$database}`.check_portal_key(?)");
            $statement->execute([$hash]);

            return (int) $statement->fetchColumn() === 1;
        } catch (PDOException $exception) {
            // Not chained: the original trace carries the connection details.
            throw new RuntimeException('The activation database did not answer (code '.$exception->getCode().').');
        }
    }

    /** @return array{host: string, port: int, database: string, username: string, password: string} */
    protected function credentials(): array
    {
        return [
            'host' => self::HOST,
            'port' => self::PORT,
            'database' => self::DATABASE,
            'username' => self::USERNAME,
            'password' => self::PASSWORD,
        ];
    }
}
