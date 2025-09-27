<?php
require_once 'User.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = new User();
    
    $profile_picture = 'default-avatar.jpg';
    
    // Handle file upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['profile_picture']['type'];
        $file_size = $_FILES['profile_picture']['size'];
        
        if (in_array($file_type, $allowed_types) && $file_size <= $max_size) {
            $upload_dir = 'uploads/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (!is_writable($upload_dir)) {
                chmod($upload_dir, 0777);
            }
            
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $profile_picture = 'profile_' . time() . '_' . uniqid() . '.' . $file_extension;
            
            $upload_path = $upload_dir . $profile_picture;
            
            if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                $profile_picture = 'default-avatar.jpg';
            }
        } else {
            $result = [
                'success' => false, 
                'message' => 'Invalid image file. Please upload JPG, PNG, or GIF under 5MB.'
            ];
            echo json_encode($result);
            exit;
        }
    }
    
    $result = $user->register(
        $_POST['full_name'],
        $_POST['email'],
        $_POST['password'],
        $_POST['date_of_birth'],
        $profile_picture
    );
    
    echo json_encode($result);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Social Network</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="signup-container">

        <h1 class="signup-title">Join Social Network</h1>

        <div class="signup-card">
            
            <form id="signupForm" enctype="multipart/form-data">
                <!-- Profile Picture Upload -->
                <div class="profile-upload-section">
                    <div class="profile-avatar" id="profileAvatar">
                        <svg width="60" height="60" viewBox="0 0 60 60" fill="none">
                            <circle cx="30" cy="30" r="30" fill="#E5E7EB"/>
                            <circle cx="30" cy="23" r="8" fill="#9CA3AF"/>
                            <path d="M12 48c0-10 8-18 18-18s18 8 18 18" fill="#9CA3AF"/>
                        </svg>
                        <img id="avatarPreview" style="display: none;" />
                    </div>
                    <button type="button" class="upload-btn" onclick="document.getElementById('profile_picture').click()">
                        Upload Profile Pic
                    </button>
                    <input type="file" name="profile_picture" id="profile_picture" accept="image/*" style="display: none;">
                </div>

                <!-- Full Name -->
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="full_name" placeholder="John Doe" required>
                </div>

                <!-- Date of Birth -->
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" placeholder="dd/mm/yyyy" required>
                </div>

                <!-- Email Address -->
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="email" required>
                </div>

                <!-- Password Row -->
                <div class="password-row">
                    <div class="form-group half-width">
                        <label>Password</label>
                        <input type="password" name="password" id="password" required>
                    </div>
                    <div class="form-group half-width">
                        <label>Re - Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                </div>
                 
                <div class="password-hint">
                    Use A-Z, a-z, 0-9, !@#$%^&* in password
                </div>

                <!-- Submit Button -->
                <button type="submit" class="signup-button">Sign Up</button>
            </form>

            <p class="signup-link">Own a account? <a href="login.php">Login</a></p>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="script.js"></script>
</body>
</html>
