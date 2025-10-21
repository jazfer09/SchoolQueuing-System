<?php
require_once 'config.php';

// Require admin login
requireAdminLogin();

// Handle logout
if (isset($_GET['logout'])) {
    adminLogout();
}

// Handle admin actions
if ($_POST) {
    if (isset($_POST['call_next'])) {
        $tellerId = intval($_POST['teller_id']);
        $nextQueue = callNextQueue($pdo, $tellerId);
        if ($nextQueue) {
            $successMessage = "Called queue number " . $nextQueue['queue_number'] . " to Window " . $tellerId;
        } else {
            $errorMessage = "No queue to call.";
        }
    }

    if (isset($_POST['complete_service'])) {
        $tellerId = intval($_POST['teller_id']);
        $completed = completeService($pdo, $tellerId);
        if ($completed) {
            $successMessage = "Service completed for Window " . $tellerId;
        } else {
            $errorMessage = "No active service to complete.";
        }
    }

    if (isset($_POST['reset_queue'])) {
        // Reset all queues and tellers
        $pdo->exec("UPDATE queue SET status = 'completed' WHERE status IN ('waiting', 'serving')");
        $pdo->exec("UPDATE tellers SET status = 'available', current_queue_id = NULL");
        $pdo->exec("UPDATE system_settings SET setting_value = '0' WHERE setting_name IN ('current_number', 'last_called_number')");
        $successMessage = "Queue system reset successfully.";
    }

    // Handle manual announcement request
    if (isset($_POST['manual_announce'])) {
        $announceNumber = $_POST['announce_number'];
        $tellerName = $_POST['announce_teller'];
        $customMessage = $_POST['announce_message'] ?? '';
        $successMessage = "Manual announcement queued for number $announceNumber";
    }
}

$tellers = $pdo->query("SELECT * FROM tellers ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$currentlyServing = getCurrentlyServing($pdo);
$waitingQueue = getWaitingQueue($pdo);
$stats = getQueueStats($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - School Queuing System</title>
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
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #e74c3c 100%);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .header h1 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: clamp(0.9rem, 2vw, 1.1rem);
            opacity: 0.9;
        }

        .logout-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: clamp(12px, 2vw, 14px);
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .main-content {
            padding: 15px;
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
            font-size: clamp(1.2rem, 3vw, 1.5rem);
            border-bottom: 3px solid #e74c3c;
            padding-bottom: 10px;
        }

        .teller-controls {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .teller-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            border: 3px solid #ddd;
            transition: all 0.3s ease;
            position: relative;
            min-height: 200px;
        }

        .teller-card.available {
            border-color: #27ae60;
            background: #f8fff8;
        }

        .teller-card.busy {
            border-color: #e74c3c;
            background: #fff8f8;
        }

        .teller-card h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: clamp(1rem, 2.5vw, 1.3rem);
            padding-right: 50px;
        }

        .teller-status {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 25px;
            font-size: clamp(0.75rem, 2vw, 0.9rem);
            font-weight: bold;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        .status-available {
            background: #d4edda;
            color: #155724;
            border: 2px solid #27ae60;
        }

        .status-busy {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #e74c3c;
        }

        .current-serving {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            border: 2px solid #2196f3;
        }

        .current-serving h4 {
            color: #1976d2;
            margin-bottom: 10px;
            font-size: clamp(0.9rem, 2vw, 1.1rem);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .current-serving .queue-info {
            text-align: center;
        }

        .current-serving .queue-number {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: bold;
            color: #0d47a1;
            margin-bottom: 8px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        .current-serving .student-name {
            font-size: clamp(1rem, 2.5vw, 1.2rem);
            font-weight: bold;
            color: #1565c0;
            margin-bottom: 6px;
        }

        .current-serving .purpose {
            color: #424242;
            font-style: italic;
            font-size: clamp(0.85rem, 2vw, 1rem);
        }

        .teller-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: auto;
        }

        .action-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            font-size: clamp(11px, 2vw, 14px);
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }

        .btn-success:hover {
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }

        .btn-danger:hover {
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }

        .btn-warning:hover {
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }

        .btn-announce {
            background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            flex: 0 0 auto;
            padding: 8px 12px;
            font-size: clamp(10px, 1.8vw, 12px);
            min-width: 120px;
        }

        .btn-announce:hover {
            box-shadow: 0 5px 15px rgba(155, 89, 182, 0.4);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .btn:disabled:hover {
            transform: none;
            box-shadow: none;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            font-size: clamp(1.5rem, 4vw, 2rem);
            margin-bottom: 8px;
        }

        .stat-card p {
            font-size: clamp(0.85rem, 2vw, 1.1rem);
            opacity: 0.9;
        }

        .alert {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 8px;
            font-weight: bold;
            font-size: clamp(0.85rem, 2vw, 1rem);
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

        .queue-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: clamp(0.8rem, 2vw, 1rem);
            overflow-x: auto;
            display: block;
            white-space: nowrap;
        }

        .queue-table thead,
        .queue-table tbody,
        .queue-table tr {
            display: table;
            width: 100%;
            table-layout: fixed;
        }

        .queue-table th,
        .queue-table td {
            padding: clamp(8px, 2vw, 12px);
            text-align: left;
            border-bottom: 1px solid #ddd;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .queue-table th {
            background: #3498db;
            color: white;
            font-weight: bold;
        }

        .queue-table tr:hover {
            background: #f5f5f5;
        }

        .navigation {
            text-align: center;
            margin-top: 25px;
        }

        .navigation a {
            display: inline-block;
            margin: 5px 8px;
            padding: 10px 20px;
            background: #34495e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.3s;
            font-size: clamp(0.85rem, 2vw, 1rem);
        }

        .navigation a:hover {
            background: #2c3e50;
        }

        .system-controls {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .system-controls h3 {
            color: #856404;
            margin-bottom: 12px;
            font-size: clamp(1rem, 2.5vw, 1.2rem);
        }

        .system-controls p {
            font-size: clamp(0.8rem, 2vw, 0.9rem);
        }

        .voice-indicator {
            position: fixed;
            top: 15px;
            right: 15px;
            background: rgba(46, 204, 113, 0.9);
            color: white;
            padding: 8px 15px;
            border-radius: 25px;
            font-size: clamp(0.9rem, 2vw, 1.1rem);
            font-weight: bold;
            display: none;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            max-width: calc(100vw - 30px);
            text-align: center;
        }

        .window-number {
            position: absolute;
            top: -10px;
            right: -10px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: clamp(1rem, 2.5vw, 1.2rem);
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        /* Mobile Specific Styles */
        @media (max-width: 768px) {
            body {
                padding: 5px;
            }

            .main-content {
                padding: 10px;
            }

            .header {
                padding: 15px 10px;
            }

            .logout-btn {
                position: static;
                display: block;
                margin: 10px auto 0;
                width: fit-content;
            }

            .teller-controls {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .teller-card {
                padding: 12px;
                min-height: auto;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .action-row {
                flex-direction: column;
                gap: 8px;
            }

            .btn-announce {
                width: 100%;
                min-width: auto;
            }

            .card {
                padding: 15px;
                margin-bottom: 15px;
            }

            .navigation {
                margin-top: 20px;
            }

            .navigation a {
                display: block;
                margin: 8px 0;
                text-align: center;
            }

            .queue-table {
                font-size: 12px;
            }

            .queue-table th,
            .queue-table td {
                padding: 6px 4px;
            }

            .window-number {
                width: 30px;
                height: 30px;
                top: -8px;
                right: -8px;
            }

            .voice-indicator {
                top: 10px;
                right: 10px;
                left: 10px;
                max-width: none;
                font-size: 0.9rem;
                padding: 8px 12px;
            }
        }

        /* Tablet Styles */
        @media (min-width: 769px) and (max-width: 1024px) {
            .teller-controls {
                grid-template-columns: repeat(2, 1fr);
            }

            .stats {
                grid-template-columns: repeat(4, 1fr);
            }

            .main-content {
                padding: 20px;
            }
        }

        /* Large Desktop Styles */
        @media (min-width: 1400px) {
            .teller-controls {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .main-content {
                padding: 30px;
            }
        }

        /* Landscape Phone Styles */
        @media (max-width: 768px) and (orientation: landscape) {
            .stats {
                grid-template-columns: repeat(4, 1fr);
            }
            
            .teller-controls {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .header {
                background: #2c3e50 !important;
                -webkit-print-color-adjust: exact;
            }
            
            .logout-btn,
            .btn,
            .navigation {
                display: none;
            }
        }

        /* High DPI Displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .teller-card {
                border-width: 2px;
            }
        }

        /* Accessibility Improvements */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* Focus styles for keyboard navigation */
        .btn:focus,
        .navigation a:focus {
            outline: 3px solid #3498db;
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <div class="voice-indicator" id="voiceIndicator">
        🔊 Announcement in progress...
    </div>

    <div class="container">
        <div class="header">
            <h1>🔧 Admin Panel</h1>
            <p>Queue Management System Control Center</p>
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
                <div class="stat-card">
                    <h3><?php echo date('H:i:s'); ?></h3>
                    <p>Current Time</p>
                </div>
            </div>

            <div class="system-controls">
                <h3>⚠️ System Controls</h3>
                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to reset the entire queue system?');">
                    <button type="submit" name="reset_queue" class="btn btn-danger">Reset Entire Queue System</button>
                </form>
                <p style="margin-top: 10px; color: #856404;">
                    This will mark all current queues as completed and reset all counters.
                </p>
            </div>

            <div class="card">
                <h2>Teller Window Controls</h2>
                <div class="teller-controls">
                    <?php foreach ($tellers as $teller): ?>
                        <?php
                        $currentQueue = null;
                        foreach ($currentlyServing as $serving) {
                            if ($serving['teller_id'] == $teller['id']) {
                                $currentQueue = $serving;
                                break;
                            }
                        }
                        ?>
                        <div class="teller-card <?php echo $teller['status'] == 'available' ? 'available' : 'busy'; ?>">
                            <div class="window-number"><?php echo $teller['id']; ?></div>
                            <h3><?php echo htmlspecialchars($teller['teller_name']); ?></h3>
                            <div class="teller-status <?php echo $teller['status'] == 'available' ? 'status-available' : 'status-busy'; ?>">
                                <?php echo ucfirst($teller['status']); ?>
                            </div>

                            <?php if ($currentQueue): ?>
                                <div class="current-serving">
                                    <h4>📋 Currently Serving</h4>
                                    <div class="queue-info">
                                        <div class="queue-number">#<?php echo $currentQueue['queue_number']; ?></div>
                                        <div class="student-name"><?php echo htmlspecialchars($currentQueue['student_name']); ?></div>
                                        <div class="purpose"><?php echo htmlspecialchars($currentQueue['purpose']); ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="teller-actions">
                                <?php if ($teller['status'] == 'available'): ?>
                                    <!-- Available teller - can call next queue -->
                                    <div class="action-row">
                                        <form method="POST" action="" style="flex: 1;">
                                            <input type="hidden" name="teller_id" value="<?php echo $teller['id']; ?>">
                                            <button type="submit" name="call_next" class="btn btn-success"
                                                <?php echo empty($waitingQueue) ? 'disabled' : ''; ?>>
                                                📞 Call Next Queue
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <!-- Busy teller - show current service controls -->
                                    <div class="action-row">
                                        <button type="button" 
                                                class="btn btn-announce" 
                                                onclick="announceCurrentNumber('<?php echo $currentQueue['queue_number']; ?>', '<?php echo htmlspecialchars($teller['teller_name']); ?>')">
                                            📢 Announce Current
                                        </button>
                                    </div>
                                    
                                    <div class="action-row">
                                        <form method="POST" action="" style="flex: 1;">
                                            <input type="hidden" name="teller_id" value="<?php echo $teller['id']; ?>">
                                            <button type="submit" name="complete_service" class="btn btn-warning">
                                                ✅ Complete Service
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h2>Current Queue Status</h2>
                <h3>Currently Being Served</h3>
                <?php if (empty($currentlyServing)): ?>
                    <p>No students currently being served.</p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="queue-table">
                            <thead>
                                <tr>
                                    <th style="width: 15%;">Queue Number</th>
                                    <th style="width: 25%;">Student Name</th>
                                    <th style="width: 30%;">Purpose</th>
                                    <th style="width: 15%;">Teller</th>
                                    <th style="width: 15%;">Serving Since</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($currentlyServing as $serving): ?>
                                    <tr>
                                        <td><strong><?php echo $serving['queue_number']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($serving['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($serving['purpose']); ?></td>
                                        <td><?php echo htmlspecialchars($serving['teller_name']); ?></td>
                                        <td><?php echo date('h:i A', strtotime($serving['served_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <h3 style="margin-top: 30px;">Waiting Queue</h3>
                <?php if (empty($waitingQueue)): ?>
                    <p>No students waiting in queue.</p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="queue-table">
                            <thead>
                                <tr>
                                    <th style="width: 20%;">Queue Number</th>
                                    <th style="width: 30%;">Student Name</th>
                                    <th style="width: 30%;">Purpose</th>
                                    <th style="width: 20%;">Waiting Since</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($waitingQueue as $queue): ?>
                                    <tr>
                                        <td><strong><?php echo $queue['queue_number']; ?></strong></td>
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
                <a href="index.php">← Back to Main Page</a>
                <a href="display.php">View Display Screen</a>
                <a href="reports.php">View Reports</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>

    <script>
        // Add confirmation to sensitive actions
        document.addEventListener('DOMContentLoaded', function() {
            const callButtons = document.querySelectorAll('button[name="call_next"]');
            callButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const isComplete = this.textContent.includes('Next Queue');
                    const confirmMessage = isComplete ? 
                        'Complete current service and call next queue?' : 
                        'Call the next queue number?';
                    
                    if (!confirm(confirmMessage)) {
                        e.preventDefault();
                    }
                });
            });

            const completeButtons = document.querySelectorAll('button[name="complete_service"]');
            completeButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Mark current service as completed?')) {
                        e.preventDefault();
                    }
                });
            });
        });

        // Enhanced voice announcement function
        function announceCurrentNumber(queueNumber, tellerName) {
            const announcementText = `Queue number ${formatNumberForSpeech(queueNumber)}, please proceed to ${tellerName}`;
            speakAnnouncementWithDelay(announcementText, 500);
        }

        function formatNumberForSpeech(number) {
            // Convert "001" to "zero zero one" for better pronunciation
            return number.split('').map(digit => {
                switch(digit) {
                    case '0': return 'zero';
                    case '1': return 'one';
                    case '2': return 'two';
                    case '3': return 'three';
                    case '4': return 'four';
                    case '5': return 'five';
                    case '6': return 'six';
                    case '7': return 'seven';
                    case '8': return 'eight';
                    case '9': return 'nine';
                    default: return digit;
                }
            }).join(' ');
        }

        function speakAnnouncementWithDelay(text, delay = 500) {
            const voiceIndicator = document.getElementById('voiceIndicator');
            
            // Show preparing indicator
            voiceIndicator.textContent = '⏳ Preparing announcement...';
            voiceIndicator.style.backgroundColor = 'rgba(241, 196, 15, 0.9)';
            voiceIndicator.style.display = 'block';
            
            setTimeout(() => {
                speakAnnouncement(text);
            }, delay);
        }

        function speakAnnouncement(text) {
            const voiceIndicator = document.getElementById('voiceIndicator');

            if ('speechSynthesis' in window) {
                // Cancel any ongoing speech
                speechSynthesis.cancel();

                voiceIndicator.textContent = `🔊 ${text}`;
                voiceIndicator.style.backgroundColor = 'rgba(46, 204, 113, 0.9)';
                voiceIndicator.style.display = 'block';

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.rate = 0.8; // Slightly slower for clarity
                utterance.pitch = 1.0;
                utterance.volume = 1.0;

                // Try to find the best available voice
                const voices = speechSynthesis.getVoices();
                const preferredVoice = voices.find(voice =>
                    voice.name.includes('Google') ||
                    voice.name.includes('Microsoft') ||
                    voice.lang.includes('en-US')
                );

                if (preferredVoice) {
                    utterance.voice = preferredVoice;
                }

                utterance.onstart = function() {
                    voiceIndicator.style.backgroundColor = 'rgba(46, 204, 113, 0.9)';
                };

                utterance.onend = function() {
                    setTimeout(() => {
                        voiceIndicator.style.display = 'none';
                    }, 1000);
                };

                utterance.onerror = function(event) {
                    console.error('Speech error:', event.error);
                    voiceIndicator.style.backgroundColor = 'rgba(231, 76, 60, 0.9)';
                    voiceIndicator.textContent = '🔇 Announcement failed';
                    setTimeout(() => {
                        voiceIndicator.style.display = 'none';
                    }, 3000);
                };

                speechSynthesis.speak(utterance);
            } else {
                voiceIndicator.style.backgroundColor = 'rgba(241, 196, 15, 0.9)';
                voiceIndicator.textContent = '🔇 Text-to-speech not supported';
                voiceIndicator.style.display = 'block';
                setTimeout(() => {
                    voiceIndicator.style.display = 'none';
                }, 3000);
                alert('Text-to-speech not supported in this browser');
            }
        }

        // Initialize voices when page loads
        document.addEventListener('DOMContentLoaded', function() {
            if ('speechSynthesis' in window) {
                speechSynthesis.getVoices();
                speechSynthesis.onvoiceschanged = function() {
                    console.log('Voices loaded:', speechSynthesis.getVoices().length);
                };
            }
        });

        // Auto-refresh functionality
        function autoRefresh() {
            // Only refresh if no forms are being submitted
            if (!document.querySelector('form:target')) {
                setTimeout(() => {
                    window.location.reload();
                }, 30000); // Refresh every 30 seconds
            }
        }

        // Touch-friendly improvements for mobile
        if ('ontouchstart' in window) {
            document.addEventListener('touchstart', function() {}, {passive: true});
            
            // Add visual feedback for touch
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.95)';
                }, {passive: true});
                
                button.addEventListener('touchend', function() {
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                }, {passive: true});
            });
        }

        // Enhanced keyboard navigation
        document.addEventListener('keydown', function(e) {
            // Press 'R' to refresh
            if (e.key === 'r' || e.key === 'R') {
                if (e.ctrlKey || e.metaKey) return; // Don't interfere with Ctrl+R
                window.location.reload();
            }
            
            // Press number keys 1-9 to focus on teller windows
            if (e.key >= '1' && e.key <= '9') {
                const tellerNumber = parseInt(e.key);
                const tellerCard = document.querySelector(`.teller-card:nth-child(${tellerNumber})`);
                if (tellerCard) {
                    tellerCard.scrollIntoView({behavior: 'smooth', block: 'center'});
                    const button = tellerCard.querySelector('.btn:not(:disabled)');
                    if (button) {
                        button.focus();
                    }
                }
            }
        });

        // Service Worker for offline capabilities (optional)
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').then(function(registration) {
                    console.log('ServiceWorker registration successful');
                }, function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }

        // Performance monitoring
        if ('performance' in window) {
            window.addEventListener('load', function() {
                setTimeout(() => {
                    const perfData = performance.getEntriesByType('navigation')[0];
                    if (perfData.loadEventEnd - perfData.loadEventStart > 3000) {
                        console.warn('Page load time is slow:', perfData.loadEventEnd - perfData.loadEventStart, 'ms');
                    }
                }, 0);
            });
        }
    </script>
</body>
</html>