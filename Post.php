<?php
require_once 'config.php';

class Post {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function createPost($user_id, $description, $image = null) {
        if (empty($description)) {
            return ['success' => false, 'message' => 'Description is required'];
        }

        $stmt = $this->conn->prepare("INSERT INTO posts (user_id, description, image) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $description, $image);
        
        if ($stmt->execute()) {
            return ['success' => true, 'post_id' => $this->conn->insert_id];
        }
        return ['success' => false, 'message' => 'Failed to create post'];
    }

    public function getUserPosts($user_id) {
        $stmt = $this->conn->prepare("
            SELECT p.*, 
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND like_type = 'like') as likes,
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id AND like_type = 'dislike') as dislikes
            FROM posts p 
            WHERE p.user_id = ? 
            ORDER BY p.created_at DESC
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function deletePost($post_id, $user_id) {
        // First get the post to delete associated image
        $stmt = $this->conn->prepare("SELECT image FROM posts WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $post_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $post = $result->fetch_assoc();
            
            // Delete the post
            $stmt = $this->conn->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $post_id, $user_id);
            
            if ($stmt->execute()) {
                // Delete associated image file if exists
                if ($post['image'] && file_exists('uploads/' . $post['image'])) {
                    unlink('uploads/' . $post['image']);
                }
                return true;
            }
        }
        return false;
    }

    public function likePost($post_id, $user_id, $like_type) {
        // Remove existing like/dislike from same user
        $stmt = $this->conn->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $post_id, $user_id);
        $stmt->execute();

        // Add new like/dislike
        $stmt = $this->conn->prepare("INSERT INTO post_likes (post_id, user_id, like_type) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $post_id, $user_id, $like_type);
        return $stmt->execute();
    }

    public function getLikeCounts($post_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                SUM(CASE WHEN like_type = 'like' THEN 1 ELSE 0 END) as likes,
                SUM(CASE WHEN like_type = 'dislike' THEN 1 ELSE 0 END) as dislikes
            FROM post_likes WHERE post_id = ?
        ");
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        return [
            'likes' => $result['likes'] ?? 0,
            'dislikes' => $result['dislikes'] ?? 0
        ];
    }

    public function updatePost($post_id, $user_id, $description) {
        $stmt = $this->conn->prepare("UPDATE posts SET description = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $description, $post_id, $user_id);
        return $stmt->execute();
    }
}
?>
