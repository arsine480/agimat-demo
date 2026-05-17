<?php
//initialize and start session
session_start();
//connect to database
require 'db.php';

//form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    //login
    if ($action === 'login') {
        $user_input = $_POST['username'] ?? '';
        $pass_input = $_POST['password'] ?? '';
        
        //search 
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $user_input); 
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && $user['password'] === $pass_input) {
            $_SESSION['current_user_id'] = $user['id'];
            $_SESSION['current_user_name'] = $user['name'];
            header("Location: ?page=inbox");
            exit;
        } else {
            $error = "Invalid credentials. Try 'juan' and 'pass123'.";
        }
    }

    if ($action === 'logout') {
        session_destroy();
        header("Location: ?page=login");
        exit;
    }

    if ($action === 'report_number') {
        $phone = htmlspecialchars($_POST['phone']);
        $comment = htmlspecialchars($_POST['comment'] ?? '');
        
        $reason = !empty($comment) ? $comment : 'Manually flagged by user';
        
        $stmt = $conn->prepare("INSERT INTO reports (phone, reason) VALUES (?, ?) ON DUPLICATE KEY UPDATE reason = ?");
        $stmt->bind_param("sss", $phone, $reason, $reason);
        $stmt->execute();
        
        $stmt = $conn->prepare("UPDATE messages SET is_spam = 1 WHERE phone = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();

        header("Location: ?page=settings&msg=Number+Flagged");
        exit;
    }

    if ($action === 'add_contact') {
        $name = htmlspecialchars($_POST['name'] ?? '');
        $phone = htmlspecialchars($_POST['phone'] ?? '');
        $user_id = $_SESSION['current_user_id'];
        
        if (!empty($name) && !empty($phone)) {
            $initial = strtoupper(substr($name, 0, 1));
            $colors = ['blue', 'green', 'teal', 'purple', 'orange', 'pink'];
            $color = $colors[array_rand($colors)];
            
            $stmt = $conn->prepare("INSERT INTO contacts (user_id, name, phone, initial, color) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $user_id, $name, $phone, $initial, $color);
            $stmt->execute();
            
            header("Location: ?page=contacts&msg=Contact+Saved");
            exit;
        }
    }
}

$page = $_GET['page'] ?? 'login';
if (!isset($_SESSION['current_user_id']) && $page !== 'login') {
    header("Location: ?page=login");
    exit;
}

function renderBottomNav($activePage) {
    $navs = [
        'inbox' => [
            'label' => 'Inbox', 
            'image' => 'inbox.png' 
        ],
        'contacts' => [
            'label' => 'Contacts', 
            'image' => 'contacts.png' 
        ],
        'settings' => [
            'label' => 'Settings', 
            'image' => 'settings.png' 
        ]
    ];
    
    echo '<div class="bottom-nav">';
    
    foreach ($navs as $key => $nav) {
        $activeClass = $key === $activePage ? 'active' : '';
        
        echo "<a class='nav-item {$activeClass}' href='?page={$key}'>
                <img src='{$nav['image']}' width='22' height='22' alt='{$nav['label']} Icon'>
                <span>{$nav['label']}</span>
              </a>";
    }
    
    echo '</div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AGIMAT — Messaging App</title>
  

  <link rel="stylesheet" href="style.css">
  
  <style>
      .action-form { background: var(--bg-input); padding: 12px; border-radius: 12px; margin-bottom: 16px; border: 1px solid var(--border); }
      .action-form input { width: 100%; padding: 8px; margin-bottom: 8px; border: 1px solid var(--border); border-radius: 6px; font-family: 'Inter'; font-size: 12px;}
      .action-form button { width: 100%; padding: 8px; background: var(--blue); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer;}
      .action-form.danger button { background: var(--red); }
  </style>
</head>
<body>
  <div class="phone-frame">
    <div class="status-bar">
      <span id="status-time"><?= date('h:i A') ?></span>
      <div class="icons">
        <img src="wifi-signal.png" width="10" height="10" alt="Wifi">
        <img src="phone.png" width="20" height="20" alt="Signal">  
      </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
      <div style="background:var(--green);color:white;text-align:center;font-size:12px;padding:4px;"><?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>

    <?php if ($page === 'login'): ?>
  
    <div class="login-wrapper">
      <div class="logo-container">
        <div class="logo big"> <img src="logo.svg" alt="AGIMAT Logo" width="100" height="100"> </div>
        <div class="logo-text">AGIMAT</div>
      </div>
      
      <?php if(isset($error)) echo "<div style='color:red;font-size:12px;'>$error</div>"; ?>

      <form class="login-form" method="POST" action="?page=login">
        <input type="hidden" name="action" value="login">
        <div class="input-group">
          <img src="user.png" width="15" height="15" style="position:absolute; left:14px; top:50%; transform:translateY(-50%);" alt="User Icon">
          <input type="text" name="username" placeholder="Username (use 'juan')" value="juan" autocomplete="off" required>
        </div>
        <div class="input-group">
          <img src="lock.png" width="15" height="15" style="position:absolute; left:14px; top:50%; transform:translateY(-50%);" alt="Lock Icon">
          <input type="password" name="password" placeholder="Password (use 'pass123')" value="pass123" required>
        </div>
        <button type="submit" class="btn btn-primary">Log In</button>
      </form>
    </div>

    <?php elseif ($page === 'inbox'): ?>
    
    <div class="header">
      <div class="logo-container" style="flex-direction:row;gap:10px;">
        <div class="logo" style="width:34px;height:34px;font-size:15px;border-radius:10px;"> <img src="logo.svg" width="34" height="34"></div>
        <h1>Inbox</h1>
      </div>
    </div>
    <div class="page-content">

      <div class="section-label">Recent Messages</div>
      <?php 
     
      $stmt = $conn->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY id DESC");
      $stmt->bind_param("i", $_SESSION['current_user_id']);
      $stmt->execute();
      $result = $stmt->get_result();
      $messages = $result->fetch_all(MYSQLI_ASSOC);
      
      $spamCount = 0;

      foreach($messages as $msg): 
          if ($msg['is_spam']) { $spamCount++; }
          $isSpam = $msg['is_spam'] ? 'spam' : '';
          $styleOverride = $msg['is_spam'] ? 'background:rgba(127,29,29,.15);border:1px solid rgba(239,68,68,.2);border-radius:16px;' : '';
          $avatarClass = $msg['is_spam'] ? 'red-bg' : 'blue';
          $initial = $msg['is_spam'] ? '!' : substr($msg['sender_name'], 0, 1);
      ?>
          <div class="chat-item <?= $isSpam ?>" style="<?= $styleOverride ?>">
            <div class="avatar <?= $avatarClass ?>"><?= htmlspecialchars($initial) ?></div>
            <div class="chat-info">
              <div class="chat-name" style="<?= $msg['is_spam'] ? 'color:#fca5a5;' : '' ?>">
                <?= htmlspecialchars($msg['sender_name']) ?> 
                <?= $msg['is_spam'] ? '<span class="scammer-tag">Potential Scam</span>' : '' ?>
              </div>
              <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($msg['text']) ?></div>
            </div>
            <div class="chat-meta">
              <span class="chat-time" style="<?= $msg['is_spam'] ? 'color:#f87171;' : '' ?>"><?= htmlspecialchars($msg['time_received']) ?></span>
              <?= $msg['is_spam'] ? '<span class="spam-tag">SPAM</span>' : '<span class="safe-tag">Safe</span>' ?>
            </div>
          </div>
      <?php endforeach; ?>

      <?php if ($spamCount > 0): ?>
      <div style="background:rgba(127,29,29,.2);border:1px solid rgba(239,68,68,.25);border-radius:14px;padding:12px 16px;margin-top:10px;display:flex;align-items:flex-start;gap:10px;">
        <span style="font-size:20px;">🛡️</span>
        <div>
          <div style="font-size:13px;font-weight:700;color:#fca5a5;">AGIMAT Spam Shield</div>
          <div style="font-size:11px;color:#8b949e;margin-top:4px;line-height:1.5;">
            <?= $spamCount ?> message(s) automatically detected as spam and flagged.
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php renderBottomNav('inbox'); ?>

    <?php elseif ($page === 'contacts'): ?>
  
    <div class="header">
      <div class="logo-container" style="flex-direction:row;gap:10px;">
        <div class="logo" style="width:34px;height:34px;font-size:15px;border-radius:10px;"> <img src="logo.svg" width="34" height="34"></div>
        <h1>Contacts</h1>
      </div>
    </div>
    <div class="page-content">
    
    <form class="action-form" method="POST" action="?page=contacts" style="margin-top: 10px;">
          <input type="hidden" name="action" value="add_contact">
          <div style="font-size:12px;font-weight:bold;color:var(--text-primary);margin-bottom:8px;">Add New Contact</div>
          <input type="text" name="name" placeholder="Contact Name (e.g. Maria Clara)" required>
          <input type="text" name="phone" placeholder="Phone Number (e.g. 09123456789)" required>
          <button type="submit" style="background: var(--green);">Save Contact</button>
    </form>
      
      <div class="section-label">Your Directory</div>
      <?php 

      $stmt = $conn->prepare("
          SELECT c.*, r.reason AS report_reason 
          FROM contacts c 
          LEFT JOIN reports r ON c.phone = r.phone 
          WHERE c.user_id = ?
      ");
      $stmt->bind_param("i", $_SESSION['current_user_id']);
      $stmt->execute();
      $result = $stmt->get_result();
      $contacts = $result->fetch_all(MYSQLI_ASSOC);

      foreach($contacts as $c): 
          $isReported = !empty($c['report_reason']);
          $styleOverride = $isReported ? 'background:rgba(127,29,29,.15);border:1px solid rgba(239,68,68,.2);border-radius:16px;' : '';
      ?>
          <div class="contact-item <?= $isReported ? 'scammer' : '' ?>" style="<?= $styleOverride ?>">
            <div class="avatar <?= $isReported ? 'red-bg' : htmlspecialchars($c['color']) ?>">
              <?= htmlspecialchars($isReported ? '?' : $c['initial']) ?>
            </div>
            <div class="contact-info">
              <div class="contact-name">
                <?= htmlspecialchars($c['name']) ?> 
                <?= $isReported ? '<span class="scammer-tag">! Scammer</span>' : '' ?>
              </div>
              <div class="contact-status" style="<?= $isReported ? 'color:#fca5a5;' : '' ?>">
                <?= $isReported ? htmlspecialchars($c['report_reason']) : htmlspecialchars($c['phone']) ?>
              </div>
            </div>
            <?= $isReported ? '' : '<span class="safe-tag">Safe</span>' ?>
          </div>
      <?php endforeach; ?>
    </div>
    <?php renderBottomNav('contacts'); ?>

    <?php elseif ($page === 'settings'): ?>

    <div class="header">
      <div class="logo-container" style="flex-direction:row;gap:10px;">
        <div class="logo" style="width:34px;height:34px;font-size:15px;border-radius:10px;"> <img src="logo.svg" width="34" height="34"></div>
        <h1>Settings</h1>
      </div>
    </div>
    <div class="page-content">
      <div class="profile-card">
        <div class="profile-avatar"><?= strtoupper(substr($_SESSION['current_user_name'], 0, 2)) ?></div>
        <div class="profile-name"><?= htmlspecialchars($_SESSION['current_user_name']) ?></div>
        <div class="profile-email">Account Active</div>
      </div>
      
      <div class="settings-section">
        <div class="settings-section-title">Spam Protection</div>
        <div class="setting-item">
          <div class="setting-left">
            <div class="setting-icon green"><svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg></div>
            <span class="setting-label">AGIMAT Spam Shield</span>
          </div>
          <div class="toggle active"></div>
        </div>
      </div>

      <div class="settings-section">
        <div class="settings-section-title">Manual Reporting</div>
        <form class="action-form danger" method="POST" action="?page=settings" style="margin-bottom: 8px;">
            <input type="hidden" name="action" value="report_number">
            <div style="font-size:10px;font-weight:bold;color:var(--red-dark);margin-bottom:6px;">Report Number as Scam</div>
            
            <input type="text" name="phone" placeholder="Phone Number to report" required>
            <input type="text" name="comment" placeholder="Add a comment (e.g., Fake delivery text)" required>
            
            <button type="submit">Flag as Scammer</button>
        </form>

        <button type="button" class="btn btn-outline" style="width: 100%; padding: 10px; font-size: 12px; margin-bottom: 16px;" onclick="document.getElementById('past-reports').style.display = document.getElementById('past-reports').style.display === 'none' ? 'block' : 'none';">
            View Past Reports
        </button>

        <div id="past-reports" style="display: none; background: var(--bg-input); padding: 12px; border-radius: 12px; border: 1px solid var(--border); margin-bottom: 16px;">
            <div style="font-size:11px; font-weight:700; color:var(--text-secondary); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;">Report History</div>
            
            <?php
            $reportStmt = $conn->prepare("SELECT phone, reason FROM reports");
            $reportStmt->execute();
            $reportsList = $reportStmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $reportsList = array_reverse($reportsList);

            if (count($reportsList) > 0) {
                foreach ($reportsList as $rep) {
                    echo "<div style='display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--border);'>
                            <span style='font-size: 13px; font-weight: 600; color: var(--red-dark);'>" . htmlspecialchars($rep['phone']) . "</span>
                            <span style='font-size: 10px; color: var(--text-muted); text-align: right;'>" . htmlspecialchars($rep['reason']) . "</span>
                          </div>";
                }
            } else {
                echo "<div style='font-size: 12px; color: var(--text-muted); text-align: center; padding: 10px 0;'>No reports made yet.</div>";
            }
            ?>
        </div>

      <form method="POST" action="?page=settings">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="logout-btn">Log Out</button>
      </form>
    </div>
    <?php renderBottomNav('settings'); ?>

    <?php endif; ?>

    <div class="toast" id="toast"></div>
  </div>

  <script src="script.js"></script>
</body>
</html>