<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'content' => null
];

try {
    // Get database connection
    $database = new DatabaseConfig();
    $connResult = $database->getConnection();
    
    if (!$connResult['status']) {
        throw new Exception('Database connection failed: ' . $connResult['message']);
    }
    
    $conn = $connResult['connection'];

    // Get parameters from request
    $mood = isset($_GET['mood']) ? $_GET['mood'] : null;
    $ip_hash = isset($_GET['ip_hash']) ? $_GET['ip_hash'] : null;
    
    if (!$ip_hash) {
        throw new Exception('User identification required');
    }

    // Get or create user record
    $user = getUser($conn, $ip_hash);
    
    // Determine content selection strategy
    if ($mood) {
        // Update user's mood preference if provided
        updateUserMood($conn, $user['user_id'], $mood);
        $content = getMoodBasedContent($conn, $mood, $user['user_id']);
    } elseif ($user['mood_preference']) {
        // Use stored preference if no mood provided
        $content = getMoodBasedContent($conn, $user['mood_preference'], $user['user_id']);
    } else {
        // Fallback to random content
        $content = getRandomContent($conn);
    }

    // Log this interaction
    logInteraction($conn, $user['user_id'], $content['content_id'], $mood);

    // Prepare success response
    $response = [
        'success' => true,
        'message' => 'Motivational content retrieved successfully',
        'content' => $content,
        'streak' => $user['streak_count']
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("get_motivation.php Error: " . $e->getMessage());
} finally {
    if (isset($database)) {
        $database->closeConnection();
    }
}

echo json_encode($response);

// Helper functions

function getUser($conn, $ip_hash) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE ip_hash = ?");
    $stmt->execute([$ip_hash]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Create new user if not exists
        $stmt = $conn->prepare("INSERT INTO users (ip_hash) VALUES (?)");
        $stmt->execute([$ip_hash]);
        $user_id = $conn->lastInsertId();
        
        // Get the newly created user
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }
    
    // Check and update streak if needed
    checkStreak($conn, $user);
    
    return $user;
}

function checkStreak($conn, $user) {
    $today = date('Y-m-d');
    $last_vibe_date = $user['last_vibe_date'];
    
    if ($last_vibe_date) {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $streak_count = $user['streak_count'];
        
        if ($last_vibe_date == $yesterday) {
            $streak_count++;
        } elseif ($last_vibe_date != $today) {
            $streak_count = 1; // Reset streak
        }
        
        $stmt = $conn->prepare("UPDATE users SET streak_count = ?, last_vibe_date = ? WHERE user_id = ?");
        $stmt->execute([$streak_count, $today, $user['user_id']]);
    } else {
        // First time user
        $stmt = $conn->prepare("UPDATE users SET streak_count = 1, last_vibe_date = ? WHERE user_id = ?");
        $stmt->execute([$today, $user['user_id']]);
    }
}

function updateUserMood($conn, $user_id, $mood) {
    $stmt = $conn->prepare("UPDATE users SET mood_preference = ? WHERE user_id = ?");
    $stmt->execute([$mood, $user_id]);
}

function getMoodBasedContent($conn, $mood, $user_id) {
    // First try to get content matching mood and user's favorite category
    $stmt = $conn->prepare("
        SELECT c.* FROM content c
        LEFT JOIN user_logs ul ON c.content_id = ul.content_id AND ul.user_id = ?
        WHERE c.mood_match = ?
        AND (ul.content_id IS NULL OR ul.reaction != 'dislike')
        ORDER BY 
            CASE WHEN c.category_id = (SELECT favorite_category_id FROM users WHERE user_id = ?) THEN 0 ELSE 1 END,
            c.popularity_score DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id, $mood, $user_id]);
    $content = $stmt->fetch();
    
    if (!$content) {
        // Fallback to mood-matched content without category preference
        $stmt = $conn->prepare("
            SELECT c.* FROM content c
            LEFT JOIN user_logs ul ON c.content_id = ul.content_id AND ul.user_id = ?
            WHERE c.mood_match = ?
            AND (ul.content_id IS NULL OR ul.reaction != 'dislike')
            ORDER BY c.popularity_score DESC
            LIMIT 1
        ");
        $stmt->execute([$user_id, $mood]);
        $content = $stmt->fetch();
    }
    
    if (!$content) {
        // Final fallback to any content matching mood
        $stmt = $conn->prepare("
            SELECT * FROM content 
            WHERE mood_match = ?
            ORDER BY popularity_score DESC
            LIMIT 1
        ");
        $stmt->execute([$mood]);
        $content = $stmt->fetch();
    }
    
    return $content ?: getRandomContent($conn);
}

function getRandomContent($conn) {
    $stmt = $conn->query("
        SELECT * FROM content 
        ORDER BY RAND() 
        LIMIT 1
    ");
    return $stmt->fetch();
}

function logInteraction($conn, $user_id, $content_id, $mood) {
    $stmt = $conn->prepare("
        INSERT INTO user_logs (user_id, content_id, mood_input) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$user_id, $content_id, $mood]);
    
    // Update content popularity
    $stmt = $conn->prepare("
        UPDATE content SET popularity_score = popularity_score + 1 
        WHERE content_id = ?
    ");
    $stmt->execute([$content_id]);
}
?>