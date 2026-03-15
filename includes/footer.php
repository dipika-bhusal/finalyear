<?php
// Get the categories for Quick Links
require_once 'db_connect.php';
$footerCategories = [];
$stmt = $conn->prepare("SELECT * FROM categories LIMIT 8");
if ($stmt) {
    $stmt->execute();
    $footerCategories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

    <!-- navbar script  -->
    <script>
        let nav = document.getElementById("navMobile");
        let close = document.getElementById("mobclose");
        let open = document.getElementById("mobopen");
        if (nav) nav.style.marginLeft = "-120%";
        if (close) close.style.display = "none";

        function mobNav()
        {
            if (nav && close && open) {
                if (nav.style.marginLeft == "-120%") {
                    nav.style.marginLeft = "0";
                    close.style.display = "block";
                    open.style.display = "none";
                    nav.style.transition = "0.8s";
                    nav.style.backgroundColor = "#FCE9F1";
                } else {
                    close.style.display = "none";
                    nav.style.backgroundColor = "white";
                    open.style.display = "block";
                    nav.style.marginLeft = "-120%";
                    nav.style.transition = "0.8s";
                }
            }
        }
    </script>
    <!-- navbar script ends  -->

    <!-- footer section starts  -->
    <footer class="bg-gray-300 py-8 mt-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- About Us -->
                <div class="mb-4">
                    <h3 class="text-lg font-bold mb-3 text-gray-800">About Us</h3>
                    <p style="font-size:18px;" class="text-gray-600 leading-relaxed">
                        Your trusted source for the latest news, opinions, entertainment, sports, and technology updates.
                    </p>
                </div>

                <!-- Quick Links -->
                <div class="mb-4">
                    <h3 class="text-lg font-bold mb-3 text-gray-800">Quick Links</h3>
                    <ul class="grid grid-cols-2 gap-2">
                        <li><a href="index.php" style="font-size:16px;" class="text-blue-600 hover:text-blue-800">Home</a></li>
                        <?php foreach ($footerCategories as $category): ?>
                            <li>
                                <a href="categoryTemplate.php?id=<?php echo $category['id']; ?>" 
                                   style="font-size:18px;" class="text-blue-600 hover:text-blue-800">
                                    <?php echo htmlspecialchars($category['cat_name']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Contact Us -->
                <div class="mb-4">
                    <h3 class="text-lg font-bold mb-3 text-gray-800">Contact Us</h3>
                    <div style="font-size:18px;" class="text-gray-600">
                        <p class="mb-1">Nepal News Publication</p>
                        <p class="mb-1">Bharatpur-8, Chitwan</p>
                        <p class="mb-1">Contact: 9865241313</p>
                        <p class="mb-3">Email: info@nepalnews.com</p>
                        <div class="flex space-x-4">
                            <a href="#" class="text-blue-600 hover:text-blue-800"><i class="fab fa-facebook"></i></a>
                            <a href="#" class="text-blue-400 hover:text-blue-600"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-pink-600 hover:text-pink-800"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="text-red-600 hover:text-red-800"><i class="fab fa-youtube"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-6 pt-4 border-t border-gray-200">
                <p style="font-size:20px;" class="text-black-500">Powered by Anjali/Suchana</p>
            </div>
        </div>
    </footer>

    <!-- Toast Notification Script -->
    <script>
        <?php
            if (isset($_SESSION['alert'])) {
                $response = json_encode($_SESSION['alert']);
                echo "
                showToast($response);
                unsetSession();
                ";
            }
        ?>
        function showToast(response) {
            console.log(response.status);
            var toast = document.getElementById('toast');
            var toastStatus = document.getElementById('toastStatus');
            var toastTitle = document.getElementById('toastTitle');
            var toastMessage = document.getElementById('toastMessage');
            var toastProgressBar = document.getElementById('toastProgressBar');
            
            if(response.status == "success") {
                toastStatus.innerHTML = '<i class="fas fa-check"></i>';
                toastStatus.classList.add('success');
                toast.classList.add('success');
            } else {
                toastStatus.innerHTML = '<i class="fa fa-times"></i>';
                toastStatus.classList.add('error');
                toast.classList.add('error');
            }
            
            toastTitle.innerHTML = response.status;
            toastMessage.innerHTML = response.message;
            toast.classList.add('show');
            toastProgressBar.style.width = '100%';
            toastProgressBar.style.width = '0%';

            setTimeout(function() {
                toast.classList.remove('show');
            }, 3000);
        }

        function unsetSession() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'unset_session.php', true);
            xhr.send();
        }
    </script>
</body>
</html>
    
