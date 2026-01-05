<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Get user's progress
try {
    // Get total tasks and completed tasks
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT block_id) as total_tasks,
            COUNT(DISTINCT CASE WHEN completed_date IS NOT NULL THEN block_id END) as completed_tasks
        FROM user_progress
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $progress = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get recent certificates
    $stmt = $pdo->prepare("
        SELECT c.*, up.completed_date
        FROM certificates c
        LEFT JOIN user_progress up ON c.block_id = up.task_id AND c.user_id = up.user_id
        WHERE c.user_id = ?
        ORDER BY c.upload_date DESC
        LIMIT 5
    ");
    $stmt->execute([$userId]);
    $recentCertificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error: " . $e->getMessage());
    $error = "An error occurred while fetching your progress.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Progress - Career Canvas</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Your Progress</h1>
            <nav>
                <a href="roadmap.html">Back to Roadmap</a>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <main>
            <section class="progress-overview">
                <h2>Overall Progress</h2>
                <div class="progress-bar">
                    <?php
                    $percentage = $progress['total_tasks'] > 0 
                        ? round(($progress['completed_tasks'] / $progress['total_tasks']) * 100) 
                        : 0;
                    ?>
                    <div class="progress" style="width: <?php echo $percentage; ?>%"></div>
                </div>
                <p class="progress-text">
                    <?php echo $progress['completed_tasks']; ?> of <?php echo $progress['total_tasks']; ?> tasks completed
                </p>
            </section>

            <section class="recent-certificates">
                <h2>Recent Certificates</h2>
                <?php if (empty($recentCertificates)): ?>
                    <p>No certificates uploaded yet.</p>
                <?php else: ?>
                    <div class="certificate-list">
                        <?php foreach ($recentCertificates as $cert): ?>
                            <div class="certificate-item">
                                <h3><?php echo htmlspecialchars($cert['title']); ?></h3>
                                <p>Uploaded: <?php echo date('M d, Y', strtotime($cert['upload_date'])); ?></p>
                                <a href="<?php echo htmlspecialchars($cert['file_path']); ?>" target="_blank" class="btn">View Certificate</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <style>
        .progress-overview {
            background: #fff;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .progress-bar {
            width: 100%;
            height: 20px;
            background: #eee;
            border-radius: 10px;
            overflow: hidden;
            margin: 1rem 0;
        }

        .progress {
            height: 100%;
            background: #4CAF50;
            transition: width 0.3s ease;
        }

        .progress-text {
            text-align: center;
            font-size: 1.1rem;
            color: #666;
        }

        .certificate-list {
            display: grid;
            gap: 1rem;
        }

        .certificate-item {
            background: #fff;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .certificate-item h3 {
            margin: 0 0 0.5rem 0;
            color: #333;
        }

        .certificate-item p {
            color: #666;
            margin: 0 0 1rem 0;
        }

        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s ease;
        }

        .btn:hover {
            background: #45a049;
        }
    </style>
</body>
</html> 