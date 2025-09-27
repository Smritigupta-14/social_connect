<?php
require_once 'User.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = new User();
    $result = $user->login($_POST['email'], $_POST['password']);
    
    if ($result['success']) {
        echo json_encode(['success' => true, 'redirect' => 'profile.php']);
    } else {
        echo json_encode($result);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Network Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <h1 class="page-title">Social Network Login</h1>
        
        <div class="login-card">
            <!-- Error/Success Message Container -->
            <div id="messageContainer"></div>
            
            <form id="loginForm">
                <!-- Email Address -->
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="email" required>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" id="password" required>
                </div>

                <!-- Login Button -->
                <button type="submit" class="login-button">Login</button>
            </form>
            
            <p class="signup-link">Don't have account? <a href="signup.php">Create Account</a></p>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="script.js"></script>
</body>
</html>
