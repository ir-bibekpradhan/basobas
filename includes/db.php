<?php
// db.php - one shared database connection (PDO) and small helper functions.
// Always use "?" placeholders for user data. Never put user input directly inside the SQL text.

function db(): PDO
{
    static $pdo = null;               // created once, then reused
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            // Do not show technical details to visitors.
            die('Cannot connect to the database. Check that MySQL is running in XAMPP '
                . 'and that the "basobas" database is imported. See docs/SETUP_MANUAL.md.');
        }
    }
    return $pdo;
}

// Run a query and return every row.
function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Run a query and return the first row, or null if there is none.
function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

// Run a query and return the first column of the first row (for COUNT, SUM ...).
function db_value(string $sql, array $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

// Run INSERT / UPDATE / DELETE and return the number of rows changed.
function db_run(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}
