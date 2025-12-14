<?php
// hash.php - Generate password hash for admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        echo "<h3>Generated Hash for '$password':</h3>";
        echo "<textarea style='width:100%; height:150px; font-family:monospace;'>$hash</textarea>";
        echo "<p>Copy this hash and replace it in your SQL INSERT statement.</p>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Admin Password Hash</title>
    <style>
        body { background:#000; color:#fff; font-family:Arial; text-align:center; padding:100px; }
        input, button { padding:15px; width:300px; margin:10px; border:none; border-radius:10px; }
        input { background:#222; color:#fff; }
        button { background:#34d058; color:#000; font-weight:bold; cursor:pointer; }
    </style>
</head>
<body>
    <h2>Generate Admin Password Hash</h2>
    <form method="POST">
        <input type="password" name="password" placeholder="Enter new password" required>
        <br>
        <button type="submit">Generate Hash</button>
    </form>
</body>
</html>