<?php
session_start();
require_once 'includes/db_connect.php';

// Check if user is logged in and is an editor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'editor') {
    header('Location: login.php');
    exit();
}

// Set flag to hide posts in header
$hideHeaderPosts = true;

// Handle article review actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['article_id']) && isset($_POST['action'])) {
    $article_id = (int)$_POST['article_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve' || $action === 'reject') {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        $stmt = $conn->prepare("UPDATE news SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $article_id);
        
        if ($stmt->execute()) {
            header('Location: content_review.php?msg=' . $action . '_success');
            exit();
        } else {
            header('Location: content_review.php?msg=error');
            exit();
        }
    }
}

// Fetch pending articles with reporter and category information
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name, u.name as reporter_name 
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       LEFT JOIN users u ON n.postBy = u.id 
                       WHERE n.status = 'pending' 
                       ORDER BY n.created_at DESC");
$stmt->execute();
$pending_articles = $stmt->get_result();

function limitWords($string, $word_limit) {
    $words = explode(' ', $string);
    if (count($words) > $word_limit) {
        return implode(' ', array_slice($words, 0, $word_limit)) . '...';
    }
    return $string;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Review - News Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body class="bg-gray-100">

    <div class="container mx-auto px-4 py-8 mt-8">
        <h1 class="text-3xl font-bold mb-8 text-center">Content Review</h1>
        
        <?php if ($pending_articles->num_rows === 0): ?>
            <div class="text-center py-10">
                <p class="text-gray-600 text-lg">No pending articles to review.</p>
            </div>
        <?php else: ?>
            <div class="max-w-7xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 items-stretch">
                    <?php while ($article = $pending_articles->fetch_assoc()): ?>
                        <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300 flex flex-col h-full max-w-md w-full mx-auto">
                            <!-- Image Section -->
                            <?php if (!empty($article['image']) && file_exists("Images/news/" . $article['image'])): ?>
                                <img src="Images/news/<?php echo htmlspecialchars($article['image']); ?>" 
                                     alt="Article Image" 
                                     class="w-full h-56 object-cover">
                            <?php else: ?>
                                <div class="w-full h-56 bg-gray-200 flex items-center justify-center">
                                    <i class="fas fa-image text-4xl text-gray-400"></i>
                                </div>
                            <?php endif; ?>
                            <!-- Content Section -->
                            <div class="p-6 flex flex-col flex-1">
                                <div class="flex flex-wrap gap-2 mb-4">
                                    <span class="px-3 py-1 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-700">
                                        <i class="fas fa-clock mr-1"></i>
                                        Pending Review
                                    </span>
                                    <span class="px-3 py-1 rounded-full text-sm font-semibold bg-gray-100 text-gray-700">
                                        <i class="fas fa-folder mr-1"></i>
                                        <?php echo htmlspecialchars($article['category_name']); ?>
                                    </span>
                                </div>
                                
                                <h3 class="text-xl font-bold text-gray-800 mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </h3>
                                
                                <p class="text-gray-600 mb-4 line-clamp-3">
                                    <?php echo htmlspecialchars(limitWords($article['description'], 30)); ?>
                                </p>
                                
                                <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                                    <span>
                                        <i class="fas fa-user mr-1"></i>
                                        <?php echo htmlspecialchars($article['reporter_name']); ?>
                                    </span>
                                    <span>
                                        <i class="far fa-calendar-alt mr-1"></i>
                                        <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <div class="flex justify-end items-center space-x-4 mt-auto">
                                    <a href="content.php?id=<?php echo $article['id']; ?>" 
                                       class="inline-flex items-center px-4 py-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition duration-200">
                                        <i class="fas fa-eye mr-2"></i> View
                                    </a>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                        <button type="submit" name="action" value="approve"
                                                class="inline-flex items-center px-4 py-2 bg-green-50 text-green-600 rounded-lg hover:bg-green-100 transition duration-200">
                                            <i class="fas fa-check mr-2"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                        <button type="submit" name="action" value="reject"
                                                class="inline-flex items-center px-4 py-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 transition duration-200">
                                            <i class="fas fa-times mr-2"></i> Reject
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html> 