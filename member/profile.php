<?php
session_start();
require '../db_connect.php';

// Protect: only logged-in members
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    // Check if email already used by another user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND user_id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Email already in use by another account.";
    }

    // Password change (optional)
    $password_update = '';
    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters.";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        } else {
            $password_update = ", password = ?";
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        }
    }

    if (empty($errors)) {
        $sql = "UPDATE users SET full_name = ?, email = ? $password_update WHERE user_id = ?";
        $params = [$full_name, $email];
        if ($password_update) $params[] = $hashed_password;
        $params[] = $user_id;

        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $success = "Profile updated successfully!";

            // Update session data
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email; // optional, if you use it later

            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } else {
            $errors[] = "Update failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profile - Learnopia</title>
    <style>
        :root { --primary: #667eea; --secondary: #764ba2; --light: #f8f9fa; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; background: #f0f2f5; color: #333; }
        header { background: white; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        nav { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 28px; font-weight: bold; color: var(--primary); }
        .nav-links a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; }
        .nav-links a:hover { color: var(--primary); }
        main { max-width: 600px; margin: 60px auto; padding: 20px; }
        .profile-card { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 15px 40px rgba(0,0,0,0.15); }
        h1 { text-align: center; color: var(--primary); margin-bottom: 30px; }
        label { display: block; margin: 20px 0 8px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 10px; box-sizing: border-box; font-size: 16px;
        }
        button {
            width: 100%; padding: 15px; background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white; border: none; border-radius: 50px; font-size: 18px; cursor: pointer; margin-top: 30px;
        }
        button:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .success { color: green; text-align: center; font-size: 18px; margin: 20px 0; }
        .error { color: red; background: #ffe6e6; padding: 15px; border-radius: 10px; margin: 20px 0; }
        .back-link { display: block; text-align: center; margin-top: 30px; }
        .back-link a { color: var(--primary); text-decoration: none; font-size: 16px; }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">Learnopia</div>
            <div class="nav-links">
                <a href="../index.php">Home</a>
                <a href="../resources.php">Resources</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="../logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <main>
        <div class="profile-card">
            <h1>Update Your Profile</h1>

            <?php if ($success): ?>
                <div class="success"><?= $success ?></div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <label>Username (cannot be changed)</label>
                <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled>

                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">

                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

                <label>New Password (leave blank to keep current)</label>
                <input type="password" name="new_password" placeholder="Enter new password">

                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" placeholder="Confirm new password">

                <button type="submit">Update Profile</button>
            </form>

            <div class="back-link">
                <a href="dashboard.php">← Back to Dashboard</a>
            </div>
        </div>
    </main>
</body>
</html>