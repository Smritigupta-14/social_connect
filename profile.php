<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'User.php';
require_once 'Post.php';

$user = new User();
$post = new Post();

$user_profile = $user->getUserProfile($_SESSION['user_id']);
$user_posts = $post->getUserPosts($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Network - Profile</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="profile-page">
    <div class="profile-wrapper">
        <header class="main-header">
            <h1>Social Network</h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </header>
        
        <div class="profile-layout">
            <!-- Left Sidebar - Profile Info -->
            <div class="profile-sidebar">
                <div class="profile-card">
                    <div class="profile-avatar-section">
                        <div class="profile-avatar" id="profileAvatar">
                            <img src="uploads/<?php echo $user_profile['profile_picture']; ?>" alt="Profile Picture" id="profileImage">
                        </div>
                        <div class="edit-icon" onclick="document.getElementById('profilePicUpload').click()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                            </svg>
                        </div>
                        <input type="file" id="profilePicUpload" accept="image/*" style="display: none;">
                    </div>
                    
                    <div class="profile-details">
                        <h3 class="profile-name editable" data-field="full_name">
                            <?php echo htmlspecialchars($user_profile['full_name']); ?>
                        </h3>
                        <p class="profile-email"><?php echo htmlspecialchars($user_profile['email']); ?></p>
                        <p class="profile-level editable" data-field="date_of_birth">
                            <?php echo date('M d, Y', strtotime($user_profile['date_of_birth'])); ?>
                        </p>
                        <button class="share-profile-btn">Share Profile</button>
                    </div>
                </div>
            </div>
            
            <!-- Main Content Area -->
            <div class="main-content">
                <!-- Add Post Section -->
                <div class="add-post-card">
                    <h3>Add Post</h3>
                    <form id="postForm">
                        <div class="post-input-area">
                            <textarea name="description" id="postDescription" placeholder="📝 Join our team and shape the future with us! We're hiring! 📝" required></textarea>
                            <div id="imagePreview" class="image-preview" style="display: none;">
                                <img id="previewImg" alt="Preview">
                                <button type="button" class="remove-image" onclick="removeImagePreview()">×</button>
                            </div>
                        </div>
                        <div class="post-actions">
                            <button type="submit" class="post-btn">Post</button>
                            <button type="button" class="add-image-btn" onclick="document.getElementById('postImage').click()">
                                📷 Add Image
                            </button>
                        </div>
                        <input type="file" id="postImage" accept="image/*" style="display: none;">
                    </form>
                </div>
                
                <!-- Posts Container -->
                <div class="posts-feed" id="postsContainer">
                    <?php foreach ($user_posts as $user_post): ?>
                        <div class="post-card" data-post-id="<?php echo $user_post['id']; ?>">
                            <div class="post-header">
                                <div class="post-user-info">
                                    <img src="uploads/<?php echo $user_profile['profile_picture']; ?>" alt="User Avatar" class="post-avatar">
                                    <div class="post-user-details">
                                        <span class="post-username"><?php echo htmlspecialchars($user_post['description']); ?></span>
                                        <span class="post-date">Posted on - <?php echo date('d M Y', strtotime($user_post['created_at'])); ?></span>
                                    </div>
                                </div>
                                <button class="delete-post-btn" onclick="deletePost(<?php echo $user_post['id']; ?>)">×</button>
                            </div>
                            
                            <div class="post-content">
                                
                                <?php if ($user_post['image']): ?>
                                    <div class="post-image-container">
                                        <img src="uploads/<?php echo $user_post['image']; ?>" alt="Post Image" class="post-image">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="post-engagement">
                                <button class="engagement-btn like-btn" onclick="likePost(<?php echo $user_post['id']; ?>, 'like')">
                                    👍 Like <span class="like-count"><?php echo $user_post['likes']; ?></span>
                                </button>
                                <button class="engagement-btn dislike-btn" onclick="likePost(<?php echo $user_post['id']; ?>, 'dislike')">
                                    👎 Dislike <span class="dislike-count"><?php echo $user_post['dislikes']; ?></span>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Post form submission with better error handling
            $('#postForm').on('submit', function(e) {
                e.preventDefault();
                
                var description = $('#postDescription').val().trim();
                if (description.length === 0) {
                    alert('Please enter a description for your post');
                    return;
                }
                
                var formData = new FormData();
                formData.append('action', 'create_post');
                formData.append('description', description);
                
                var fileInput = $('#postImage')[0];
                if (fileInput.files[0]) {
                    formData.append('image', fileInput.files[0]);
                }
                
                var submitBtn = $(this).find('.post-btn');
                var originalText = submitBtn.text();
                submitBtn.text('Posting...').prop('disabled', true);
                
                $.ajax({
                    url: 'ajax_handler.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        // Check if response is valid JSON
                        var result;
                        try {
                            result = typeof response === 'string' ? JSON.parse(response) : response;
                        } catch (e) {
                            console.error('Server returned invalid JSON:', response);
                            // If changes are working in backend, just reload the page
                            location.reload();
                            return;
                        }
                        
                        if (result.success) {
                            // Clear form
                            $('#postDescription').val('');
                            $('#postImage').val('');
                            removeImagePreview();
                            
                            // Add new post or reload page
                            if (result.post_id) {
                                addNewPostToFeed({
                                    id: result.post_id,
                                    description: description,
                                    image: result.image || null,
                                    created_at: new Date().toISOString(),
                                    likes: 0,
                                    dislikes: 0
                                });
                            } else {
                                // Fallback: reload page if post_id is missing
                                location.reload();
                            }
                        } else {
                            alert('Error: ' + (result.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error:', error);
                        console.log('Response Text:', xhr.responseText);
                        // If changes are working in backend, just reload
                        if (confirm('There was a connection error, but your post may have been saved. Reload page to see updates?')) {
                            location.reload();
                        }
                    },
                    complete: function() {
                        submitBtn.text(originalText).prop('disabled', false);
                    }
                });
            });
            
            // Image preview functionality
            $('#postImage').on('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#previewImg').attr('src', e.target.result);
                        $('#imagePreview').show();
                    };
                    reader.readAsDataURL(file);
                }
            });
            
            // Profile picture upload with fallback reload
            $('#profilePicUpload').on('change', function() {
                if (this.files[0]) {
                    var formData = new FormData();
                    formData.append('action', 'update_profile_pic');
                    formData.append('profile_picture', this.files[0]);
                    
                    $.ajax({
                        url: 'ajax_handler.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            var result;
                            try {
                                result = typeof response === 'string' ? JSON.parse(response) : response;
                            } catch (e) {
                                console.error('Profile pic - Invalid JSON:', response);
                                location.reload();
                                return;
                            }
                            
                            if (result.success && result.filename) {
                                // Update profile image in real-time
                                var newImageUrl = 'uploads/' + result.filename + '?t=' + Date.now();
                                $('#profileImage').attr('src', newImageUrl);
                                $('.post-avatar').attr('src', newImageUrl);
                            } else {
                                // Fallback: reload page
                                location.reload();
                            }
                        },
                        error: function() {
                            if (confirm('Profile picture upload may have worked. Reload page to see changes?')) {
                                location.reload();
                            }
                        }
                    });
                }
            });
            
            // Editable profile fields with fallback reload
            $('.editable').on('click', function() {
                var $this = $(this);
                var field = $this.data('field');
                var currentValue = $this.text().trim();
                
                if ($this.find('input').length > 0) return; // Already editing
                
                var inputType = field === 'date_of_birth' ? 'date' : 'text';
                var inputValue = currentValue;
                
                if (field === 'date_of_birth') {
                    // Convert display format to input format
                    var date = new Date(currentValue);
                    inputValue = date.toISOString().split('T')[0];
                }
                
                var $input = $('<input type="' + inputType + '" class="edit-input" value="' + inputValue + '">');
                
                $this.html($input);
                $input.focus().select();
                
                $input.on('blur keypress', function(e) {
                    if (e.type === 'keypress' && e.which !== 13) return;
                    
                    var newValue = $input.val().trim();
                    if (newValue && newValue !== inputValue) {
                        updateProfileField(field, newValue, $this, currentValue);
                    } else {
                        $this.text(currentValue);
                    }
                });
            });
        });

        // Function to add new post to feed immediately
        function addNewPostToFeed(postData) {
            var userName = $('.profile-name').text().trim();
            var userAvatar = $('#profileImage').attr('src');
            
            var imageHtml = '';
            if (postData.image) {
                imageHtml = `
                    <div class="post-image-container">
                        <img src="uploads/${postData.image}" alt="Post Image" class="post-image">
                    </div>
                `;
            }
            
            var postHtml = `
                <div class="post-card" data-post-id="${postData.id}" style="display: none;">
                    <div class="post-header">
                        <div class="post-user-info">
                            <img src="${userAvatar}" alt="User Avatar" class="post-avatar">
                            <div class="post-user-details">
                                <span class="post-username">${escapeHtml(postData.description)}</span>
                                <span class="post-date">Posted on - ${formatDate(new Date())}</span>
                            </div>
                        </div>
                        <button class="delete-post-btn" onclick="deletePost(${postData.id})">×</button>
                    </div>
                    <div class="post-content">
                        ${imageHtml}
                    </div>
                    <div class="post-engagement">
                        <button class="engagement-btn like-btn" onclick="likePost(${postData.id}, 'like')">
                            👍 Like <span class="like-count">0</span>
                        </button>
                        <button class="engagement-btn dislike-btn" onclick="likePost(${postData.id}, 'dislike')">
                            👎 Dislike <span class="dislike-count">0</span>
                        </button>
                    </div>
                </div>
            `;
            
            $('#postsContainer').prepend(postHtml);
            $(`[data-post-id="${postData.id}"]`).slideDown(300);
        }

        // Remove image preview
        function removeImagePreview() {
            $('#imagePreview').hide();
            $('#postImage').val('');
        }

        // Like/Dislike with fallback reload
        function likePost(postId, likeType) {
            $.ajax({
                url: 'ajax_handler.php',
                type: 'POST',
                data: {
                    action: 'like_post',
                    post_id: postId,
                    like_type: likeType
                },
                success: function(response) {
                    var result;
                    try {
                        result = typeof response === 'string' ? JSON.parse(response) : response;
                    } catch (e) {
                        console.error('Like - Invalid JSON:', response);
                        location.reload();
                        return;
                    }
                    
                    if (result.success) {
                        // Update counts in real-time
                        var post = $('[data-post-id="' + postId + '"]');
                        post.find('.like-count').text(result.likes);
                        post.find('.dislike-count').text(result.dislikes);
                        
                        // Visual feedback
                        var $btn = post.find('.' + likeType + '-btn');
                        $btn.addClass('active').siblings('.engagement-btn').removeClass('active');
                        
                        setTimeout(function() {
                            $btn.removeClass('active');
                        }, 200);
                    } else {
                        location.reload();
                    }
                },
                error: function() {
                    location.reload();
                }
            });
        }

        // Delete post with fallback reload
        function deletePost(postId) {
            if (confirm('Are you sure you want to delete this post?')) {
                $.ajax({
                    url: 'ajax_handler.php',
                    type: 'POST',
                    data: {
                        action: 'delete_post',
                        post_id: postId
                    },
                    success: function(response) {
                        var result;
                        try {
                            result = typeof response === 'string' ? JSON.parse(response) : response;
                        } catch (e) {
                            console.error('Delete - Invalid JSON:', response);
                            location.reload();
                            return;
                        }
                        
                        if (result.success) {
                            // Remove post from DOM with animation
                            $('[data-post-id="' + postId + '"]').slideUp(300, function() {
                                $(this).remove();
                            });
                        } else {
                            location.reload();
                        }
                    },
                    error: function() {
                        location.reload();
                    }
                });
            }
        }

        // Update profile field with fallback reload
        function updateProfileField(field, value, $element, oldValue) {
            $.ajax({
                url: 'ajax_handler.php',
                type: 'POST',
                data: {
                    action: 'update_profile',
                    [field]: value
                },
                success: function(response) {
                    var result;
                    try {
                        result = typeof response === 'string' ? JSON.parse(response) : response;
                    } catch (e) {
                        console.error('Profile update - Invalid JSON:', response);
                        location.reload();
                        return;
                    }
                    
                    if (result.success) {
                        var displayValue = value;
                        if (field === 'date_of_birth') {
                            var date = new Date(value);
                            displayValue = date.toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'short',
                                day: '2-digit'
                            });
                        }
                        $element.text(displayValue);
                        
                        // Update session name if name was changed
                        // if (field === 'full_name') {
                        //     $('.post-username').text(value);
                        // }
                    } else {
                        $element.text(oldValue);
                        location.reload();
                    }
                },
                error: function() {
                    $element.text(oldValue);
                    location.reload();
                }
            });
        }

        // Utility functions
        function formatDate(date) {
            return date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
        }

        function escapeHtml(text) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    </script>
</body>
</html>
