<?php
require_once 'config.php';

$currentlyServing = getCurrentlyServing($pdo);
$waitingQueue = getWaitingQueue($pdo);
$lastCalledNumber = getLastCalledNumber($pdo);
$tellers = $pdo->query("SELECT * FROM tellers ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Display Screen</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .display-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 10px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
        }

        .header h1 {
            font-size: clamp(1.5rem, 5vw, 3rem);
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            animation: glow 2s ease-in-out infinite alternate;
            word-break: break-word;
        }

        .header .datetime {
            font-size: clamp(0.9rem, 2.5vw, 1.2rem);
            opacity: 0.9;
        }

        .main-display {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .now-serving {
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            order: 1;
        }

        .now-serving h2 {
            font-size: clamp(1.5rem, 4vw, 2.5rem);
            margin-bottom: 20px;
            text-align: center;
            color: #ffd700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .teller-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .teller-window {
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            border: 2px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .teller-window.active {
            background: rgba(46, 204, 113, 0.3);
            border-color: #2ecc71;
            animation: pulse 2s ease-in-out infinite;
        }

        .teller-window h3 {
            font-size: clamp(1rem, 3vw, 1.5rem);
            margin-bottom: 10px;
            color: #ecf0f1;
        }

        .teller-window .queue-number {
            font-size: clamp(2rem, 6vw, 3rem);
            font-weight: bold;
            color: #ffd700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            margin-bottom: 8px;
            line-height: 1;
        }

        .teller-window .student-name {
            font-size: clamp(0.9rem, 2.5vw, 1.2rem);
            color: #bdc3c7;
            margin-bottom: 5px;
            word-break: break-word;
        }

        .teller-window .purpose {
            font-size: clamp(0.8rem, 2vw, 1rem);
            color: #95a5a6;
            word-break: break-word;
        }

        .teller-window.empty .queue-number {
            color: #7f8c8d;
            font-size: clamp(1.5rem, 4vw, 2rem);
        }

        .waiting-list {
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            order: 2;
        }

        .waiting-list h2 {
            font-size: clamp(1.5rem, 4vw, 2.5rem);
            margin-bottom: 20px;
            text-align: center;
            color: #ffd700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .waiting-numbers {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
            gap: 10px;
            max-height: 300px;
            overflow-y: auto;
        }

        .waiting-number {
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            padding: 12px 8px;
            text-align: center;
            font-size: clamp(1rem, 3vw, 1.5rem);
            font-weight: bold;
            color: #ecf0f1;
            border: 1px solid rgba(255,255,255,0.3);
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .last-called {
            background: rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            order: 3;
        }

        .last-called h3 {
            font-size: clamp(1rem, 3vw, 1.5rem);
            margin-bottom: 10px;
            color: #ecf0f1;
        }

        .last-called .number {
            font-size: clamp(2rem, 6vw, 3rem);
            font-weight: bold;
            color: #e74c3c;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            animation: flash 3s ease-in-out infinite;
        }

        .ticker {
            background: rgba(231, 76, 60, 0.9);
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            overflow: hidden;
            position: relative;
            order: 4;
        }

        .ticker-text {
            font-size: clamp(0.9rem, 2.5vw, 1.2rem);
            white-space: nowrap;
            animation: scroll 25s linear infinite;
        }

        .voice-indicator {
            position: fixed;
            top: 15px;
            right: 15px;
            background: rgba(46, 204, 113, 0.95);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: clamp(0.9rem, 2.5vw, 1.1rem);
            font-weight: bold;
            display: none;
            z-index: 1000;
            animation: bounce 0.5s ease-in-out;
            max-width: calc(100vw - 30px);
            text-align: center;
        }

        @keyframes glow {
            from { text-shadow: 2px 2px 4px rgba(0,0,0,0.5); }
            to { text-shadow: 2px 2px 20px rgba(255,215,0,0.8); }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        @keyframes flash {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        @keyframes scroll {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-8px); }
            60% { transform: translateY(-4px); }
        }

        /* Tablet and small desktop styles */
        @media (min-width: 768px) {
            .display-container {
                padding: 20px;
            }

            .main-display {
                grid-template-columns: 1fr 1fr;
                gap: 25px;
            }

            .now-serving {
                order: 1;
            }

            .waiting-list {
                order: 2;
            }

            .last-called {
                order: 3;
                grid-column: 1 / -1;
            }

            .ticker {
                order: 4;
                grid-column: 1 / -1;
            }

            .teller-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }

            .waiting-numbers {
                grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
                gap: 15px;
                max-height: 400px;
            }

            .voice-indicator {
                top: 20px;
                right: 20px;
                padding: 10px 20px;
            }
        }

        /* Large desktop styles */
        @media (min-width: 1200px) {
            .display-container {
                padding: 30px;
                max-width: 1400px;
                margin: 0 auto;
            }

            .main-display {
                gap: 30px;
            }

            .now-serving,
            .waiting-list {
                padding: 30px;
            }

            .teller-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 25px;
            }

            .teller-window {
                min-height: 160px;
                padding: 20px;
            }

            .waiting-numbers {
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            }
        }

        /* Ultra-wide desktop styles */
        @media (min-width: 1600px) {
            .main-display {
                grid-template-columns: 2fr 1fr;
            }

            .teller-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Custom scrollbar for webkit browsers */
        .waiting-numbers::-webkit-scrollbar {
            width: 8px;
        }

        .waiting-numbers::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
            border-radius: 4px;
        }

        .waiting-numbers::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 4px;
        }

        .waiting-numbers::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* Print styles */
        @media print {
            body {
                background: white !important;
                color: black !important;
            }

            .voice-indicator {
                display: none !important;
            }

            .ticker {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="voice-indicator" id="voiceIndicator">
        🔊 Calling Number...
    </div>

    <div class="display-container">
        <div class="header">
            <h1>SCHOOL QUEUING SYSTEM</h1>
            <div class="datetime" id="datetime"></div>
        </div>

        <div class="main-display">
            <div class="now-serving">
                <h2>NOW SERVING</h2>
                <div class="teller-grid">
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
                        <div class="teller-window <?php echo $currentQueue ? 'active' : 'empty'; ?>">
                            <h3><?php echo htmlspecialchars($teller['teller_name']); ?></h3>
                            <?php if ($currentQueue): ?>
                                <div class="queue-number"><?php echo $currentQueue['queue_number']; ?></div>
                                <div class="student-name"><?php echo htmlspecialchars($currentQueue['student_name']); ?></div>
                                <div class="purpose"><?php echo htmlspecialchars($currentQueue['purpose']); ?></div>
                            <?php else: ?>
                                <div class="queue-number">---</div>
                                <div class="student-name">Available</div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="waiting-list">
                <h2>WAITING LIST</h2>
                <div class="waiting-numbers">
                    <?php foreach (array_slice($waitingQueue, 0, 20) as $queue): ?>
                        <div class="waiting-number"><?php echo $queue['queue_number']; ?></div>
                    <?php endforeach; ?>
                    <?php if (empty($waitingQueue)): ?>
                        <div class="waiting-number" style="grid-column: 1 / -1; color: #7f8c8d;">No one waiting</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="last-called">
                <h3>LAST CALLED NUMBER</h3>
                <div class="number"><?php echo $lastCalledNumber; ?></div>
            </div>

            <div class="ticker">
                <div class="ticker-text">
                    📢 Please wait for your number to be called • Present your ID and documents • Follow health protocols • Thank you for your patience
                </div>
            </div>
        </div>
    </div>

    <script>
        // Update datetime
        function updateDateTime() {
            const now = new Date();
            const options = {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };
            document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
        }

        // Voice announcement function
        function announceNumber(number, tellerName) {
            const voiceIndicator = document.getElementById('voiceIndicator');
            voiceIndicator.style.display = 'block';
            
            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance();
                utterance.text = `Number ${number.split('').join(' ')}, please proceed to ${tellerName}`;
                utterance.rate = 0.8;
                utterance.pitch = 1;
                utterance.volume = 1;

                // Try to use a clearer voice
                const voices = speechSynthesis.getVoices();
                const preferredVoice = voices.find(voice => 
                    voice.name.includes('Google') || 
                    voice.name.includes('Microsoft') || 
                    voice.lang.includes('en')
                );

                if (preferredVoice) {
                    utterance.voice = preferredVoice;
                }

                utterance.onend = function() {
                    setTimeout(() => {
                        voiceIndicator.style.display = 'none';
                    }, 1000);
                };

                speechSynthesis.speak(utterance);
            } else {
                setTimeout(() => {
                    voiceIndicator.style.display = 'none';
                }, 3000);
            }
        }

        // Check for new calls
        let lastCalledNumber = '<?php echo $lastCalledNumber; ?>';
        
        function checkForNewCalls() {
            fetch('ajax_check_calls.php')
                .then(response => response.json())
                .then(data => {
                    if (data.last_called_number !== lastCalledNumber) {
                        lastCalledNumber = data.last_called_number;
                        
                        // Find the teller for this number
                        if (data.current_serving && data.current_serving.length > 0) {
                            const newCall = data.current_serving.find(serving => 
                                serving.queue_number === data.last_called_number
                            );
                            
                            if (newCall) {
                                announceNumber(newCall.queue_number, newCall.teller_name);
                            }
                        }
                        
                        // Refresh the page to update display
                        setTimeout(() => {
                            location.reload();
                        }, 5000);
                    }
                })
                .catch(error => {
                    console.error('Error checking for new calls:', error);
                });
        }

        // Optimize performance for mobile devices
        function optimizeForDevice() {
            const isMobile = window.innerWidth <= 767;
            const isLowEndDevice = navigator.hardwareConcurrency <= 4;
            
            if (isMobile || isLowEndDevice) {
                // Reduce animation complexity on mobile/low-end devices
                document.documentElement.style.setProperty('--animation-duration', '4s');
            }
        }

        // Handle orientation changes
        function handleOrientationChange() {
            // Force a layout recalculation after orientation change
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 100);
        }

        // Initialize
        updateDateTime();
        optimizeForDevice();
        setInterval(updateDateTime, 1000);
        setInterval(checkForNewCalls, 3000);

        // Event listeners
        window.addEventListener('orientationchange', handleOrientationChange);
        window.addEventListener('resize', optimizeForDevice);

        // Load voices when available
        if ('speechSynthesis' in window) {
            speechSynthesis.onvoiceschanged = function() {
                // Voices are now loaded
            };
        }

        // Prevent zoom on double tap for better mobile experience
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html>