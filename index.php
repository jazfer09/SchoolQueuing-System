<?php
require_once 'config.php';

// Handle form submission
if ($_POST) {
    if (isset($_POST['add_queue'])) {
        $studentName = trim($_POST['student_name']);
        $purpose = trim($_POST['purpose']);
        
        if (!empty($studentName) && !empty($purpose)) {
            $queueNumber = addToQueue($pdo, $studentName, $purpose);
            
            // Redirect to print page with queue details
            header("Location: print.php?queue=" . urlencode($queueNumber) . 
                   "&name=" . urlencode($studentName) . 
                   "&purpose=" . urlencode($purpose));
            exit;
        } else {
            $errorMessage = "Please fill in all fields.";
        }
    }
}

$waitingQueue = getWaitingQueue($pdo);
$stats = getQueueStats($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Queuing System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 10px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .header h1 {
            font-size: 2em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            line-height: 1.2;
        }

        .header p {
            font-size: 0.9em;
            opacity: 0.9;
            margin: 0;
        }

        .main-content {
            padding: 20px;
        }

        .card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3em;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #2c3e50;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
            background: white;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .form-group select {
            background-image: url('data:image/svg+xml;utf8,<svg fill="%23666" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 20px;
            padding-right: 40px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            width: 100%;
            touch-action: manipulation;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }

        .stats {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            font-size: 2em;
            margin-bottom: 10px;
        }

        .stat-card p {
            font-size: 1em;
            opacity: 0.9;
            margin: 0;
        }

        .queue-table-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-top: 20px;
        }

        .queue-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .queue-table th,
        .queue-table td {
            padding: 12px 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 14px;
        }

        .queue-table th {
            background: #3498db;
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        .queue-table tr:hover {
            background: #f5f5f5;
        }

        .queue-table td:first-child {
            font-weight: bold;
            color: #3498db;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .navigation {
            text-align: center;
            margin-top: 30px;
        }

        .navigation a {
            display: inline-block;
            margin: 5px;
            padding: 12px 20px;
            background: #34495e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.3s;
            font-size: 14px;
        }

        .navigation a:hover {
            background: #2c3e50;
        }

        .no-queue-message {
            text-align: center;
            padding: 40px 20px;
            color: #666;
            font-size: 16px;
        }

        /* Tablet Styles */
        @media (min-width: 576px) {
            body {
                padding: 15px;
            }

            .main-content {
                padding: 25px;
            }

            .card {
                padding: 25px;
                margin-bottom: 25px;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }

            .btn {
                width: auto;
                min-width: 200px;
            }
        }

        /* Desktop Styles */
        @media (min-width: 768px) {
            body {
                padding: 20px;
            }

            .header {
                padding: 30px;
            }

            .header h1 {
                font-size: 2.5em;
            }

            .main-content {
                padding: 30px;
            }

            .card {
                padding: 30px;
                margin-bottom: 30px;
            }

            .card h2 {
                font-size: 1.5em;
            }

            .stats {
                grid-template-columns: repeat(3, 1fr);
            }

            .queue-table {
                min-width: auto;
            }

            .queue-table th,
            .queue-table td {
                padding: 12px;
                font-size: 16px;
            }

            .navigation a {
                margin: 0 10px;
                padding: 12px 25px;
                font-size: 16px;
            }
        }

        /* Large Desktop Styles */
        @media (min-width: 1024px) {
            .stats {
                gap: 25px;
            }

            .stat-card {
                padding: 25px;
            }
        }

        /* Touch device optimizations */
        @media (pointer: coarse) {
            .btn {
                min-height: 48px;
            }

            .form-group input,
            .form-group select {
                min-height: 48px;
            }

            .navigation a {
                min-height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }

        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .container {
                box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            }
        }

        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            /* Optional: Add dark mode styles if needed */
        }

        /* Reduced motion for accessibility */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>School Queuing System</h1>
            <p>Efficient Queue Management for Student Services</p>
        </div>

        <div class="main-content">
            <?php if (isset($successMessage)): ?>
                <div class="alert alert-success"><?php echo $successMessage; ?></div>
            <?php endif; ?>

            <?php if (isset($errorMessage)): ?>
                <div class="alert alert-error"><?php echo $errorMessage; ?></div>
            <?php endif; ?>

            <div class="stats">
                <div class="stat-card">
                    <h3><?php echo $stats['waiting']; ?></h3>
                    <p>Waiting in Queue</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['serving']; ?></h3>
                    <p>Currently Serving</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['completed_today']; ?></h3>
                    <p>Completed Today</p>
                </div>
            </div>

            <div class="card">
                <h2>Get Queue Number</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="student_name">Student Name:</label>
                        <input type="text" id="student_name" name="student_name" required 
                               placeholder="Enter student name" autocomplete="name">
                    </div>

                    <div class="form-group">
                        <label for="purpose">Purpose of Visit:</label>
                        <select id="purpose" name="purpose" required>
                            <option value="">Select Purpose</option>
                            <option value="Enrollment">Enrollment</option>
                            <option value="Transcript Request">Transcript Request</option>
                            <option value="Certificate Request">Certificate Request</option>
                            <option value="Payment">Payment</option>
                            <option value="Scholarship">Scholarship</option>
                            <option value="Student Records">Student Records</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <button type="submit" name="add_queue" class="btn">Get Queue Number</button>
                </form>
            </div>

            <div class="card">
                <h2>Current Queue Status</h2>
                <?php if (empty($waitingQueue)): ?>
                    <div class="no-queue-message">
                        <p>No students in queue currently.</p>
                    </div>
                <?php else: ?>
                    <div class="queue-table-container">
                        <table class="queue-table">
                            <thead>
                                <tr>
                                    <th>Queue #</th>
                                    <th>Student Name</th>
                                    <th>Purpose</th>
                                    <th>Time Added</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($waitingQueue as $queue): ?>
                                    <tr>
                                        <td><?php echo $queue['queue_number']; ?></td>
                                        <td><?php echo htmlspecialchars($queue['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($queue['purpose']); ?></td>
                                        <td><?php echo date('h:i A', strtotime($queue['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="navigation">
                <a href="display.php">View Display Screen</a>
                <a href="login.php">Admin Panel</a>
            </div>
        </div>
    </div>
</body>
</html>