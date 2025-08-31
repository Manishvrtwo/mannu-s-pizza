<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';
$db = (new Database())->getConnection();

$which = $db->query("SELECT DATABASE() AS db")->fetch()['db'] ?? '(none)';
echo "Connected to DB: <b>{$which}</b><br>";

$row = $db->query("SELECT user_id, username, email, is_active, email_verified, password_hash FROM users WHERE email='admin@crustpizza.com.au'")->fetch();
var_dump($row);

echo "<hr>";
if ($row) {
  $ok = password_verify('password', $row['password_hash'] ?? '');
  echo "password_verify('password', hash) => ";
  var_dump($ok);
}
