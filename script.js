$(document).ready(function() {
    // Signup form submission
    $('#signupForm').on('submit', function(e) {
        e.preventDefault();
        
        // Client-side validation
        var password = $('#password').val();
        var confirmPassword = $('#confirm_password').val();
        var fullName = $('#full_name').val().trim();
        var email = $('#email').val().trim();
        var dob = $('#date_of_birth').val();
        
        // Remove any existing messages
        $('.error-message, .success-message').remove();
        
        // Validation checks
        if (fullName.length < 2) {
            showMessage('error', 'Full name must be at least 2 characters long');
            return;
        }
        
        if (password !== confirmPassword) {
            showMessage('error', 'Passwords do not match');
            return;
        }
        
        if (password.length < 8) {
            showMessage('error', 'Password must be at least 8 characters long');
            return;
        }
        
        // Check password complexity
        var passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]/;
        if (!passwordRegex.test(password)) {
            showMessage('error', 'Password must contain uppercase, lowercase, number, and special character');
            return;
        }
        
        var formData = new FormData(this);
        
        // Show loading state
        var submitBtn = $(this).find('button[type="submit"]');
        var originalText = submitBtn.text();
        submitBtn.text('Signing Up...').prop('disabled', true);
        
        $.ajax({
            url: 'signup.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    showMessage('success', result.message);
                    setTimeout(function() {
                        window.location.href = 'login.php';
                    }, 2000);
                } else {
                    showMessage('error', result.message);
                }
            },
            error: function() {
                showMessage('error', 'Something went wrong. Please try again.');
            },
            complete: function() {
                submitBtn.text(originalText).prop('disabled', false);
            }
        });
    });
    
    // Login form submission with proper error handling
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        
        // Clear any existing messages
        $('#messageContainer').empty();
        
        var email = $('#email').val().trim();
        var password = $('#password').val().trim();
        
        // Client-side validation
        if (!email || !password) {
            showLoginMessage('error', 'Please fill in all fields');
            return;
        }
        
        if (!isValidEmail(email)) {
            showLoginMessage('error', 'Please enter a valid email address');
            return;
        }
        
        var submitBtn = $(this).find('.login-button');
        var originalText = submitBtn.text();
        submitBtn.text('Logging in...').prop('disabled', true);
        
        $.ajax({
            url: 'login.php',
            type: 'POST',
            data: {
                email: email,
                password: password
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showLoginMessage('success', 'Login successful! Redirecting...');
                    setTimeout(function() {
                        window.location.href = response.redirect || 'profile.php';
                    }, 1500);
                } else {
                    showLoginMessage('error', response.message || 'Login failed');
                    // Clear password field on error
                    $('#password').val('').focus();
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX Error:', error);
                console.log('Response:', xhr.responseText);
                showLoginMessage('error', 'Connection error. Please try again.');
            },
            complete: function() {
                submitBtn.text(originalText).prop('disabled', false);
            }
        });
    });
    
    // Post form submission with real-time update and debug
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
                console.log('Raw response:', response); // DEBUG
                
                try {
                    var result = JSON.parse(response);
                    console.log('Parsed result:', result); // DEBUG
                    
                    if (result.success) {
                        // Clear form
                        $('#postDescription').val('');
                        $('#postImage').val('');
                        removeImagePreview();
                        
                        console.log('Adding new post with ID:', result.post_id); // DEBUG
                        
                        // Add new post to the top of the feed immediately
                        addNewPostToFeed({
                            id: result.post_id,
                            description: description,
                            image: result.image || null,
                            created_at: new Date().toISOString(),
                            likes: 0,
                            dislikes: 0
                        });
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (e) {
                    console.error('JSON Parse Error:', e);
                    console.log('Response was:', response);
                    alert('Server response error');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                console.log('Status:', status);
                console.log('Response Text:', xhr.responseText);
                alert('Connection error. Please try again.');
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
    
    // Profile picture preview
    $('#profile_picture').on('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#avatarPreview').attr('src', e.target.result).show();
                $('#profileAvatar svg').hide();
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Profile picture upload with real-time update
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
                    console.log('Profile pic response:', response); // DEBUG
                    
                    try {
                        var result = JSON.parse(response);
                        if (result.success) {
                            // Update profile image in real-time
                            var newImageUrl = 'uploads/' + result.filename + '?t=' + Date.now();
                            $('#profileImage').attr('src', newImageUrl);
                            $('.post-avatar').attr('src', newImageUrl);
                        } else {
                            alert('Error: ' + result.message);
                        }
                    } catch (e) {
                        console.error('Profile pic JSON Parse Error:', e);
                        alert('Server response error');
                    }
                },
                error: function() {
                    alert('Failed to update profile picture.');
                }
            });
        }
    });
    
    // Editable profile fields with real-time update
    $('.editable').on('click', function() {
        var $this = $(this);
        var field = $this.data('field');
        var currentValue = $this.text().trim();
        
        if ($this.find('input').length > 0) return; // Already editing
        
        var inputType = field === 'date_of_birth' ? 'date' : 'text';
        var inputValue = currentValue;
        
        if (field === 'date_of_birth') {
            // Convert display format to input format
            inputValue = convertDateForInput(currentValue);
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
                        <span class="post-username">${userName}</span>
                        <span class="post-date">Posted on - ${formatDate(new Date())}</span>
                    </div>
                </div>
                <button class="delete-post-btn" onclick="deletePost(${postData.id})">×</button>
            </div>
            <div class="post-content">
                <p class="post-description">${escapeHtml(postData.description)}</p>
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

// Like/Dislike with real-time update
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
            console.log('Like response:', response); // DEBUG
            
            try {
                var result = JSON.parse(response);
                if (result.success) {
                    // Update counts in real-time
                    var post = $('[data-post-id="' + postId + '"]');
                    post.find('.like-count').text(result.likes);
                    post.find('.dislike-count').text(result.dislikes);
                    
                    // Visual feedback
                    var $btn = post.find('.' + likeType + '-btn');
                    $btn.addClass('active').siblings('.engagement-btn').removeClass('active');
                    
                    // Remove active class after animation
                    setTimeout(function() {
                        $btn.removeClass('active');
                    }, 200);
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (e) {
                console.error('Like JSON Parse Error:', e);
                alert('Server response error');
            }
        },
        error: function() {
            alert('Something went wrong. Please try again.');
        }
    });
}

// Delete post with real-time update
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
                console.log('Delete response:', response); // DEBUG
                
                try {
                    var result = JSON.parse(response);
                    if (result.success) {
                        // Remove post from DOM with animation
                        $('[data-post-id="' + postId + '"]').slideUp(300, function() {
                            $(this).remove();
                        });
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (e) {
                    console.error('Delete JSON Parse Error:', e);
                    alert('Server response error');
                }
            },
            error: function() {
                alert('Something went wrong. Please try again.');
            }
        });
    }
}

// Update profile field with real-time update
function updateProfileField(field, value, $element, oldValue) {
    $.ajax({
        url: 'ajax_handler.php',
        type: 'POST',
        data: {
            action: 'update_profile',
            [field]: value
        },
        success: function(response) {
            console.log('Profile update response:', response); // DEBUG
            
            try {
                var result = JSON.parse(response);
                if (result.success) {
                    var displayValue = value;
                    if (field === 'date_of_birth') {
                        displayValue = formatDateForDisplay(value);
                    }
                    $element.text(displayValue);
                    
                    // Update session name if name was changed
                    if (field === 'full_name') {
                        $('.post-username').text(value);
                    }
                } else {
                    alert('Error: ' + result.message);
                    $element.text(oldValue);
                }
            } catch (e) {
                console.error('Profile update JSON Parse Error:', e);
                $element.text(oldValue);
            }
        },
        error: function() {
            alert('Failed to update profile.');
            $element.text(oldValue);
        }
    });
}

// Test AJAX connection
function testAjax() {
    $.ajax({
        url: 'ajax_handler.php',
        type: 'POST',
        data: { action: 'test' },
        success: function(response) {
            console.log('Test response:', response);
        },
        error: function(xhr, status, error) {
            console.log('Test failed:', error);
        }
    });
}

// Function to show login messages
function showLoginMessage(type, message) {
    var messageClass = type === 'error' ? 'error-message' : 'success-message';
    var messageHtml = '<div class="' + messageClass + '">' + message + '</div>';
    
    $('#messageContainer').html(messageHtml);
    
    // Auto-hide message after 5 seconds
    setTimeout(function() {
        $('#messageContainer').empty();
    }, 5000);
}

// Utility functions
function showMessage(type, message) {
    var messageClass = type === 'error' ? 'error-message' : 'success-message';
    var messageHtml = '<div class="' + messageClass + '">' + message + '</div>';
    
    $('.form-container, .signup-card').prepend(messageHtml);
    
    setTimeout(function() {
        $('.' + messageClass).fadeOut(300, function() {
            $(this).remove();
        });
    }, 5000);
}

function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function convertDateForInput(displayDate) {
    // Convert "Jan 01, 2000" to "2000-01-01"
    var date = new Date(displayDate);
    return date.toISOString().split('T')[0];
}

function formatDateForDisplay(inputDate) {
    // Convert "2000-01-01" to "Jan 01, 2000"
    var date = new Date(inputDate);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: '2-digit'
    });
}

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
