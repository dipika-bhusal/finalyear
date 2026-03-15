<?php
session_start();

// Function to check if user is logged in
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

// Function to check specific role access
function checkRole($allowedRoles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: index.php');
        exit();
    }
}

// Function to check admin access
function checkAdmin() {
    checkLogin();
    checkRole(['admin']);
}

// Function to check editor access
function checkEditor() {
    checkLogin();
    checkRole(['editor', 'admin']);
}

// Function to check reporter access
function checkReporter() {
    checkLogin();
    checkRole(['reporter', 'editor', 'admin']);
}
?> 