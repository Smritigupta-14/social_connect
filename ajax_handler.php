<?php
session_start();
require_once 'User.php';
require_once 'Post.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user = new User();
$post = new Post();
$response = ['success' => false, 'message' => 'Invalid action'];

if (isset($_POST['action'])) {
    switch($_POST['action']) {
        case 'create_post':
            $image = null;
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (in_array($_FILES['image']['type'], $allowed_types) && 
                    $_FILES['image']['size'] <= $max_size) {
                    
                    $upload_dir = 'uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $image = 'post_' . time() . '_' . uniqid() . '.' . $file_extension;
                    
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image)) {
                        $image = null;
                    }
                } else {
                    $response = ['success' => false, 'message' => 'Invalid image file or size too large'];
                    break;
                }
            }
            
            $result = $post->createPost($_SESSION['user_id'], $_POST['description'], $image);
            
            if ($result['success']) {
                $response = [
                    'success' => true, 
                    'post_id' => $result['post_id'],
                    'image' => $image,
                    'message' => 'Post created successfully'
                ];
            } else {
                $response = $result;
            }
            break;
            
        case 'like_post':
            if (isset($_POST['post_id']) && isset($_POST['like_type'])) {
                $success = $post->likePost($_POST['post_id'], $_SESSION['user_id'], $_POST['like_type']);
                
                if ($success) {
                    $counts = $post->getLikeCounts($_POST['post_id']);
                    $response = [
                        'success' => true,
                        'likes' => $counts['likes'],
                        'dislikes' => $counts['dislikes']
                    ];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to update like'];
                }
            }
            break;
            
        case 'delete_post':
            if (isset($_POST['post_id'])) {
                $success = $post->deletePost($_POST['post_id'], $_SESSION['user_id']);
                $response = ['success' => $success];
                
                if (!$success) {
                    $response['message'] = 'Failed to delete post';
                }
            }
            break;
            
        case 'update_profile_pic':
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (in_array($_FILES['profile_picture']['type'], $allowed_types) && 
                    $_FILES['profile_picture']['size'] <= $max_size) {
                    
                    $upload_dir = 'uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                    $profile_picture = 'profile_' . time() . '_' . uniqid() . '.' . $file_extension;
                    
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_dir . $profile_picture)) {
                        // Get current user data
                        $current_profile = $user->getUserProfile($_SESSION['user_id']);
                        
                        // Update profile picture
                        $success = $user->updateProfilePicture($_SESSION['user_id'], $profile_picture);
                        
                        if ($success) {
                            // Delete old profile picture if not default
                            if ($current_profile['profile_picture'] !== 'default-avatar.jpg' && 
                                file_exists($upload_dir . $current_profile['profile_picture'])) {
                                unlink($upload_dir . $current_profile['profile_picture']);
                            }
                            
                            $response = [
                                'success' => true, 
                                'filename' => $profile_picture,
                                'message' => 'Profile picture updated'
                            ];
                        } else {
                            $response = ['success' => false, 'message' => 'Failed to update profile picture'];
                        }
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to upload file'];
                    }
                } else {
                    $response = ['success' => false, 'message' => 'Invalid file type or size too large'];
                }
            }
            break;
            
        case 'update_profile':
            // Handle single field updates
            if (isset($_POST['full_name'])) {
                // Get current profile data
                $current_profile = $user->getUserProfile($_SESSION['user_id']);
                $success = $user->updateProfile($_SESSION['user_id'], $_POST['full_name'], $current_profile['date_of_birth']);
                
                if ($success) {
                    $_SESSION['user_name'] = $_POST['full_name'];
                    $response = ['success' => true, 'message' => 'Name updated successfully'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to update name'];
                }
            } elseif (isset($_POST['date_of_birth'])) {
                // Get current profile data
                $current_profile = $user->getUserProfile($_SESSION['user_id']);
                $success = $user->updateProfile($_SESSION['user_id'], $current_profile['full_name'], $_POST['date_of_birth']);
                
                if ($success) {
                    $response = ['success' => true, 'message' => 'Date of birth updated successfully'];
                } else {
                    $response = ['success' => false, 'message' => 'Failed to update date of birth'];
                }
            }
            break;
            
        case 'test':
            $response = ['success' => true, 'message' => 'AJAX is working'];
            break;
    }
}

echo json_encode($response);
?>
