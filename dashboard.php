<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}
require 'config.php';

// Handle fixture + odds fetch
if (isset($_GET['action']) && $_GET['action'] === 'fetch_fixtures_odds') {
    $apiKey = '39ec4a39f4e7a668f56c78d717abbf71';
    $date = $_GET['date'] ?? date('Y-m-d');

    $fixturesUrl = "https://v3.football.api-sports.io/fixtures?date=$date&timezone=UTC";
    $oddsUrl = "https://v3.football.api-sports.io/odds?date=$date&timezone=UTC";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["x-apisports-key: $apiKey"]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    // Fetch fixtures
    curl_setopt($ch, CURLOPT_URL, $fixturesUrl);
    $fixturesResponse = curl_exec($ch);
    $fixturesData = json_decode($fixturesResponse, true);

    // Fetch odds
    curl_setopt($ch, CURLOPT_URL, $oddsUrl);
    $oddsResponse = curl_exec($ch);
    $oddsData = json_decode($oddsResponse, true);

    curl_close($ch);

    if (!$fixturesData || !$oddsData) {
        header('Content-Type: application/json');
        echo json_encode(['response' => [], 'error' => 'Failed to fetch data']);
        exit;
    }

    $fixtures = $fixturesData['response'] ?? [];
    $allOdds = $oddsData['response'] ?? [];

    // Map odds by fixture ID
    $oddsMap = [];
    foreach ($allOdds as $oddEntry) {
        $fixtureId = $oddEntry['fixture']['id'];
        $oddsMap[$fixtureId] = $oddEntry['bookmakers'][0]['bets'] ?? []; // First bookmaker (e.g., Bet365)
    }

    // Merge odds into fixtures
    foreach ($fixtures as &$f) {
        $fixtureId = $f['fixture']['id'];
        $f['odds'] = $oddsMap[$fixtureId] ?? [];
    }

    header('Content-Type: application/json');
    echo json_encode(['response' => $fixtures]);
    exit;
}

// Handle bulk delete
if (isset($_POST['bulk_delete']) && is_array($_POST['bulk_delete'])) {
    $ids = array_map('intval', $_POST['bulk_delete']);
    if (!empty($ids)) {
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("DELETE FROM odds WHERE id IN ($placeholders)");
        $stmt->execute($ids);
    }
    echo json_encode(['success' => true]);
    exit;
}

// Handle single delete
if (isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM odds WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// Handle edit
if (isset($_POST['edit_id'])) {
    $id = (int)$_POST['edit_id'];
    $match = trim($_POST['match'] ?? '');
    $league = trim($_POST['league'] ?? '');
    $pick = trim($_POST['pick'] ?? '');
    $odds = $_POST['odds'] ?? '';

    if ($match && $league && $pick && is_numeric($odds)) {
        $stmt = $pdo->prepare("UPDATE odds SET match_name = ?, league = ?, pick = ?, odds = ? WHERE id = ?");
        $success = $stmt->execute([$match, $league, $pick, $odds, $id]);
        echo json_encode(['success' => $success]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
    }
    exit;
}

// Fetch all tips
$stmt = $pdo->query("SELECT * FROM odds ORDER BY posted_at DESC");
$allTips = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#111; color:#fff; font-family:Arial, sans-serif; display:flex; min-height:100vh; }
        .sidebar { width:250px; background:#1e1e1e; padding:20px; border-right:1px solid #333; position:fixed; height:100%; overflow-y:auto; }
        .sidebar h2 { color:#34d058; margin-bottom:30px; text-align:center; }
        .sidebar ul { list-style:none; }
        .sidebar li { margin:15px 0; }
        .sidebar a { color:#fff; text-decoration:none; display:block; padding:12px; border-radius:10px; transition:0.3s; }
        .sidebar a:hover, .sidebar a.active { background:#34d058; color:#000; }
        .main { margin-left:250px; flex:1; padding:30px; overflow-y:auto; }
        .card { background:#1e1e1e; padding:25px; border-radius:15px; margin-bottom:30px; box-shadow:0 0 20px rgba(52,208,88,0.1); }
        h3 { color:#34d058; margin-bottom:20px; }
        input, select, button { width:100%; padding:14px; margin:10px 0; background:#222; color:#fff; border:none; border-radius:12px; font-size:16px; }
        button { background:#34d058; color:#000; font-weight:bold; cursor:pointer; }
        button:hover { background:#2ab048; }
        button.bulk { background:#0066ff; }
        button.single-post { background:#ffaa00; color:#000; }
        button.delete { background:#ff4444; }
        button.edit { background:#ffaa00; color:#000; }
        button.bulk-delete { background:#c41e3a; }
        #message { padding:15px; margin:20px 0; border-radius:10px; text-align:center; font-weight:bold; }
        .success { background:rgba(52,208,88,0.2); color:#34d058; }
        .error { background:rgba(255,107,107,0.2); color:#ff6b6b; }
        .loading { background:rgba(0,102,255,0.2); color:#0066ff; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:12px; border-bottom:1px solid #333; text-align:left; vertical-align:middle; }
        th { background:#222; }
        tr:hover { background:#333; }
        .team-logo { width:40px; height:40px; object-fit:contain; border-radius:8px; background:#000; margin-right:10px; }
        .team-cell { display:flex; align-items:center; }
        .selected-match { background:#222; padding:20px; margin:15px 0; border-radius:10px; }
        .selected-match .form-row { display:grid; grid-template-columns:1fr 1fr 1fr 1fr auto; gap:10px; align-items:end; margin-top:10px; }
        .tip-item { background:#222; padding:15px; margin:15px 0; border-radius:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; }
        .tip-info { flex:1; min-width:250px; }
        .tip-actions { display:flex; gap:10px; flex-wrap:wrap; }
        .edit-form { display:none; background:#333; padding:15px; margin-top:10px; border-radius:10px; width:100%; }
        .logout { margin-top:auto; padding-top:30px; text-align:center; }
        .logout a { color:#888; text-decoration:none; }
        input[type="checkbox"] { width:auto; margin:0 10px 0 0; vertical-align:middle; }
        .odds-info { font-size:14px; color:#aaa; margin-top:5px; }
        .searchable-select { position:relative; }
        .searchable-select input { width:100%; }
        .searchable-select .options { position:absolute; top:100%; left:0; right:0; background:#222; max-height:200px; overflow-y:auto; z-index:10; display:none; }
        .searchable-select .options div { padding:10px; cursor:pointer; }
        .searchable-select .options div:hover { background:#34d058; color:#000; }
        @media (max-width: 768px) {
            body { flex-direction:column; }
            .sidebar { width:100%; height:auto; position:relative; border-right:none; border-bottom:1px solid #333; }
            .main { margin-left:0; padding:20px; }
            .selected-match .form-row { grid-template-columns:1fr; }
            .tip-item { flex-direction:column; align-items:flex-start; }
            .tip-actions { width:100%; justify-content:flex-start; }
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <ul>
            <li><a href="#" class="active" onclick="showSection('manual')">Manual Entry</a></li>
            <li><a href="#" onclick="showSection('fixtures')">Load Fixtures + Odds</a></li>
            <li><a href="#" onclick="showSection('bulk')">Bulk Post</a></li>
            <li><a href="#" onclick="showSection('manage')">Manage Tips</a></li>
            <li class="logout"><a href="logout.php">Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main">
        <div id="message"></div>

        <!-- Manual Entry -->
        <div id="manual" class="card">
            <h3>Post Tip Manually</h3>
            <form id="postForm">
                <select id="category" required>
                    <option value="">Select Category</option>
                    <option>Over/Under</option>
                    <option>BTTS</option>
                    <option>Daily Bonus</option>
                    <option>Daily 2 Odds</option>
                    <option>Home/Away</option>
                    <option>Extra Picks</option>
                </select>
                <input type="text" id="match" placeholder="Match (e.g., 20:45 Team A vs Team B)" required>
                <input type="text" id="league" placeholder="League (e.g., Premier League)" required>
                <div class="searchable-select">
                    <input type="text" placeholder="Search Pick..." oninput="filterOptions(this)" onclick="toggleOptions(this)">
                    <select id="pick" required style="display:none;">
                        <option value="">Select Pick</option>
                        <optgroup label="Match Winner">
                            <option value="1">1 (Home Win)</option>
                            <option value="X">X (Draw)</option>
                            <option value="2">2 (Away Win)</option>
                        </optgroup>
                        <optgroup label="Goals">
                            <option value="Over 0.5">Over 0.5</option>
                            <option value="Over 1.5">Over 1.5</option>
                            <option value="Over 2.5">Over 2.5</option>
                            <option value="Over 3.5">Over 3.5</option>
                            <option value="Under 2.5">Under 2.5</option>
                            <option value="Under 3.5">Under 3.5</option>
                        </optgroup>
                        <optgroup label="BTTS">
                            <option value="BTTS Yes">BTTS Yes</option>
                            <option value="BTTS No">BTTS No</option>
                        </optgroup>
                        <optgroup label="Handicap">
                            <option value="Home -1">Home -1</option>
                            <option value="Away -1">Away -1</option>
                            <option value="Home +1">Home +1</option>
                            <option value="Away +1">Away +1</option>
                        </optgroup>
                        <optgroup label="Corners">
                            <option value="Over 8.5 Corners">Over 8.5 Corners</option>
                            <option value="Over 9.5 Corners">Over 9.5 Corners</option>
                            <option value="Under 10.5 Corners">Under 10.5 Corners</option>
                        </optgroup>
                        <optgroup label="Cards">
                            <option value="Over 4.5 Cards">Over 4.5 Cards</option>
                            <option value="Under 5.5 Cards">Under 5.5 Cards</option>
                        </optgroup>
                    </select>
                    <div class="options"></div>
                </div>
                <input type="number" step="0.01" id="odds" placeholder="Odds (e.g., 1.85)" required>
                <button type="submit">Post Odds</button>
            </form>
        </div>

        <!-- Load Fixtures + Odds -->
        <div id="fixtures" class="card" style="display:none;">
            <h3>Load Real Fixtures with Live Odds</h3>
            <button onclick="loadFixtures()">Load Fixtures & Odds for Selected Date</button>
            <input type="date" id="fixtureDate" value="<?= date('Y-m-d') ?>">
            <div id="fixturesTable" style="margin-top:20px; display:none;">
                <h3>Select Matches for Bulk Post</h3>
                <button class="bulk" onclick="prepareBulkPost()">Add Selected to Bulk Post</button>
                <table>
                    <thead>
                        <tr>
                            <th>Select</th>
                            <th>Time</th>
                            <th>League</th>
                            <th>Home</th>
                            <th>Away</th>
                            <th>Odds Info</th>
                        </tr>
                    </thead>
                    <tbody id="fixturesBody"></tbody>
                </table>
            </div>
        </div>

        <!-- Bulk Post -->
        <div id="bulk" class="card" style="display:none;">
            <h3>Bulk Post - Customize & Post</h3>
            <div id="bulkMatchesList"></div>
            <button onclick="postBulk()" id="postBulkBtn" style="display:none;">Post All Tips</button>
        </div>

        <!-- Manage Tips -->
        <div id="manage" class="card" style="display:none;">
            <h3>Manage Posted Tips</h3>
            <form id="bulkDeleteForm">
                <button type="submit" class="bulk-delete">Bulk Delete Selected</button>
                <div id="tipsList">
                    <?php if (empty($allTips)): ?>
                        <p>No tips posted yet.</p>
                    <?php else: ?>
                        <?php foreach ($allTips as $tip): ?>
                            <div class="tip-item">
                                <div class="tip-info">
                                    <input type="checkbox" name="bulk_delete[]" value="<?= $tip['id'] ?>">
                                    <strong><?= htmlspecialchars($tip['match_name']) ?></strong><br>
                                    League: <?= htmlspecialchars($tip['league']) ?><br>
                                    Pick: <?= htmlspecialchars($tip['pick']) ?> @ <?= $tip['odds'] ?><br>
                                    Category: <?= htmlspecialchars($tip['category']) ?> | Posted: <?= $tip['posted_at'] ?>
                                </div>
                                <div class="tip-actions">
                                    <button class="edit" onclick="toggleEdit(<?= $tip['id'] ?>)">Edit</button>
                                    <button class="delete" onclick="deleteTip(<?= $tip['id'] ?>)">Delete</button>
                                </div>
                                <div id="editForm<?= $tip['id'] ?>" class="edit-form">
                                    <input type="text" id="editMatch<?= $tip['id'] ?>" value="<?= htmlspecialchars($tip['match_name']) ?>">
                                    <input type="text" id="editLeague<?= $tip['id'] ?>" value="<?= htmlspecialchars($tip['league']) ?>">
                                    <div class="searchable-select">
                                        <input type="text" placeholder="Search Pick..." oninput="filterOptions(this)" onclick="toggleOptions(this)">
                                        <select id="editPick<?= $tip['id'] ?>">
                                            <!-- Same options as above -->
                                            <option value="">Select Pick</option>
                                            <optgroup label="Match Winner">
                                                <option value="1">1 (Home Win)</option>
                                                <option value="X">X (Draw)</option>
                                                <option value="2">2 (Away Win)</option>
                                            </optgroup>
                                            <!-- ... repeat wide options ... -->
                                        </select>
                                        <div class="options"></div>
                                    </div>
                                    <input type="number" step="0.01" id="editOdds<?= $tip['id'] ?>" value="<?= $tip['odds'] ?>">
                                    <button onclick="saveEdit(<?= $tip['id'] ?>)">Save Changes</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Navigation
        function showSection(section) {
            document.querySelectorAll('.card').forEach(card => card.style.display = 'none');
            document.getElementById(section).style.display = 'block';
            document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
            document.querySelector(`.sidebar a[onclick="showSection('${section}')"]`).classList.add('active');
        }

        showSection('manual');

        let selectedFixtures = [];

        async function loadFixtures() {
            const date = document.getElementById('fixtureDate').value;
            document.getElementById('fixturesTable').style.display = 'block';
            document.getElementById('message').textContent = 'Loading fixtures + odds (10-30 seconds)...';
            document.getElementById('message').className = 'loading';

            try {
                const res = await fetch(`dashboard.php?action=fetch_fixtures_odds&date=${date}`);
                const data = await res.json();

                if (!data.response || data.response.length === 0) {
                    document.getElementById('fixturesBody').innerHTML = '<tr><td colspan="6">No fixtures or odds found</td></tr>';
                    document.getElementById('message').textContent = 'No matches today';
                    return;
                }

                document.getElementById('fixturesBody').innerHTML = data.response.map(f => {
                    const time = new Date(f.fixture.date).toLocaleTimeString('en-GB', {hour:'2-digit', minute:'2-digit'});
                    const league = f.league.name;
                    const home = f.teams.home.name;
                    const away = f.teams.away.name;
                    const fullMatch = `${time} ${home} vs ${away}`;

                    const homeLogo = f.teams.home.logo || 'https://via.placeholder.com/40?text=H';
                    const awayLogo = f.teams.away.logo || 'https://via.placeholder.com/40?text=A';

                    let oddsInfo = 'No odds';
                    if (f.odds && f.odds.length > 0) {
                        const parts = [];
                        f.odds.forEach(bet => {
                            bet.values.forEach(v => {
                                parts.push(`${v.value}: ${v.odd}`);
                            });
                        });
                        oddsInfo = parts.join(' | ');
                    }

                    return `<tr>
                        <td><input type="checkbox" onchange="toggleSelect('${fullMatch}', '${league}', '${JSON.stringify(f.odds || [])}', this.checked)"></td>
                        <td>${time}</td>
                        <td>${league}</td>
                        <td class="team-cell"><img src="${homeLogo}" class="team-logo">${home}</td>
                        <td class="team-cell"><img src="${awayLogo}" class="team-logo">${away}</td>
                        <td class="odds-info">${oddsInfo}</td>
                    </tr>`;
                }).join('');

                document.getElementById('message').textContent = `Loaded ${data.response.length} fixtures with odds!`;
                document.getElementById('message').className = 'success';
            } catch {
                document.getElementById('message').textContent = 'Error loading fixtures/odds';
                document.getElementById('message').className = 'error';
            }
        }

        function toggleSelect(match, league, oddsJson, checked) {
            const odds = oddsJson ? JSON.parse(oddsJson) : [];
            if (checked) {
                if (!selectedFixtures.find(f => f.match === match)) selectedFixtures.push({match, league, odds});
            } else {
                selectedFixtures = selectedFixtures.filter(f => f.match !== match);
            }
        }

        function prepareBulkPost() {
            if (selectedFixtures.length === 0) {
                alert('Select at least one match');
                return;
            }

            const list = document.getElementById('bulkMatchesList');
            list.innerHTML = '<h3>Bulk Post - Customize Each Match</h3>';

            selectedFixtures.forEach((f, i) => {
                const div = document.createElement('div');
                div.className = 'selected-match';
                div.innerHTML = `
                    <strong>${f.match}</strong> - ${f.league}
                    <div class="form-row">
                        <select id="cat${i}" required>
                            <option value="">Category</option>
                            <option>Over/Under</option>
                            <option>BTTS</option>
                            <option>Daily Bonus</option>
                            <option>Daily 2 Odds</option>
                            <option>Home/Away</option>
                            <option>Extra Picks</option>
                        </select>
                        <div class="searchable-select">
                            <input type="text" placeholder="Search Pick..." oninput="filterOptions(this)" onclick="toggleOptions(this)">
                            <select id="pick${i}" required>
                                <option value="">Select Pick</option>
                                <optgroup label="Match Winner">
                                    <option value="1">1 (Home Win)</option>
                                    <option value="X">X (Draw)</option>
                                    <option value="2">2 (Away Win)</option>
                                </optgroup>
                                <optgroup label="Goals">
                                    <option value="Over 0.5">Over 0.5</option>
                                    <option value="Over 1.5">Over 1.5</option>
                                    <option value="Over 2.5">Over 2.5</option>
                                    <option value="Over 3.5">Over 3.5</option>
                                    <option value="Under 2.5">Under 2.5</option>
                                    <option value="Under 3.5">Under 3.5</option>
                                </optgroup>
                                <optgroup label="BTTS">
                                    <option value="BTTS Yes">BTTS Yes</option>
                                    <option value="BTTS No">BTTS No</option>
                                </optgroup>
                                <optgroup label="Handicap">
                                    <option value="Home -1">Home -1</option>
                                    <option value="Away -1">Away -1</option>
                                    <option value="Home +1">Home +1</option>
                                    <option value="Away +1">Away +1</option>
                                </optgroup>
                                <optgroup label="Corners">
                                    <option value="Over 8.5 Corners">Over 8.5 Corners</option>
                                    <option value="Over 9.5 Corners">Over 9.5 Corners</option>
                                    <option value="Under 10.5 Corners">Under 10.5 Corners</option>
                                </optgroup>
                                <optgroup label="Cards">
                                    <option value="Over 4.5 Cards">Over 4.5 Cards</option>
                                    <option value="Under 5.5 Cards">Under 5.5 Cards</option>
                                </optgroup>
                            </select>
                            <div class="options"></div>
                        </div>
                        <input type="number" step="0.01" id="odds${i}" placeholder="Odds" required>
                        <button type="button" class="single-post" onclick="postSingle(${i})">Post This Match</button>
                    </div>
                `;
                list.appendChild(div);
            });

            document.getElementById('postBulkBtn').style.display = 'block';
            showSection('bulk');
        }

        // Searchable select functions
        function toggleOptions(input) {
            const select = input.nextElementSibling;
            const options = input.parentElement.querySelector('.options');
            options.innerHTML = '';
            Array.from(select.options).forEach(opt => {
                if (opt.value) {
                    const div = document.createElement('div');
                    div.textContent = opt.textContent || opt.innerText;
                    div.onclick = () => {
                        select.value = opt.value;
                        input.value = opt.textContent || opt.innerText;
                        options.style.display = 'none';
                    };
                    options.appendChild(div);
                }
            });
            options.style.display = options.style.display === 'block' ? 'none' : 'block';
        }

        function filterOptions(input) {
            const filter = input.value.toLowerCase();
            const select = input.nextElementSibling;
            const options = input.parentElement.querySelector('.options');
            options.innerHTML = '';
            Array.from(select.options).forEach(opt => {
                if (opt.value && (opt.textContent || opt.innerText).toLowerCase().includes(filter)) {
                    const div = document.createElement('div');
                    div.textContent = opt.textContent || opt.innerText;
                    div.onclick = () => {
                        select.value = opt.value;
                        input.value = opt.textContent || opt.innerText;
                        options.style.display = 'none';
                    };
                    options.appendChild(div);
                }
            });
            options.style.display = 'block';
        }

        // Close options when clicking outside
        document.addEventListener('click', e => {
            if (!e.target.closest('.searchable-select')) {
                document.querySelectorAll('.options').forEach(o => o.style.display = 'none');
            }
        });

        // Rest of the script (postSingle, postBulk, manual post, delete, edit) remains the same as previous version

        async function postSingle(index) {
            const category = document.getElementById(`cat${index}`).value;
            const pick = document.getElementById(`pick${index}`).value;
            const odds = document.getElementById(`odds${index}`).value;

            if (!category || !pick || !odds) {
                alert('Please fill category, pick, and odds');
                return;
            }

            const f = selectedFixtures[index];

            const data = {
                category,
                match: f.match,
                league: f.league,
                pick,
                odds
            };

            const res = await fetch('post_odds.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            });
            const json = await res.json();

            if (json.success) {
                alert('Match posted successfully!');
                document.querySelectorAll('.selected-match')[index].innerHTML += '<strong style="color:#34d058;"> — Posted!</strong>';
            } else {
                alert('Error posting match');
            }
        }

        async function postBulk() {
            let posted = 0;
            for (let i = 0; i < selectedFixtures.length; i++) {
                const category = document.getElementById(`cat${i}`).value;
                const pick = document.getElementById(`pick${i}`).value;
                const odds = document.getElementById(`odds${i}`).value;

                if (!category || !pick || !odds) continue;

                const data = {
                    category,
                    match: selectedFixtures[i].match,
                    league: selectedFixtures[i].league,
                    pick,
                    odds
                };

                const res = await fetch('post_odds.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const json = await res.json();
                if (json.success) posted++;
            }

            alert(`Bulk post complete! ${posted} tips posted.`);
            selectedFixtures = [];
            location.reload();
        }

        // Manual post, bulk delete, single delete, edit functions remain unchanged

    </script>
</body>
</html>