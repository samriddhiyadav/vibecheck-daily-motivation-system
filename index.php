<?php
require_once __DIR__ . '/config/database.php';

// Generate a unique identifier for the user (hash of IP)
$ip_hash = hash('sha256', $_SERVER['REMOTE_ADDR']);

// Initialize variables
$content = null;
$streak = 0;
$error = null;
$categories = [];

try {
    // Get database connection
    $database = new DatabaseConfig();
    $connResult = $database->getConnection();
    
    if (!$connResult['status']) {
        throw new Exception('Database connection failed');
    }
    
    $conn = $connResult['connection'];
    
    // Get all categories for the dropdown
    $stmt = $conn->prepare("SELECT name FROM categories");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Check if form was submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mood = $_POST['mood'] ?? null;
        $category = $_POST['category'] ?? null;
        
        // Call the AI service to get content
        $url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/ai_service/ai_service.php?ip_hash=" . urlencode($ip_hash);
        if ($mood) $url .= "&mood=" . urlencode($mood);
        if ($category) $url .= "&category=" . urlencode($category);
        
        $context = stream_context_create([
            'http' => [
                'timeout' => 5, // 5 seconds timeout
                'ignore_errors' => true
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            throw new Exception('Unable to connect to the motivation service. Please try again later.');
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response from the motivation service.');
        }
        
        if (!isset($data['success'])) {
            throw new Exception('Invalid response format from the motivation service.');
        }
        
        if ($data['success']) {
            $content = $data['content'];
            $streak = $data['streak'];
        } else {
            throw new Exception($data['message'] ?? 'Unknown error from motivation service');
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
    error_log("Error in index.php: " . $e->getMessage());
} finally {
    if (isset($database)) {
        $database->closeConnection();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VibeCheck - Daily Motivation</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #333;
        }
        
        .container {
            width: 90%;
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        h1 {
            color: #4a6fa5;
            margin-bottom: 1.5rem;
        }
        
        .motivation-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 2rem;
            margin: 2rem 0;
            border-left: 5px solid #4a6fa5;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .motivation-card:hover {
            transform: translateY(-5px);
        }
        
        .motivation-text {
            font-size: 1.4rem;
            line-height: 1.6;
            margin-bottom: 1rem;
            font-style: italic;
        }
        
        .motivation-author {
            font-weight: bold;
            color: #4a6fa5;
            text-align: right;
        }
        
        .motivation-category {
            display: inline-block;
            background-color: #e9ecef;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-top: 1rem;
            color: #495057;
        }
        
        .streak-counter {
            font-size: 1rem;
            color: #6c757d;
            margin-top: 1rem;
        }
        
        .streak-count {
            font-weight: bold;
            color: #4a6fa5;
        }
        
        form {
            margin-top: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        select, button {
            padding: 0.8rem 1rem;
            border-radius: 8px;
            border: 1px solid #ced4da;
            font-size: 1rem;
        }
        
        button {
            background-color: #4a6fa5;
            color: white;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        button:hover {
            background-color: #3a5a80;
        }
        
        .error {
            color: #dc3545;
            margin: 1rem 0;
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>VibeCheck 💪</h1>
        <p>Get your daily dose of motivation!</p>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($content): ?>
            <div class="motivation-card pulse">
                <div class="motivation-text">"<?php echo htmlspecialchars($content['text']); ?>"</div>
                <?php if ($content['author']): ?>
                    <div class="motivation-author">— <?php echo htmlspecialchars($content['author']); ?></div>
                <?php endif; ?>
                <?php if ($content['category_name']): ?>
                    <div class="motivation-category"><?php echo htmlspecialchars($content['category_name']); ?></div>
                <?php endif; ?>
                <div class="streak-counter">
                    Your current streak: <span class="streak-count"><?php echo $streak; ?></span> days
                </div>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <select name="mood" required>
                <option value="">Select your mood...</option>
                <option value="happy">Happy 😊</option>
                <option value="motivated">Motivated 💪</option>
                <option value="stressed">Stressed 😫</option>
                <option value="tired">Tired 😴</option>
                <option value="focused">Focused 🎯</option>
            </select>
            
            <?php if ($categories): ?>
                <select name="category">
                    <option value="">Any category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            
            <button type="submit">Get Motivated!</button>
        </form>
    </div>
    
    <script>
        // Add animation when content is loaded
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.motivation-card');
            if (card) {
                setTimeout(() => {
                    card.classList.remove('pulse');
                }, 3000);
            }
        });
    </script>
</body>
</html>