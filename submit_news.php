<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/image_compression.php';

// Check if user is logged in and is a reporter or editor
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['reporter', 'editor'])) {
    header('Location: login.php');
    exit();
}

// Get reporter's name
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Check if editing (id in GET)
$edit_mode = false;
$news = null;
if (isset($_GET['id'])) {
    $edit_mode = true;
    $news_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->bind_param("i", $news_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $news = $result->fetch_assoc();
    if (!$news) {
        die('News not found');
    }
}

// Fetch categories for dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY cat_name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $category = $_POST['category'];
    $image = $_FILES['image'];
    $errors = [];

    // Validate inputs
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    if (empty($content)) {
        $errors[] = "Content is required";
    }
    if (empty($category)) {
        $errors[] = "Category is required";
    }

    // For edit, image is optional
    $image_name = $news['image'] ?? null;
    if (!$edit_mode && $image['size'] == 0) {
        $errors[] = "Image is required";
    }

    // Handle image upload if provided
    if ($image['size'] > 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $file_ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, $allowed)) {
            $errors[] = "Invalid image format. Allowed formats: " . implode(', ', $allowed);
        } elseif ($image['size'] > 5000000) { // 5MB limit
            $errors[] = "Image size should be less than 5MB";
        } else {
            if (!file_exists('Images/news')) {
                mkdir('Images/news', 0777, true);
            }
            $image_name = uniqid() . '.' . $file_ext;
            $temp_path = "Images/news/temp_" . $image_name;
            $target_path = "Images/news/" . $image_name;
            if (move_uploaded_file($image['tmp_name'], $temp_path)) {
                if (compressImage($temp_path, $target_path, 1200, 800, 85)) {
                    unlink($temp_path);
                    // If editing, delete old image
                    if ($edit_mode && !empty($news['image']) && file_exists('Images/news/' . $news['image'])) {
                        unlink('Images/news/' . $news['image']);
                    }
                } else {
                    $errors[] = "Failed to process image";
                    if (file_exists($temp_path)) {
                        unlink($temp_path);
                    }
                }
            } else {
                $errors[] = "Failed to upload image. Error: " . error_get_last()['message'];
            }
        }
    }

    // If no errors, insert or update
    if (empty($errors)) {
        if ($edit_mode) {
            $stmt = $conn->prepare("UPDATE news SET title=?, description=?, cat_id=?, image=? WHERE id=?");
            $stmt->bind_param("ssisi", $title, $content, $category, $image_name, $news_id);
            if ($stmt->execute()) {
                if ($_SESSION['role'] === 'editor') {
                    header('Location: editor_dashboard.php?msg=updated');
                } else {
                    header('Location: reporter_dashboard.php?msg=updated');
                }
                exit();
            } else {
                $errors[] = "Failed to update news";
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO news (title, description, cat_id, image, postBy, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->bind_param("ssisi", $title, $content, $category, $image_name, $user_id);
            if ($stmt->execute()) {
                header('Location: reporter_dashboard.php?msg=submitted');
                exit();
            } else {
                $errors[] = "Failed to submit news";
                if ($image_name && file_exists($target_path)) {
                    unlink($target_path);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit News - News Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow-md">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">News Portal</h1>
                    <p class="text-sm text-gray-600">Submit News</p>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars(ucfirst($user['role'])); ?>)</span>
                    <a href="reporter_dashboard.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Dashboard</a>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-3xl mx-auto">
            <h1 class="text-3xl font-bold mb-8">Submit News Article</h1>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <strong class="font-bold">Please fix the following errors:</strong>
                    <ul class="list-disc list-inside mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="bg-white shadow-md rounded-lg p-6">
                <div class="mb-6">
                    <label for="title" class="block text-gray-700 font-bold mb-2">Title</label>
                    <input type="text" id="title" name="title" 
                           value="<?php echo isset($news['title']) ? htmlspecialchars($news['title']) : (isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''); ?>"
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <div class="mb-6">
                    <label for="category" class="block text-gray-700 font-bold mb-2">Category</label>
                    <select id="category" name="category" 
                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        <option value="">Select a category</option>
                        <?php
                        // Re-fetch categories for dropdown if needed
                        $categories = $conn->query("SELECT * FROM categories ORDER BY cat_name");
                        while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $category['id']; ?>"
                                    <?php
                                    $selected = false;
                                    if (isset($news['cat_id']) && $news['cat_id'] == $category['id']) $selected = true;
                                    if (isset($_POST['category']) && $_POST['category'] == $category['id']) $selected = true;
                                    echo $selected ? 'selected' : '';
                                    ?>>
                                <?php echo htmlspecialchars($category['cat_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-6">
                    <label for="content" class="block text-gray-700 font-bold mb-2">Content</label>
                    <textarea id="content" name="content" rows="10"
                              class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              required><?php echo isset($news['description']) ? htmlspecialchars($news['description']) : (isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''); ?></textarea>
                </div>

                <div class="mb-6">
                    <label for="image" class="block text-gray-700 font-bold mb-2">Image</label>
                    <?php if ($edit_mode && !empty($news['image']) && file_exists('Images/news/' . $news['image'])): ?>
                        <div class="mb-2">
                            <img src="Images/news/<?php echo htmlspecialchars($news['image']); ?>" alt="Current Image" class="h-32 rounded">
                            <p class="text-sm text-gray-600">Current image. Upload to replace.</p>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="image" name="image" accept="image/*"
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           <?php echo $edit_mode ? '' : 'required'; ?>>
                    <p class="text-sm text-gray-600 mt-1">Required formats: JPG, JPEG, PNG, GIF. Max size: 5MB</p>
                </div>
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="id" value="<?php echo $news_id; ?>">
                <?php endif; ?>
                <div class="flex justify-end">
                    <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <?php echo $edit_mode ? 'Update Article' : 'Submit Article'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 