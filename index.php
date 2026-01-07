<?php
session_start();
require 'db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learnopia - Your Gateway to Interactive Digital Learning</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            min-height: 100vh;
        }
        header {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 100;
        }
        nav {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #764ba2;
        }
        .nav-links a {
            margin-left: 20px;
            text-decoration: none;
            color: #333;
            font-weight: 500;
        }
        .nav-links a:hover {
            color: #764ba2;
        }
        main {
            max-width: 1200px;
            margin: 100px auto 50px;
            padding: 40px;
            text-align: center;
            color: white;
        }
        h1 {
            font-size: 48px;
            margin-bottom: 20px;
        }
        p {
            font-size: 20px;
            max-width: 800px;
            margin: 0 auto 40px;
        }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: white;
            color: #764ba2;
            text-decoration: none;
            border-radius: 50px;
            font-size: 18px;
            font-weight: bold;
            margin: 10px;
            transition: 0.3s;
        }
        .btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        footer {
            text-align: center;
            padding: 30px;
            color: white;
            margin-top: 100px;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">Learnopia</div>
            <div class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span>Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</span>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="admin/dashboard.php">Admin Dashboard</a>
                    <?php else: ?>
                        <a href="member/dashboard.php">My Dashboard</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
                <a href="index.php">Home</a>
            </div>
        </nav>
    </header>

    <main>
        <h1>Welcome to Learnopia</h1>
        <p>Your gateway to interactive digital learning resources. Explore quizzes, simulations, videos, and self-assessments — all designed to help you learn effectively, anytime, anywhere.</p>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="register.php" class="btn">Get Started Free</a>
            <a href="login.php" class="btn">Login</a>
        <?php else: ?>
            <a href="<?= $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'member/dashboard.php' ?>" class="btn">Go to Dashboard</a>
        <?php endif; ?>
    </main>

    <footer>
        &copy; <?= date('Y') ?> Learnopia - Web Applications Group Project
    </footer>
</body>
</html>