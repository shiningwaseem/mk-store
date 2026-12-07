<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;
    private static array $settings = [];
    public static function configure(array $settings): void { self::$settings = $settings; }
    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) return self::$connection;
        $db = self::$settings;
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'] ?? 3306, $db['name'], $db['charset'] ?? 'utf8mb4');
        self::$connection = new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
        return self::$connection;
    }
    public static function one(string $sql, array $params = []): ?array { $s = self::connection()->prepare($sql); $s->execute($params); $r = $s->fetch(); return $r === false ? null : $r; }
    public static function all(string $sql, array $params = []): array { $s = self::connection()->prepare($sql); $s->execute($params); return $s->fetchAll(); }
    public static function execute(string $sql, array $params = []): int { $s = self::connection()->prepare($sql); $s->execute($params); return $s->rowCount(); }
}
