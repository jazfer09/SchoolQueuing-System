<?php
require_once 'config.php';

$queue = $_GET['queue'] ?? 'N/A';
$name = $_GET['name'] ?? 'N/A';
$purpose = $_GET['purpose'] ?? 'N/A';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Queue Number</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .ticket {
            width: 250px;
            background: white;
            border: 1px solid #000;
            text-align: center;
            padding: 15px;
            font-size: 12px;
            line-height: 1.3;
            box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        }

        .header {
            margin-bottom: 8px;
        }

        .logo {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .welcome {
            font-size: 10px;
            margin-bottom: 6px;
        }

        .your-number {
            font-size: 10px;
            margin-bottom: 4px;
        }

        .number {
            font-size: 36px;
            font-weight: bold;
            margin: 8px 0;
            color: #000;
        }

        .serving {
            font-size: 10px;
            margin-bottom: 8px;
        }

        .datetime {
            font-size: 9px;
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .info {
            border-top: 1px solid #ddd;
            padding-top: 6px;
            text-align: left;
            font-size: 9px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .actions {
            margin-top: 12px;
            display: flex;
            gap: 6px;
        }

        .btn {
            flex: 1;
            padding: 6px;
            border: 1px solid #ccc;
            background: #f8f8f8;
            cursor: pointer;
            font-size: 10px;
            border-radius: 3px;
        }

        .btn-print {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .btn-home {
            background: #28a745;
            color: white;
            border-color: #28a745;
        }

        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            
            .ticket {
                border: 1px solid #000;
                box-shadow: none;
                margin: 0;
                width: 230px;
            }
            
            .actions {
                display: none;
            }
            
            .number {
                font-size: 30px;
            }
        }

        /* Very small adjustment for mobile */
        @media (max-width: 300px) {
            .ticket {
                width: 220px;
            }
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                if (window.matchMedia && !window.matchMedia('(max-width: 767px)').matches) {
                    window.print();
                }
            }, 1000);
        });

        function printTicket() {
            window.print();
        }

        function goHome() {
            window.location.href = 'index.php';
        }
    </script>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <div class="logo">QUEUE TICKET</div>
        </div>
        
        <div class="welcome">Welcome, you are currently in the queue</div>
        
        <div class="your-number">Your Number:</div>
        
        <div class="number"><?php echo htmlspecialchars($queue); ?></div>
        
        <div class="serving">Your number will be called shortly</div>
        
        <div class="datetime">
            <span><?php echo date('Y-n-j'); ?></span>
            <span><?php echo date('H:i:s'); ?></span>
        </div>
        
        <div class="info">
            <div class="info-row">
                <span>Name:</span>
                <span><?php echo htmlspecialchars(substr($name, 0, 18)); ?></span>
            </div>
            <div class="info-row">
                <span>Purpose:</span>
                <span><?php echo htmlspecialchars(substr($purpose, 0, 15)); ?></span>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-print" onclick="printTicket()">Print</button>
            <button class="btn btn-home" onclick="goHome()">Home</button>
        </div>
    </div>
</body>
</html>