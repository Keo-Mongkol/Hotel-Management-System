<?php
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $allowed_roles = ['Receptionist', 'Cashier', 'Manager', 'Admin'];
    if (empty($full_name) || empty($username) || empty($email) || empty($role) || empty($password)) {
        redirect('register.php?error=required');
    }

    if (!in_array($role, $allowed_roles, true)) {
        redirect('register.php?error=general');
    }
    
    if ($password !== $confirm_password) {
        redirect('register.php?error=match');
    }
    
    if (strlen($password) < 6) {
        redirect('register.php?error=password');
    }
    
    // Check if username exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        redirect('register.php?error=username');
    }
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        redirect('register.php?error=email');
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // All self-registrations require admin approval; admin-created users are active immediately
    $status = isAdmin() ? 'active' : 'pending';
    $created_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    // Insert user
    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, full_name, email, phone, address, role, status, created_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$username, $hashed_password, $full_name, $email, $phone, $address, $role, $status, $created_by])) {
        if ($created_by) {
            logActivity($created_by, 'User Registration', "Registered new user: $username ($role)");
        }
        
        if ($status === 'pending') {
            redirect('login.php?msg=pending');
        } else {
            redirect('modules/users.php?msg=approved');
        }
    } else {
        redirect('register.php?error=general');
    }
} else {
    redirect('register.php');
}
?>