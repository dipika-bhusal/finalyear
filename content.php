<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/includes/db_connect.php';
function classifyComment($text) {
    $text = strtolower(trim($text));

    $good_keywords = ['well written', 'informative', 'great job', 'thank you', 'nicely done', 'very helpful', 'useful', 'good post', 'clearly explained', 'awesome', 'perfect', 'excellent', 'ramro', 'dherai ramro', 'sahi cha'];
    $bad_keywords = ['nonsense', 'useless', 'boring', 'bad post', 'not useful', 'worst', 'bakwash', 'faltu', 'bekaar', 'naramro', 'dherai bekaar'];
    $fake_keywords = ['fake', 'false', 'not true', 'misleading', 'biased', 'lie', 'jhooth', 'fake news', 'galat', 'farzi', 'jutho', 'dhokaa', 'jhut'];

    foreach ($good_keywords as $word) {
        if (strpos($text, $word) !== false) {
            return 'Good Comment';
        }
    }

    foreach ($bad_keywords as $word) {
        if (strpos($text, $word) !== false) {
            return 'Bad Comment';
        }
    }

    foreach ($fake_keywords as $word) {
        if (strpos($text, $word) !== false) {
            return 'Fake Comment';
        }
    }

    return null;
}


// Set flag to hide posts in header
$hideHeaderPosts = true;

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Fetch the article with category and reporter information
$stmt = $conn->prepare("SELECT n.*, c.cat_name as category_name, u.name as reporter_name 
                       FROM news n 
                       LEFT JOIN categories c ON n.cat_id = c.id 
                       LEFT JOIN users u ON n.postBy = u.id 
                       WHERE n.id = ? AND (n.status = 'approved' OR 
                             (? = TRUE AND n.status = 'pending'))");
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}

$isEditor = isset($_SESSION['role']) && $_SESSION['role'] === 'editor';
$stmt->bind_param("ii", $id, $isEditor);
if (!$stmt->execute()) {
    die('Execute failed: ' . $stmt->error);
}

$result = $stmt->get_result();
$article = $result->fetch_assoc();

if (!$article) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['title'] ?? ''); ?> - News Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body class="bg-gray-100">

<?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container mx-auto px-4 mt-32">
        <div class="mb-4">
            <a href="index.php" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                <i class="fas fa-arrow-left mr-2"></i> Back to News
            </a>
        </div>
        
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md overflow-hidden">
            <?php 
            $image_path = __DIR__ . '/Images/news/' . $article['image'];
            if (!empty($article['image']) && file_exists($image_path)): 
            ?>
                <div class="w-full h-96 relative">
                    <img src="Images/news/<?php echo htmlspecialchars($article['image'] ?? ''); ?>" 
                         alt="Article Image" 
                         class="w-full h-full object-cover">
                </div>
            <?php endif; ?>
            
            <div class="p-8">
                <div class="flex items-center space-x-4 mb-6">
                    <span class="px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-700">
                        <i class="fas fa-folder mr-1"></i>
                        <?php echo htmlspecialchars($article['category_name'] ?? ''); ?>
                    </span>
                    <span class="text-gray-500 text-sm">
                        <i class="far fa-calendar-alt mr-1"></i>
                        <?php echo !empty($article['created_at']) ? date('M d, Y', strtotime($article['created_at'])) : 'Date not available'; ?>
                    </span>
                    <span class="text-gray-500 text-sm">
                        <i class="fas fa-user mr-1"></i>
                        <?php echo htmlspecialchars($article['reporter_name'] ?? ''); ?>
                    </span>
                </div>

                <h1 class="text-4xl font-bold text-gray-800 mb-6">
                    <?php echo htmlspecialchars($article['title'] ?? ''); ?>
                </h1>

                <div class="prose max-w-none text-gray-600 leading-relaxed space-y-4">
                    <?php echo nl2br(htmlspecialchars($article['description'] ?? '')); ?>
                </div>

                <?php if ($article['status'] === 'pending'): ?>
                    <div class="mt-4">
                        <span class="px-3 py-1 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-700">
                            <i class="fas fa-clock mr-1"></i> Pending Review
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'editor' && $article['status'] === 'pending'): ?>
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <div class="flex justify-end space-x-4">
                            <a href="edit_news.php?id=<?php echo $article['id']; ?>" 
                               class="px-4 py-2 bg-yellow-400 text-white rounded-lg hover:bg-yellow-500 transition duration-200">
                                <i class="fas fa-edit mr-2"></i> Edit
                            </a>
                            <form method="POST" action="approve_news.php" class="inline">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($article['id'] ?? ''); ?>">
                                <button type="submit" 
                                        class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition duration-200">
                                    <i class="fas fa-check mr-2"></i> Approve
                                </button>
                            </form>
                            <form method="POST" action="reject_news.php" class="inline">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($article['id'] ?? ''); ?>">
                                <button type="submit" 
                                        class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition duration-200">
                                    <i class="fas fa-times mr-2"></i> Reject
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="max-w-4xl mx-auto mt-8 bg-white rounded-lg shadow-md p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Comments</h2>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <form method="POST" action="add_comment.php" class="mb-8">
                    <input type="hidden" name="news_id" value="<?php echo htmlspecialchars($article['id'] ?? ''); ?>">
                    <div class="mb-4">
                        <textarea name="comment" rows="3" 
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Write your comment..."></textarea>
                    </div>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition duration-200">
                        Post Comment
                    </button>
                </form>
            <?php else: ?>
                <p class="text-gray-600 mb-6">Please <a href="login.php" class="text-blue-600 hover:underline">login</a> to post comments.</p>
            <?php endif; ?>

            <?php
            // Fetch comments with user information
            $stmt = $conn->prepare("SELECT c.*, u.name as user_name 
                                  FROM comments c 
                                  JOIN users u ON c.user_id = u.id 
                                  WHERE c.news_id = ? 
                                  ORDER BY c.created_at DESC");
            $stmt->bind_param("i", $article['id']);
            $stmt->execute();
            $comments = $stmt->get_result();
            ?>

            <div class="space-y-6">
                <?php while ($comment = $comments->fetch_assoc()): ?>
                    <div class="border-b border-gray-200 pb-6 last:border-b-0">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center space-x-2">
                                <span class="font-semibold text-gray-800">
                                    <?php echo htmlspecialchars($comment['user_name'] ?? ''); ?>
                                </span>
                                <span class="text-gray-500 text-sm">
                                    <?php echo !empty($comment['created_at']) ? date('M d, Y H:i', strtotime($comment['created_at'])) : 'Date not available'; ?>
                                </span>
                            </div>
                            <?php if ($comment['sentiment_score'] > 0): ?>
                                <span class="text-green-500">
                                    <i class="fas fa-smile"></i>
                                </span>
                            <?php elseif ($comment['sentiment_score'] < 0): ?>
                                <span class="text-red-500">
                                    <i class="fas fa-frown"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-gray-600">
                            <?php echo nl2br(htmlspecialchars($comment['comment'] ?? '')); ?>
                        </p>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <?php 
    if (!file_exists(__DIR__ . '/includes/footer.php')) {
        die('Footer file not found');
    }
    ?>
</body>
</html>