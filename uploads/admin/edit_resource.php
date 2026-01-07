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

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$resource_id = $_GET['id'];

// Fetch resource
$stmt = $pdo->prepare("SELECT * FROM resources WHERE resource_id = ?");
$stmt->execute([$resource_id]);
$resource = $stmt->fetch();

if (!$resource) {
    header("Location: dashboard.php");
    exit();
}

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $content_type = $_POST['content_type'];
    $url_or_embed = trim($_POST['url_or_embed']);
    $category_id = $_POST['category_id'] ?: null;

    if (empty($title) || empty($content_type)) {
        $errors[] = "Title and content type are required.";
    }

    // Handle new thumbnail upload (optional)
    $thumbnail = $resource['thumbnail']; // Keep old if no new upload
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['thumbnail']['size'] <= 5 * 1024 * 1024) {
            $upload_dir = '../uploads/thumbnails/';
            $new_thumbnail = 'uploads/thumbnails/' . uniqid('thumb_') . '.' . $ext;
            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../' . $new_thumbnail)) {
                // Delete old thumbnail if exists
                if ($thumbnail && file_exists('../' . $thumbnail)) {
                    unlink('../' . $thumbnail);
                }
                $thumbnail = $new_thumbnail;
            }
        } else {
            $errors[] = "Invalid or too large thumbnail.";
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE resources SET title = ?, description = ?, content_type = ?, url_or_embed = ?, thumbnail = ?, category_id = ? WHERE resource_id = ?");
        if ($stmt->execute([$title, $description, $content_type, $url_or_embed, $thumbnail, $category_id, $resource_id])) {
            $success = "Resource updated successfully!";
            // Refresh resource data
            $stmt = $pdo->prepare("SELECT * FROM resources WHERE resource_id = ?");
            $stmt->execute([$resource_id]);
            $resource = $stmt->fetch();
        } else {
            $errors[] = "Update failed.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resource - Learnopia Admin</title>
    <style>
        :root { --primary: #667eea; --secondary: #764ba2; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: linear-gradient(135deg, var(--primary), var(--secondary)); margin: 0; min-height: 100vh; }
        .container { max-width: 800px; margin: 100px auto 50px; background: white; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.2); overflow: hidden; }
        .header { background: linear-gradient(to right, var(--primary), var(--secondary)); color: white; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 32px; }
        .form-container { padding: 40px; }
        label { display: block; margin: 20px 0 8px; font-weight: bold; color: #333; }
        input[type="text"], input[type="file"], select, textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; box-sizing: border-box; font-size: 16px; }
        textarea { height: 120px; resize: vertical; }
        button { background: linear-gradient(to right, var(--primary), var(--secondary)); color: white; padding: 15px 30px; border: none; border-radius: 50px; font-size: 18px; cursor: pointer; margin-top: 30px; width: 100%; }
        button:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .current-thumb { margin: 20px 0; text-align: center; }
        .current-thumb img { max-width: 300px; max-height: 200px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .success { color: green; text-align: center; font-size: 20px; margin: 20px 0; }
        .error { color: red; background: #ffe6e6; padding: 15px; border-radius: 10px; margin: 20px 0; }
        .back-link { display: block; text-align: center; margin: 30px 0 10px; color: var(--primary); text-decoration: none; font-size: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Edit Learning Resource</h1>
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
                <input type="text" name="title" value="<?= htmlspecialchars($resource['title']) ?>" required>

                <label>Description</label>
                <textarea name="description"><?= htmlspecialchars($resource['description'] ?? '') ?></textarea>

                <label>Content Type</label>
                <select name="content_type" required>
                    <option value="video" <?= $resource['content_type'] == 'video' ? 'selected' : '' ?>>Video</option>
                    <option value="article" <?= $resource['content_type'] == 'article' ? 'selected' : '' ?>>Article</option>
                    <option value="simulation" <?= $resource['content_type'] == 'simulation' ? 'selected' : '' ?>>Simulation</option>
                    <option value="interactive" <?= $resource['content_type'] == 'interactive' ? 'selected' : '' ?>>Interactive</option>
                    <option value="quiz_link" <?= $resource['content_type'] == 'quiz_link' ? 'selected' : '' ?>>Quiz Link</option>
                </select>

                <label>URL or Embed Code</label>
                <textarea name="url_or_embed" required><?= htmlspecialchars($resource['url_or_embed']) ?></textarea>

                <label>Category</label>
                <select name="category_id">
                    <option value="">No Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['category_id'] ?>" <?= $resource['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Current Thumbnail</label>
                <div class="current-thumb">
                    <?php if ($resource['thumbnail']): ?>
                        <img src="../<?= htmlspecialchars($resource['thumbnail']) ?>" alt="Current thumbnail">
                        <p><small>Leave blank to keep current</small></p>
                    <?php else: ?>
                        <p>No thumbnail</p>
                    <?php endif; ?>
                </div>

                <label>Upload New Thumbnail (Optional)</label>
                <input type="file" name="thumbnail" accept="image/*">

                <button type="submit">Update Resource</button>
            </form>

            <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>