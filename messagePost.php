<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $old_data = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'contact' => $_POST['contact'] ?? '',
        'address' => $_POST['address'] ?? '',
        'message' => $_POST['message'] ?? '',
    ];

    // Validation
    if (empty(trim($old_data['name']))) {
        $errors['name'] = "Name is required";
    } else if (!preg_match("/^[A-Z][a-zA-Z ]*$/", trim($old_data['name']))) {
        $errors['name'] = "Name must start with a capital letter and contain only letters and spaces";
    }
    if (empty(trim($old_data['email']))) {
        $errors['email'] = "Email is required";
    } else if (!filter_var($old_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format";
    }
    if (empty(trim($old_data['contact']))) {
        $errors['contact'] = "Contact number is required";
    } else if (!preg_match("/^9[0-9]{9}$/", trim($old_data['contact']))) {
        $errors['contact'] = "Contact number must be 10 digits long and start with 9";
    }
    if (empty(trim($old_data['address']))) {
        $errors['address'] = "Address is required";
    }
    if (empty(trim($old_data['message']))) {
        $errors['message'] = "Message is required";
    }

    // Store old data and errors in session
    $_SESSION['old_data'] = $old_data;

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['alert'] = ['status' => 'error', 'message' => "Please fix the errors in the form."];
        header("Location: contactUs.php");
        exit();
    } else {
        // Sanitize data
        $name = htmlspecialchars(trim($old_data['name']));
        $email = htmlspecialchars(trim($old_data['email']));
        $contact = htmlspecialchars(trim($old_data['contact']));
        $address = htmlspecialchars(trim($old_data['address']));
        $message = htmlspecialchars(trim($old_data['message']));

        // Insert into database
        // Insert into 'contact_us' table with columns: name, email, contact, address, message, created_at
        $stmt = $conn->prepare("INSERT INTO contact_us (name, email, contact, address, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        
        if ($stmt) {
            $stmt->bind_param("sssss", $name, $email, $contact, $address, $message);

            if ($stmt->execute()) {
                // Success
                unset($_SESSION['old_data']); // Clear old data on success
                $_SESSION['alert'] = ['status' => 'success', 'message' => "Your message has been sent successfully!"];
            } else {
                // Database error
                $_SESSION['alert'] = ['status' => 'error', 'message' => "Error sending message. Please try again."];
                error_log("Database error inserting contact message: " . $stmt->error);
            }
            $stmt->close();
        } else {
             // Prepare statement error
             $_SESSION['alert'] = ['status' => 'error', 'message' => "An internal error occurred. Please try again."];
             error_log("Database error preparing contact message insert: " . $conn->error);
        }

        // Redirect back to contact page
        header("Location: contactUs.php");
        exit();
    }
}
// If not a POST request, redirect away
header("Location: index.php");
exit();

?> 