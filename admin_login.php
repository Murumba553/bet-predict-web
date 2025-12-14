<?php
session_start();
require 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Invalid username or password";
            }
        } catch (Exception $e) {
            $error = "Login error. Try again.";
        }
    } else {
        $error = "Fill both fields";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        body { background:#000; color:#fff; text-align:center; padding:100px; font-family:Arial; }
        .box { max-width:350px; margin:auto; background:#111; padding:40px; border-radius:20px; }
        input { width:100%; padding:15px; margin:10px 0; background:#222; border:none; border-radius:10px; color:#fff; }
        button { width:100%; padding:15px; background:#34d058; color:#000; border:none; border-radius:10px; cursor:pointer; font-weight:bold; }
        .error { color:#ff6b6b; margin:15px 0; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Admin Login</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" value="admin" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">LOGIN</button>
        </form>
    </div>
</body>
</html>