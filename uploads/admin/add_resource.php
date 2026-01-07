<?php
session_start();
require '../db_connect.php';

// Protect page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = '';

// Fetch categories for dropdown
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $content_type = $_POST['content_type'];
    $url_or_embed = trim($_POST['url_or_embed']);
    $category_id = $_POST['category_id'] ?: null;

    // Validation
    if (empty($title) || empty($content_type)) {
        $errors[] = "Title and content type are required.";
    }

    // Handle thumbnail upload
    $thumbnail = null;
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            if ($_FILES['thumbnail']['size'] <= 5 * 1024 * 1024) { // 5MB max
                $upload_dir = '../uploads/thumbnails/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $thumbnail = 'uploads/thumbnails/' . uniqid('thumb_') . '.' . $ext;
                move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../' . $thumbnail);
            } else {
                $errors[] = "Thumbnail too large (max 5MB).";
            }
        } else {
            $errors[] = "Invalid thumbnail format (JPG, PNG, GIF only).";
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO resources (title, description, content_type, url_or_embed, thumbnail, category_id, uploaded_by, created_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        if ($stmt->execute([$title, $description, $content_type, $url_or_embed, $thumbnail, $category_id, $_SESSION['user_id']])) {
            $success = "Resource added successfully!";
        } else {
            $errors[] = "Failed to add resource.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Resource - Learnopia Admin</title>
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --light: #f8f9fa;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 100px auto 50px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 32px;
        }
        .form-container {
            padding: 40px;
        }
        label {
            display: block;
            margin: 20px 0 8px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], input[type="file"], select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-sizing: border-box;
            font-size: 16px;
        }
        textarea {
            height: 120px;
            resize: vertical;
        }
        button {
            background: linear-gradient(to right, var(--primary), var(--secondary));
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            cursor: pointer;
            margin-top: 30px;
            width: 100%;
        }
        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .back-link {
            display: block;
            text-align: center;
            margin: 20px;
            color: var(--primary);
            text-decoration: none;
        }
        .success { color: green; text-align: center; font-size: 20px; margin: 20px 0; }
        .error { color: red; background: #ffe6e6; padding: 15px; border-radius: 10px; margin: 20px 0; }
        .preview {
            margin-top: 10px;
            text-align: center;
        }
        .preview img {
            max-width: 300px;
            max-height: 200px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Add New Learning Resource</h1>
        </div>

        <div class="form-container">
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

            <form method="POST" enctype="multipart/form-data">
                <label>Title</label>
                <input type="text" name="title" required>

                <label>Description</label>
                <textarea name="description"></textarea>

                <label>Content Type</label>
                <select name="content_type" required>
                    <option value="video">Video (YouTube/Vimeo Embed)</option>
                    <option value="article">Article / Text</option>
                    <option value="simulation">Simulation / Interactive Tool</option>
                    <option value="interactive">Interactive Object</option>
                    <option value="quiz_link">Linked Quiz</option>
                </select>

                <label>URL or Embed Code</label>
                <textarea name="url_or_embed" placeholder="Paste YouTube embed code, external URL, or content here..." required></textarea>

                <label>Category</label>
                <select name="category_id">
                    <option value="">No Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Thumbnail Image (Optional)</label>
                <input type="file" name="thumbnail" accept="image/*">

                <button type="submit">Add Resource</button>
            </form>

            <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>