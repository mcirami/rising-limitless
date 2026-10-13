<?php
// Run against a disposable localhost MySQL server, never the application database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('zend.exception_ignore_args', '1');
require __DIR__.'/../vendor/autoload.php';

use LeadMax\TrackYourStats\Database\DatabaseConnection;
use LeadMax\TrackYourStats\User\Bonus;

$port = getenv('BONUS_TEST_PORT');
if (!$port) { throw new RuntimeException('Set BONUS_TEST_PORT to a disposable localhost MySQL server.'); }
$db = new PDO('mysql:host=127.0.0.1;port='.(int)$port, 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$schema = 'bonus_verify_'.bin2hex(random_bytes(6));
$checks = 0;
function checkBonus($condition, $message) {
    global $checks;
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
}
try {
    $db->exec("CREATE DATABASE `{$schema}`");
    $db->exec("USE `{$schema}`");
    $db->exec("SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES'");
    $db->exec('CREATE TABLE bonus (id INT PRIMARY KEY, name VARCHAR(255), sales_required INT,
        payout DOUBLE, author INT, is_active TINYINT, timestamp INT, inheritable TINYINT)');
    $db->exec('CREATE TABLE user_has_bonus (bonus_id INT, user_id INT)');
    $db->exec("INSERT INTO bonus VALUES (1, 'First', 5, 10, 1, 1, 0, 0),
        (2, 'Second', 10, 20, 1, 0, 0, 1), (3, 'Other user', 5, 30, 1, 1, 0, 0)");
    $db->exec('INSERT INTO user_has_bonus VALUES (1, 42), (1, 42), (2, 42), (1, 99), (3, 99)');
    DatabaseConnection::changeConnection($db);
    $bonus = new Bonus();
    $bonus->userID = 42;
    $query = new ReflectionMethod(Bonus::class, 'queryUsersBonuses');
    $read = function () use ($query, $bonus) {
        $rows = $query->invoke($bonus)->fetchAll(PDO::FETCH_ASSOC);
        usort($rows, fn($a, $b) => $a['id'] <=> $b['id']);
        return $rows;
    };
    $before = $read();
    checkBonus(array_column($before, 'id') === [1, 2], 'Must return each assigned bonus once');
    checkBonus(array_column($before, 'user_id') === [42, 42], 'Must isolate users');
    checkBonus(array_column($before, 'bonus_id') === [1, 2], 'Must retain assignment fields');
    $db->exec('ALTER TABLE user_has_bonus ADD _replication_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY');
    try {
        $db->query('SELECT * FROM bonus INNER JOIN user_has_bonus ON user_id = 42 AND bonus_id = bonus.id GROUP BY bonus.id, user_has_bonus.user_id');
        throw new RuntimeException('Original query unexpectedly succeeded');
    } catch (PDOException $e) {
        checkBonus((int)$e->errorInfo[1] === 1055, 'Must reproduce the reported MySQL error');
    }
    checkBonus($read() === $before, 'Replication IDs must not change bonus results');
    $bonus->userID = 100;
    checkBonus($read() === [], 'Unassigned user must have no bonuses');
    echo "Passed {$checks} postback bonus checks on MySQL with ONLY_FULL_GROUP_BY.\n";
} finally {
    DatabaseConnection::changeConnection(null);
    $db->exec("DROP DATABASE IF EXISTS `{$schema}`");
}
