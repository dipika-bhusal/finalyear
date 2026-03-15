<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/image_compression.php';

// Check if user is logged in and is a reporter
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'reporter') {
    header('Location: login.php');
    exit();
}

$reporter_id = $_SESSION['user_id'];
$news_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get reporter's name
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $reporter_id);
$stmt->execute();
$result = $stmt->get_result();
$reporter = $result->fetch_assoc();

// Fetch the article to edit
$stmt = $conn->prepare("SELECT n.*, c.cat_name FROM news n LEFT JOIN categories c ON n.cat_id = c.id WHERE n.id = ? AND n.postBy = ?");
$stmt->bind_param("ii", $news_id, $reporter_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header('Location: reporter_dashboard.php');
    exit();
}
$article = $result->fetch_assoc();

// Fetch categories
$categories = $conn->query("SELECT * FROM categories ORDER BY cat_name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $category = $_POST['category'];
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

    // Handle image upload if provided
    $image_name = $article['image'];
    if ($_FILES['image']['size'] > 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, $allowed)) {
            $errors[] = "Invalid image format. Allowed formats: " . implode(', ', $allowed);
        } elseif ($_FILES['image']['size'] > 5000000) { // 5MB limit
            $errors[] = "Image size should be less than 5MB";
        } else {
            // Create directory if it doesn't exist
            if (!file_exists('Images/news')) {
                mkdir('Images/news', 0777, true);
            }
            
            $image_name = uniqid() . '.' . $file_ext;
            $temp_path = "Images/news/temp_" . $image_name;
            $target_path = "Images/news/" . $image_name;
            
            // First move uploaded file to temp location
            if (move_uploaded_file($_FILES['image']['tmp_name'], $temp_path)) {
                // Compress and resize the image
                if (compressImage($temp_path, $target_path, 1200, 800, 85)) {
                    // Delete temp file after successful compression
                    unlink($temp_path);
                    // Delete old image if exists
                    if ($article['image'] && file_exists("Images/news/" . $article['image'])) {
                        unlink("Images/news/" . $article['image']);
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

    // If no errors, update in database
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE news SET title=?, description=?, image=?, cat_id=?, status='pending', updated_at=NOW() WHERE id=? AND postBy=?");
        $stmt->bind_param("sssiii", $title, $content, $image_name, $category, $news_id, $reporter_id);
        
        if ($stmt->execute()) {
            header('Location: reporter_dashboard.php?msg=updated');
            exit();
        } else {
            $errors[] = "Failed to update news";
            // Delete uploaded image if database update fails
            if ($image_name !== $article['image'] && file_exists($target_path)) {
                unlink($target_path);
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
    <title>Edit News - News Portal</title>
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
                    <p class="text-sm text-gray-600">Edit News</p>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo htmlspecialchars($reporter['name']); ?></span>
                    <a href="reporter_dashboard.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Dashboard</a>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-3xl mx-auto">
            <h1 class="text-3xl font-bold mb-8">Edit News Article</h1>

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
                           value="<?php echo htmlspecialchars($article['title']); ?>"
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <div class="mb-6">
                    <label for="category" class="block text-gray-700 font-bold mb-2">Category</label>
                    <select id="category" name="category" 
                            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        <option value="">Select a category</option>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $category['id']; ?>"
                                    <?php echo ($category['id'] == $article['cat_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['cat_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-6">
                    <label for="content" class="block text-gray-700 font-bold mb-2">Content</label>
                    <textarea id="content" name="content" rows="10"
                              class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              required><?php echo htmlspecialchars(isset($article['content']) ? $article['content'] : $article['description']); ?></textarea>
                </div>

                <div class="mb-6">
                    <label for="image" class="block text-gray-700 font-bold mb-2">Image <span class="text-red-500">*</span></label>
                    <?php if ($article['image'] && file_exists("Images/news/" . $article['image'])): ?>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600 mb-2">Current image:</p>
                            <img src="Images/news/<?php echo htmlspecialchars($article['image']); ?>" 
                                 alt="Current Article Image" 
                                 class="w-48 h-32 object-cover rounded-lg border border-gray-200">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="image" name="image" accept="image/*"
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           <?php echo !$article['image'] ? 'required' : ''; ?>>
                    <p class="text-sm text-gray-600 mt-1">Required formats: JPG, JPEG, PNG, GIF. Max size: 5MB</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Update Article
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 