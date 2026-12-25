<?php

namespace App\Support;

use Illuminate\Database\Connectors\SQLiteConnector as LaravelConnector;
use PDO;

/**
 * SQLite with a LIKE that ignores the case of every letter. SQLite's own
 * version knows only A to Z, so a search for "Świat" would miss "świat",
 * which MySQL finds. Bound in AppServiceProvider.
 */
final class SqliteConnector extends LaravelConnector
{
    public function connect(array $config): PDO
    {
        $connection = parent::connect($config);
        $create = method_exists($connection, 'createFunction') ? 'createFunction' : 'sqliteCreateFunction';
        $connection->{$create}('like', self::like(...), 2);

        return $connection;
    }

    public static function like(?string $pattern, ?string $value): ?int
    {
        if ($pattern === null || $value === null) {
            return null;
        }
        $regex = strtr(preg_quote($pattern, '/'), ['%' => '.*', '_' => '.']);

        return preg_match('/^'.$regex.'$/isu', $value) ? 1 : 0;
    }
}
