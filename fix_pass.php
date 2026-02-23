<?php
require_once 'database.php';

$newPassword = "123456";
$hash = password_hash($newPassword, PASSWORD_DEFAULT);

$db = getDB();
$stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
$stmt->execute([$hash]);

echo "✅ Đã reset password admin thành công!<br>";
echo "Username: admin<br>";
echo "Password: 123456<br>";
echo "Hash mới: " . $hash . "<br>";
echo "<br><a href='login.php'></a>";
?>