<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    // Get database connection
    $database = new DatabaseConfig();
    $connResult = $database->getConnection();
    
    if (!$connResult['status']) {
        throw new Exception('Database connection failed: ' . $connResult['message']);
    }
    
    $conn = $connResult['connection'];

    // Validate required parameters
    if (!isset($_POST['ip_hash']) || !isset($_POST['content_id'])) {
        throw new Exception('Missing required parameters');
    }

    $ip_hash = $_POST['ip_hash'];
    $content_id = (int)$_POST['content_id'];
    $reaction = isset($_POST['reaction']) ? $_POST['reaction'] : null;
    $mood = isset($_POST['mood']) ? $_POST['mood'] : null;

    // Get user ID
    $user_id = getUserId($conn, $ip_hash);
    if (!$user_id) {
        throw new Exception('User not found');
    }

    // Handle different tracking actions
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'log_view':
                logContentView($conn, $user_id, $content_id, $mood);
                $response['message'] = 'Content view logged successfully';
                break;
                
            case 'log_reaction':
                if (!$reaction) {
                    throw new Exception('Reaction type required');
                }
                logReaction($conn, $user_id, $content_id, $reaction);
                updateContentPopularity($conn, $content_id, $reaction);
                $response['message'] = 'Reaction logged successfully';
                break;
                
            case 'update_preferences':
                if (!$mood) {
                    throw new Exception('Mood required for preference update');
                }
                updateUserPreferences($conn, $user_id, $mood, $content_id);
                $response['message'] = 'Preferences updated successfully';
                break;
                
            case 'get_user_stats':
                $stats = getUserStats($conn, $user_id);
                $response['data'] = $stats;
                $response['message'] = 'User stats retrieved';
                break;
                
            default:
                throw new Exception('Invalid action specified');
        }
    } else {
        // Default action - log view
        logContentView($conn, $user_id, $content_id, $mood);
        $response['message'] = 'Content view logged successfully';
    }

    $response['success'] = true;

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("user_tracking.php Error: " . $e->getMessage());
} finally {
    if (isset($database)) {
        $database->closeConnection();
    }
}

echo json_encode($response);

// Helper functions

function getUserId($conn, $ip_hash) {
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE ip_hash = ?");
    $stmt->execute([$ip_hash]);
    $result = $stmt->fetch();
    return $result ? $result['user_id'] : null;
}

function logContentView($conn, $user_id, $content_id, $mood = null) {
    // Check if log already exists for this view
    $stmt = $conn->prepare("
        SELECT log_id FROM user_logs 
        WHERE user_id = ? AND content_id = ? 
        ORDER BY view_date DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id, $content_id]);
    $existing_log = $stmt->fetch();

    if (!$existing_log) {
        // Insert new log entry
        $stmt = $conn->prepare("
            INSERT INTO user_logs (user_id, content_id, mood_input) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $content_id, $mood]);
    }
}

function logReaction($conn, $user_id, $content_id, $reaction) {
    // Update most recent log entry for this content
    $stmt = $conn->prepare("
        UPDATE user_logs 
        SET reaction = ? 
        WHERE log_id = (
            SELECT log_id FROM (
                SELECT log_id FROM user_logs 
                WHERE user_id = ? AND content_id = ? 
                ORDER BY view_date DESC 
                LIMIT 1
            ) AS temp
        )
    ");
    $stmt->execute([$reaction, $user_id, $content_id]);
}

function updateContentPopularity($conn, $content_id, $reaction) {
    $score_change = ($reaction == 'like') ? 2 : (($reaction == 'dislike') ? -1 : 0);
    
    if ($score_change != 0) {
        $stmt = $conn->prepare("
            UPDATE content 
            SET popularity_score = popularity_score + ? 
            WHERE content_id = ?
        ");
        $stmt->execute([$score_change, $content_id]);
    }
}

function updateUserPreferences($conn, $user_id, $mood, $content_id) {
    // Update mood preference
    $stmt = $conn->prepare("
        UPDATE users 
        SET mood_preference = ? 
        WHERE user_id = ?
    ");
    $stmt->execute([$mood, $user_id]);

    // Update favorite category based on this content's category
    $stmt = $conn->prepare("
        UPDATE users u
        JOIN content c ON c.content_id = ?
        SET u.favorite_category_id = c.category_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$content_id, $user_id]);
}

function getUserStats($conn, $user_id) {
    // Basic user stats
    $stmt = $conn->prepare("
        SELECT 
            streak_count,
            (SELECT COUNT(*) FROM user_logs WHERE user_id = ?) AS total_views,
            (SELECT COUNT(*) FROM user_logs WHERE user_id = ? AND reaction = 'like') AS total_likes,
            (SELECT name FROM categories WHERE category_id = (SELECT favorite_category_id FROM users WHERE user_id = ?)) AS favorite_category
        FROM users
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $stats = $stmt->fetch();

    // Most viewed categories
    $stmt = $conn->prepare("
        SELECT c.name, COUNT(*) AS view_count 
        FROM user_logs ul
        JOIN content ct ON ul.content_id = ct.content_id
        JOIN categories c ON ct.category_id = c.category_id
        WHERE ul.user_id = ?
        GROUP BY c.name
        ORDER BY view_count DESC
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $stats['top_categories'] = $stmt->fetchAll();

    return $stats;
}
?>