<?php
require 'config.php';

$category = $_GET['cat'] ?? 'Daily Bonus';
$category = htmlspecialchars($category);

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedDate = htmlspecialchars($selectedDate);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$displayDate = date('d F Y', strtotime($selectedDate));

// Only show tips from today and the last 5 days (6 days total)
$cutoffDate = date('Y-m-d', strtotime('-5 days'));  // e.g., if today is Dec 14, cutoff is Dec 9

$stmt = $pdo->prepare("
    SELECT match_name, pick, odds, league 
    FROM odds 
    WHERE category = ? 
      AND DATE(posted_at) >= ? 
      AND DATE(posted_at) <= ? 
    ORDER BY posted_at DESC
");
$stmt->execute([$category, $cutoffDate, $selectedDate]);
$tips = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Team logos
$teamLogos = [
    'Bayern München' => 'https://upload.wikimedia.org/wikipedia/commons/1/1b/FC_Bayern_M%C3%BCnchen_logo_%282017%29.svg',
    'Sporting CP' => 'https://upload.wikimedia.org/wikipedia/en/0/0a/Sporting_Clube_de_Portugal_%28Logo%29.svg',
    'Monaco' => 'https://upload.wikimedia.org/wikipedia/en/b/ba/AS_Monaco_FC.svg',
    'Galatasaray' => 'https://upload.wikimedia.org/wikipedia/commons/2/20/Galatasaray_Sports_Club_Logo.svg',
    'Atalanta' => 'https://upload.wikimedia.org/wikipedia/en/8/81/Atalanta_BC_logo.svg',
    'Chelsea' => 'https://upload.wikimedia.org/wikipedia/en/c/cc/Chelsea_FC.svg',
    'Barcelona' => 'https://upload.wikimedia.org/wikipedia/en/4/47/FC_Barcelona_%28crest%29.svg',
    'Eintracht Frankfurt' => 'https://upload.wikimedia.org/wikipedia/commons/0/04/Eintracht_Frankfurt_Logo.svg',
    'Inter' => 'https://upload.wikimedia.org/wikipedia/commons/8/89/FC_Internazionale_Milano_2014.svg',
    'Liverpool' => 'https://upload.wikimedia.org/wikipedia/en/0/0c/Liverpool_FC.svg',
    'Arsenal' => 'https://upload.wikimedia.org/wikipedia/en/5/53/Arsenal_FC.svg',
    'Manchester United' => 'https://upload.wikimedia.org/wikipedia/en/7/7a/Manchester_United_FC_crest.svg',
    // Add more as needed
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $category ?> - ProBet Tips</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background:#000; color:#fff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; margin:0; padding-bottom:80px; }
        .header { background:#000; padding:15px; text-align:center; position:relative; border-bottom:1px solid #333; }
        .header h1 { font-size:22px; margin:0; }
        .back { position:absolute; left:15px; top:15px; font-size:24px; color:#34d058; text-decoration:none; }
        .calendar-container { position:absolute; right:15px; top:15px; cursor:pointer; z-index:10; }
        .calendar-icon { font-size:24px; color:#34d058; padding:8px; border-radius:50%; background:#111; transition:0.3s; }
        .calendar-icon:hover { background:#34d058; color:#000; }
        .today { text-align:center; padding:10px; font-size:18px; background:#111; }
        .match-card { background:linear-gradient(135deg, #1a2a1a, #112211); margin:15px; border-radius:15px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.6); }
        .league { background:#0f330f; padding:10px; font-size:14px; text-align:left; padding-left:50px; position:relative; }
        .league::before { content:"★"; position:absolute; left:15px; top:8px; font-size:18px; }
        .heart { position:absolute; right:15px; top:8px; color:#fff; opacity:0.6; }
        .teams { display:flex; align-items:center; justify-content:space-between; padding:20px 15px; background:#111; }
        .team { display:flex; flex-direction:column; align-items:center; width:45%; text-align:center; }
        .team-logo { width:60px; height:60px; border-radius:50%; object-fit:contain; background:#222; margin-bottom:8px; }
        .team-name { margin-top:8px; font-weight:bold; font-size:15px; }
        .time { background:#333; padding:8px 16px; border-radius:20px; font-size:14px; }
        .pick-bar { background:#222; padding:12px; text-align:center; font-size:16px; border-top:1px solid #333; }
        .no-tips { text-align:center; padding:50px 20px; color:#888; font-size:16px; }
        .no-tips a { color:#34d058; text-decoration:none; }
        #datePicker { position:absolute; top:0; left:0; width:100%; height:100%; opacity:0; cursor:pointer; z-index:15; }
    </style>
</head>
<body>

    <div class="header">
        <a href="index.html" class="back">←</a>
        <h1><?= $displayDate ?></h1>
        <div class="calendar-container">
            <div class="calendar-icon">📅</div>
            <input type="date" id="datePicker" value="<?= $selectedDate ?>">
        </div>
    </div>

    <div class="today"><?= $displayDate ?></div>

    <?php if (empty($tips)): ?>
        <div class="no-tips">
            No tips for <?= $displayDate ?>.<br><br>
            Join our Telegram channel for premium daily picks!<br><br>
            <a href="https://t.me/+kZ-sbbXaskA0ZGVk" target="_blank">
                <i class="fab fa-telegram-plane"></i> Join Channel
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($tips as $tip): 
            $matchStr = trim($tip['match_name']);
            $time = '--:--';
            $fullMatch = $matchStr;

            if (preg_match('/^(\d{2}:\d{2})\s+(.*)$/i', $matchStr, $matches)) {
                $time = $matches[1];
                $fullMatch = $matches[2];
            }

            $parts = explode(' vs ', $fullMatch, 2);
            $home = trim($parts[0] ?? 'Home Team');
            $away = trim($parts[1] ?? 'Away Team');

            $homeLogo = $teamLogos[$home] ?? 'https://via.placeholder.com/60?text=' . substr($home, 0, 2);
            $awayLogo = $teamLogos[$away] ?? 'https://via.placeholder.com/60?text=' . substr($away, 0, 2);

            $pickText = match(strtoupper(trim($tip['pick']))) {
                '1' => 'Pick: 1 (Home Win)',
                '2' => 'Pick: 2 (Away Win)',
                'X' => 'Pick: X (Draw)',
                default => 'Pick: ' . htmlspecialchars($tip['pick'])
            };
        ?>
            <div class="match-card">
                <div class="league">
                    <?= htmlspecialchars($tip['league'] ?? 'Unknown League') ?>
                    <span class="heart">♡</span>
                </div>
                <div class="teams">
                    <div class="team">
                        <img src="<?= $homeLogo ?>" alt="<?= htmlspecialchars($home) ?>" class="team-logo" onerror="this.src='https://via.placeholder.com/60?text=?'">
                        <div class="team-name"><?= htmlspecialchars($home) ?></div>
                    </div>
                    <div class="time"><?= htmlspecialchars($time) ?></div>
                    <div class="team">
                        <img src="<?= $awayLogo ?>" alt="<?= htmlspecialchars($away) ?>" class="team-logo" onerror="this.src='https://via.placeholder.com/60?text=?'">
                        <div class="team-name"><?= htmlspecialchars($away) ?></div>
                    </div>
                </div>
                <div class="pick-bar">
                    <?= $pickText ?> @ <?= number_format((float)$tip['odds'], 2) ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <script>
        const datePicker = document.getElementById('datePicker');
        const calendarContainer = document.querySelector('.calendar-container');

        calendarContainer.addEventListener('click', (e) => {
            e.stopPropagation();
            datePicker.showPicker();
        });

        datePicker.addEventListener('change', function() {
            const newDate = this.value;
            if (newDate) {
                const url = new URL(window.location);
                url.searchParams.set('date', newDate);
                window.location.href = url.toString();
            }
        });
    </script>

</body>
</html>