<?php
require_once 'config.php';

requireAdminLogin();

// Handle filters
$filters = [];
if ($_GET) {
    $filters['student_search'] = $_GET['student_search'] ?? '';
    $filters['date_from'] = $_GET['date_from'] ?? '';
    $filters['date_to'] = $_GET['date_to'] ?? '';
    $filters['status'] = $_GET['status'] ?? '';
    $filters['limit'] = $_GET['limit'] ?? 100;
}

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $reports = getQueueReports($pdo, $filters);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="queue_reports_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, ['Queue Number', 'Student Name', 'Purpose', 'Status', 'Time Queued', 'Time Served', 'Time Completed', 'Wait Time (minutes)', 'Service Time (minutes)']);
    
    foreach ($reports as $report) {
        fputcsv($output, [
            $report['queue_number'],
            $report['student_name'],
            $report['purpose'],
            ucfirst($report['status']),
            $report['created_at'],
            $report['served_at'] ?? 'N/A',
            $report['completed_at'] ?? 'N/A',
            $report['wait_time_minutes'] ?? 'N/A',
            $report['service_time_minutes'] ?? 'N/A'
        ]);
    }
    
    fclose($output);
    exit;
}

// Load reports
$reports = getQueueReports($pdo, $filters);

// Simple statistics
try {
    $completedToday = $pdo->query("SELECT COUNT(*) as count FROM queue WHERE status = 'completed' AND DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['count'];

    $averageWaitTimeResult = $pdo->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, served_at)) as avg_wait FROM queue WHERE status = 'completed' AND DATE(created_at) = CURDATE() AND served_at IS NOT NULL")->fetch(PDO::FETCH_ASSOC);
    $averageWaitTime = $averageWaitTimeResult['avg_wait'];

    $averageServiceTimeResult = $pdo->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, served_at, completed_at)) as avg_service FROM queue WHERE status = 'completed' AND DATE(created_at) = CURDATE() AND served_at IS NOT NULL AND completed_at IS NOT NULL")->fetch(PDO::FETCH_ASSOC);
    $averageServiceTime = $averageServiceTimeResult['avg_service'];
} catch (Exception $e) {
    $completedToday = 0;
    $averageWaitTime = 0;
    $averageServiceTime = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Reports - School Queuing System</title>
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
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .header h1 {
            font-size: clamp(1.5rem, 4vw, 2.5rem);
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

        .stats {
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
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
            font-size: clamp(0.9rem, 2vw, 1.1rem);
            opacity: 0.9;
        }

        .filters-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .filters-form h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: clamp(1.2rem, 3vw, 1.5rem);
            border-bottom: 3px solid #3498db;
            padding-bottom: 8px;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e50;
            font-size: clamp(12px, 2vw, 14px);
        }

        .form-group input,
        .form-group select {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: clamp(12px, 2vw, 14px);
            transition: border-color 0.3s;
            width: 100%;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
        }

        .btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-size: clamp(12px, 2vw, 14px);
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            margin: 5px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }

        .btn-clear {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
        }

        .export-btn {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
        }

        .btn-logout {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }

        .btn-logout:hover {
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            align-items: center;
        }

        .table-container {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        .table-container h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: clamp(1.2rem, 3vw, 1.5rem);
            border-bottom: 3px solid #3498db;
            padding-bottom: 8px;
        }

        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            min-width: 800px;
            font-size: clamp(11px, 1.8vw, 14px);
        }

        th, td {
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
            word-wrap: break-word;
        }

        th {
            background-color: #3498db;
            color: white;
            font-weight: bold;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-serving {
            background: #fff3cd;
            color: #856404;
        }

        .status-waiting {
            background: #cce5ff;
            color: #004085;
        }

        .status-skipped {
            background: #f8d7da;
            color: #721c24;
        }

        .no-results {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 40px 20px;
        }

        .navigation {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
        }

        .navigation a {
            display: inline-block;
            margin: 5px;
            padding: 10px 20px;
            background: #34495e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.3s;
            font-size: clamp(12px, 2vw, 14px);
        }

        .navigation a:hover {
            background: #2c3e50;
        }

        .results-info {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            color: #1565c0;
            font-size: clamp(12px, 2vw, 14px);
        }

        .mobile-scroll-hint {
            display: none;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 10px;
            color: #856404;
            font-size: 12px;
            text-align: center;
        }

        /* Mobile specific styles */
        @media (max-width: 768px) {
            .main-content {
                padding: 10px;
            }

            .filter-row {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .button-group {
                flex-direction: column;
                align-items: stretch;
            }

            .btn {
                margin: 3px 0;
                width: 100%;
            }

            table {
                min-width: 600px;
            }

            th, td {
                padding: 6px 8px;
                font-size: 11px;
            }

            .mobile-scroll-hint {
                display: block;
            }

            .logout-btn {
                position: static;
                display: block;
                margin: 10px auto 0;
                width: fit-content;
            }

            .header {
                padding: 15px 10px;
            }
        }

        /* Very small mobile screens */
        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }
            
            .filter-row {
                gap: 10px;
            }

            .filters-form,
            .table-container {
                padding: 15px;
            }

            table {
                min-width: 500px;
            }
        }

        /* Large desktop styles */
        @media (min-width: 1200px) {
            .main-content {
                padding: 30px;
            }

            .filter-row {
                grid-template-columns: repeat(5, 1fr);
            }

            .stats {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        /* Custom scrollbar for webkit browsers */
        .table-wrapper::-webkit-scrollbar {
            height: 8px;
        }

        .table-wrapper::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .table-wrapper::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        .table-wrapper::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Print styles */
        @media print {
            body {
                background: white !important;
                padding: 0;
            }

            .container {
                box-shadow: none;
                border-radius: 0;
            }

            .header {
                background: #2c3e50 !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }

            .logout-btn,
            .navigation,
            .filters-form {
                display: none !important;
            }

            .btn {
                display: none !important;
            }

            table {
                min-width: auto !important;
                font-size: 10px !important;
            }

            th, td {
                padding: 4px !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Queue Reports</h1>
            <p>Queue System Performance Metrics</p>
        </div>

        <div class="main-content">
            <div class="stats">
                <div class="stat-card">
                    <h3><?= $completedToday ?></h3>
                    <p>Completed Today</p>
                </div>
                <div class="stat-card">
                    <h3><?= round($averageWaitTime ?? 0, 1) ?> mins</h3>
                    <p>Average Wait Time</p>
                </div>
                <div class="stat-card">
                    <h3><?= round($averageServiceTime ?? 0, 1) ?> mins</h3>
                    <p>Average Service Time</p>
                </div>
                <div class="stat-card">
                    <h3><?= count($reports) ?></h3>
                    <p>Total Records</p>
                </div>
            </div>

            <div class="filters-form">
                <h2>🔍 Search & Filter</h2>
                <form method="GET">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="student_search">Search Name or Queue #:</label>
                            <input type="text" id="student_search" name="student_search" 
                                   placeholder="Search Name or Queue #" 
                                   value="<?= htmlspecialchars($filters['student_search'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="status">Status:</label>
                            <select id="status" name="status">
                                <option value="">All Status</option>
                                <option value="waiting" <?= ($filters['status'] ?? '') === 'waiting' ? 'selected' : '' ?>>Waiting</option>
                                <option value="serving" <?= ($filters['status'] ?? '') === 'serving' ? 'selected' : '' ?>>Serving</option>
                                <option value="completed" <?= ($filters['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="skipped" <?= ($filters['status'] ?? '') === 'skipped' ? 'selected' : '' ?>>Skipped</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="date_from">Date From:</label>
                            <input type="date" id="date_from" name="date_from" 
                                   value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="date_to">Date To:</label>
                            <input type="date" id="date_to" name="date_to" 
                                   value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="limit">Show Records:</label>
                            <select id="limit" name="limit">
                                <option value="50" <?= ($filters['limit'] ?? 100) == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= ($filters['limit'] ?? 100) == 100 ? 'selected' : '' ?>>100</option>
                                <option value="250" <?= ($filters['limit'] ?? 100) == 250 ? 'selected' : '' ?>>250</option>
                                <option value="500" <?= ($filters['limit'] ?? 100) == 500 ? 'selected' : '' ?>>500</option>
                            </select>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn">🔍 Apply Filters</button>
                        <a class="btn export-btn" href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>">
                            📥 Download CSV
                        </a>
                        <a class="btn btn-clear" href="reports.php">🗑️ Clear Filters</a>
                    </div>
                </form>
            </div>

            <?php if (!empty($filters['student_search']) || !empty($filters['status']) || !empty($filters['date_from']) || !empty($filters['date_to'])): ?>
                <div class="results-info">
                    <strong>📋 Active Filters:</strong>
                    <?php if (!empty($filters['student_search'])): ?>
                        Search: "<?= htmlspecialchars($filters['student_search']) ?>" •
                    <?php endif; ?>
                    <?php if (!empty($filters['status'])): ?>
                        Status: <?= ucfirst($filters['status']) ?> •
                    <?php endif; ?>
                    <?php if (!empty($filters['date_from'])): ?>
                        From: <?= $filters['date_from'] ?> •
                    <?php endif; ?>
                    <?php if (!empty($filters['date_to'])): ?>
                        To: <?= $filters['date_to'] ?> •
                    <?php endif; ?>
                    Showing <?= count($reports) ?> records
                </div>
            <?php endif; ?>

            <div class="table-container">
                <h2>📋 Queue Records</h2>
                
                <div class="mobile-scroll-hint">
                    📱 Swipe left/right to see all columns
                </div>
                
                <?php if (empty($reports)): ?>
                    <div class="no-results">
                        <h3>📭 No Results Found</h3>
                        <p>No queue records match your current filters. Try adjusting your search criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Queue #</th>
                                    <th>Student Name</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                    <th>Time Queued</th>
                                    <th>Time Served</th>
                                    <th>Time Completed</th>
                                    <th>Wait Time</th>
                                    <th>Service Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reports as $r): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($r['queue_number']) ?></strong></td>
                                        <td><?= htmlspecialchars($r['student_name']) ?></td>
                                        <td><?= htmlspecialchars($r['purpose']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= $r['status'] ?>">
                                                <?= ucfirst($r['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M j, Y h:i A', strtotime($r['created_at'])) ?></td>
                                        <td><?= $r['served_at'] ? date('M j, Y h:i A', strtotime($r['served_at'])) : '-' ?></td>
                                        <td><?= $r['completed_at'] ? date('M j, Y h:i A', strtotime($r['completed_at'])) : '-' ?></td>
                                        <td><?= $r['wait_time_minutes'] !== null ? $r['wait_time_minutes'].' mins' : '-' ?></td>
                                        <td><?= $r['service_time_minutes'] !== null ? $r['service_time_minutes'].' mins' : '-' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="navigation">
                <a href="admin.php">← Back to Admin Panel</a>
                <a href="index.php"> Main Page</a>
                <a href="display.php"> Display Screen</a>
                <a href="logout.php"> Logout</a>
            </div>
        </div>
    </div>

    <script>

        // Set default dates if none selected
        document.addEventListener('DOMContentLoaded', function() {
            const dateFrom = document.getElementById('date_from');
            const dateTo = document.getElementById('date_to');
            
            // Auto-focus search field on desktop
            if (window.innerWidth > 768) {
                document.getElementById('student_search').focus();
            }
            
            // Add touch-friendly interactions for mobile
            if ('ontouchstart' in window) {
                document.body.classList.add('touch-device');
            }
        });

        // Improve mobile table scrolling
        function initMobileTableScroll() {
            const tableWrapper = document.querySelector('.table-wrapper');
            if (tableWrapper && window.innerWidth <= 768) {
                let isScrolling = false;
                
                tableWrapper.addEventListener('scroll', function() {
                    isScrolling = true;
                    setTimeout(function() {
                        isScrolling = false;
                    }, 100);
                });
                
                // Prevent page scroll when scrolling table horizontally
                tableWrapper.addEventListener('touchmove', function(e) {
                    if (isScrolling) {
                        e.preventDefault();
                    }
                }, { passive: false });
            }
        }

        // Initialize mobile optimizations
        if (window.innerWidth <= 768) {
            initMobileTableScroll();
        }

        // Handle orientation changes
        window.addEventListener('orientationchange', function() {
            setTimeout(function() {
                window.location.reload();
            }, 500);
        });
    </script>
</body>
</html>