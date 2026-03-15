<?php 
include 'includes/header.php';
require_once('includes/db_connect.php');

// Get the category ID from the URL
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch category name
$stmt = $conn->prepare("SELECT cat_name FROM categories WHERE id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$category_result = $stmt->get_result();
$category = $category_result->fetch_assoc();

if (!$category) {
    header('Location: index.php');
    exit();
}

// Fetch news articles for this category
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name 
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       WHERE n.cat_id = ? 
                       ORDER BY n.created_at DESC");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$news_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['cat_name']); ?> - News Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.10.0/css/all.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">
                <?php echo htmlspecialchars($category['cat_name']); ?> News
            </h1>
            
            <?php if ($news_result->num_rows > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php while ($article = $news_result->fetch_assoc()): ?>
                        <div class="bg-white rounded-lg shadow-md overflow-hidden">
                            <?php if ($article['image']): ?>
                                <img src="Images/news/<?php echo htmlspecialchars($article['image']); ?>" 
                                     alt="News Image" 
                                     class="w-full h-48 object-cover">
                            <?php endif; ?>
                            
                            <div class="p-4">
                                <h2 class="text-xl font-semibold mb-2">
                                    <?php echo htmlspecialchars($article['title']); ?>
                </h2>
                                <p class="text-gray-600 text-sm mb-2">
                                    By <?php echo htmlspecialchars($article['postBy']); ?> on 
                                    <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                                </p>
                                
                                <div class="text-gray-700 mb-4">
                    <?php 
                                    // Display first 200 characters of description
                                    echo htmlspecialchars(substr(strip_tags($article['description']), 0, 200)) . '...'; 
                                    ?>
                                </div>
                                
                                <a href="content.php?id=<?php echo $article['id']; ?>" 
                                   class="text-blue-500 hover:text-blue-600">
                                    Read More
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <p class="text-gray-600">No news articles found in this category.</p>
                </div>
            <?php endif; ?>
            
            <div class="mt-8">
                <a href="index.php" class="text-blue-500 hover:text-blue-600">
                    <i class="fas fa-arrow-left"></i> Back to News
                </a>
            </div>
        </div>
    </div>
</body>
</html>
