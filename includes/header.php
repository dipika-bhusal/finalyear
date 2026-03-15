<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db_connect.php';

// Initialize variables
$navRows = [];
$recentNewsRows = [];
$recentNewsSidebar = [];

try {
    // Fetch categories for navigation
    $stmt = $conn->prepare("SELECT * FROM categories");
    if ($stmt) {
        $stmt->execute();
        $navRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Fetch recent news
    $stmt = $conn->prepare("SELECT id, title, image, description, created_at FROM news WHERE status = 'approved' AND title IS NOT NULL AND description IS NOT NULL AND created_at IS NOT NULL AND LENGTH(description) > 100 ORDER BY created_at DESC");
    if ($stmt) {
        $stmt->execute();
        $recentNewsRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Fetch recent news (limit to 5 for sidebar)
    $stmt = $conn->prepare("SELECT id, title FROM news ORDER BY created_at DESC LIMIT 5");
    if ($stmt) {
        $stmt->execute();
        $recentNewsSidebar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    // Log error but don't display it to users
    error_log("Database error: " . $e->getMessage());
}

function timeCalculate($created_at)
{
    if (empty($created_at)) {
        $created_at = date('Y-m-d H:i:s'); // fallback to now
    }

    // Try to parse the date using strtotime
    $createdTimestamp = strtotime($created_at);
    if (!$createdTimestamp) {
        return "Invalid date format";
    }

    // Set the time zone to Nepal
    date_default_timezone_set('Asia/Kathmandu');
    $currentTimestamp = time();

    $diff = $currentTimestamp - $createdTimestamp;

    if ($diff < 60) {
        return "just now";
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . " minute" . ($minutes > 1 ? "s" : "") . " ago";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . " day" . ($days > 1 ? "s" : "") . " ago";
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . " month" . ($months > 1 ? "s" : "") . " ago";
    } else {
        $years = floor($diff / 31536000);
        return $years . " year" . ($years > 1 ? "s" : "") . " ago";
    }
}

function limitWords($string, $word_limit) {
    $words = explode(' ', $string);
    if (count($words) > $word_limit) {
        return implode(' ', array_slice($words, 0, $word_limit));
    }
    return $string;
}

$searchQuery = isset($_POST['query']) ? trim($_POST['query']) : '';
?>

<div id="searchNotification" class="fixed left-5 top-5 bg-red-500 text-white px-6 py-4 rounded-lg shadow-lg transform -translate-x-full opacity-0 transition-all duration-300 ease-in-out z-50">
    Category not found. Showing search results instead.
</div>

<script>
function showSearchNotification() {
    const notification = document.getElementById('searchNotification');
    notification.classList.remove('-translate-x-full', 'opacity-0');
    notification.classList.add('translate-x-0', 'opacity-100');
    setTimeout(() => {
        notification.classList.remove('translate-x-0', 'opacity-100');
        notification.classList.add('-translate-x-full', 'opacity-0');
    }, 3000);
}
</script>

<?php
if (!empty($searchQuery)) {
    // Check if the search query matches a category name
    $stmt = $conn->prepare("SELECT id FROM categories WHERE LOWER(cat_name) = LOWER(?) LIMIT 1");
    $stmt->bind_param("s", $searchQuery);
    $stmt->execute();
    $catResult = $stmt->get_result();

    if ($catResult->num_rows > 0) {
        $cat = $catResult->fetch_assoc();
        // Redirect to the category page
        header("Location: categoryTemplate.php?id=" . $cat['id']);
        exit();
    } else {
        // If not a category, show notification and do a normal news search
        echo "<script>showSearchNotification();</script>";
        $stmt = $conn->prepare("SELECT * FROM news WHERE (title LIKE ? OR description LIKE ?) AND status='approved' ORDER BY created_at DESC");
        $likeQuery = '%' . $searchQuery . '%';
        $stmt->bind_param("ss", $likeQuery, $likeQuery);
        $stmt->execute();
        $searchResults = $stmt->get_result();

       if ($searchResults->num_rows > 0) {
            echo '<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 mt-4">';
            while ($item = $searchResults->fetch_assoc()) {
                ?>
                <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow duration-300 w-full max-w-xs mx-auto mb-4">
                    <a href="content.php?id=<?php echo $item['id'] ?>">
                        <div class="h-40 overflow-hidden rounded-t-lg bg-gray-100 flex items-center justify-center">
                            <?php if ($item['image']): ?>
                                <img src="Images/news/<?php echo htmlspecialchars($item['image']); ?>"
                                     alt="News Image"
                                     class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="text-gray-400 text-sm">No Image</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-4">
                            <h3 class="text-base font-semibold mb-2">
                                <?php echo htmlspecialchars($item['title']); ?>
                            </h3>
                            <p class="text-gray-600 text-xs mb-2">
                                Posted at: <span class="text-gray-400"><?php echo timeCalculate($item['created_at']); ?></span>
                            </p>
                            <p class="text-gray-700 text-sm">
                                <?php 
                                    // Remove HTML tags and limit words
                                    $description = strip_tags($item['description']);
                                    echo htmlspecialchars(limitWords($description, 20)) . '...';
                                ?>
                            </p>
                        </div>
                    </a>
                </div>
                <?php
            }
            echo '</div>';
        } else {
            // Removed the 'No results found for your search query.' message
        }
    }
} else {
    // ... your normal homepage code ...
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>News Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v5.10.0/css/all.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="bg-gray-100 ">

    
    <!-- navigation bar starts  -->
      <!-- Header -->
    <div class="bg-gray-300 rounded-lg shadow-md mx-auto mt-[-8px] mb-2">
        <header>
            <nav class="container mx-auto px-26 py-6 ">
    <section class=" top-0 left-0 right-0 w-full xl:block hidden z-50 ">
        <div class="">
            <ul class="flex lg:gap-8 md:gap-4 justify-center">
                <li>
                    <a href="index.php" class="text-xl font-medium text-white bg-blue-700 px-2.5 py-2 rounded-full">
                        <i class="fas fa-home"></i>
                    </a>
                </li>
                <?php
                    if(!empty($navRows)) {
                        foreach ($navRows as $row) {
                    ?>
                            <li>
                                <a href="categoryTemplate.php?id=<?php echo $row['id'] ?>" id="nav<?php echo $row['id'] ?>" class="text-xl hover:text-red-600 nav-btn font-medium">
                                    <?php echo htmlspecialchars($row['cat_name']) ?>
                                </a>
                            </li>
                    <?php
                        }
                    }
                    ?>
                <li>
                    <a href="contactUs.php" class="text-xl hover:text-red-600 nav-btn font-medium">
                        Contact Us
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'reporter'): ?>
                        <li><a href="reporter_dashboard.php" class="text-xl hover:text-red-600 nav-btn font-medium">Dashboard</a></li>
                        <li><a href="submit_news.php" class="text-xl hover:text-red-600 nav-btn font-medium">Submit News</a></li>
                    <?php elseif ($_SESSION['role'] === 'editor'): ?>
                        <li><a href="editor_dashboard.php" class="text-xl hover:text-red-600 nav-btn font-medium">Editor Dashboard</a></li>
                    <?php elseif ($_SESSION['role'] === 'admin'): ?>
                        <li><a href="admin_dashboard.php" class="text-xl hover:text-red-600 nav-btn font-medium">Admin Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="text-xl text-red-500 hover:text-red-600 nav-btn font-medium">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="text-xl hover:text-red-600 nav-btn font-medium">Login</a></li>
                <?php endif; ?>
                <li>
                    <form class="flex items-center" method="POST" action="index.php">
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg aria-hidden="true" class="w-5 h-5 text-gray-500 dark:text-gray-400"
                                    fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd"
                                        d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                                        clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <input type="text" id="search"
                                class=" border border-gray-900 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full pl-10 p-2.5 "
                                placeholder="Search" name="query" required>
                        </div>
                        <button type="submit"
                            class="p-2.5 ml-2 text-sm font-medium text-white bg-blue-700 rounded-lg border border-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <span class="sr-only">Search</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </section>
    <!-- navigation bar ends  -->
     
    </nav>
        </header>
    </div>
    
</body>
</html>