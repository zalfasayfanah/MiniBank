<?php
require 'config.php';
require_login();

$stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$balance = $stmt->fetchColumn();

// Get recent transfers
$stmt = $pdo->prepare("
    SELECT t.*, u.name as recipient_name 
    FROM transfers t 
    JOIN users u ON t.to_user_id = u.id 
    WHERE t.from_user_id = ? 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mini Bank Virtual Lab</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a237e 0%, #4a148c 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .logo h1 {
            background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2em;
            margin-bottom: 5px;
        }
        
        .user-info {
            text-align: right;
        }
        
        .welcome {
            color: #666;
            margin-bottom: 5px;
        }
        
        .username {
            color: #1a237e;
            font-size: 1.3em;
            font-weight: 600;
        }
        
        .balance-card {
            background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-top: 20px;
            box-shadow: 0 10px 30px rgba(233, 30, 99, 0.3);
        }
        
        .balance-label {
            font-size: 0.9em;
            opacity: 0.9;
            margin-bottom: 5px;
        }
        
        .balance-amount {
            font-size: 2.5em;
            font-weight: bold;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .menu-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }
        
        .menu-card.vulnerable {
            border-color: #ff4081;
        }
        
        .menu-card.vulnerable:hover {
            background: linear-gradient(135deg, #fff 0%, #ffe0ee 100%);
        }
        
        .menu-card.safe {
            border-color: #4caf50;
        }
        
        .menu-card.safe:hover {
            background: linear-gradient(135deg, #fff 0%, #e8f5e9 100%);
        }
        
        .menu-card.logout {
            border-color: #9c27b0;
        }
        
        .menu-card.logout:hover {
            background: linear-gradient(135deg, #fff 0%, #f3e5f5 100%);
        }
        
        .card-icon {
            font-size: 2.5em;
            margin-bottom: 15px;
        }
        
        .card-title {
            font-size: 1.3em;
            font-weight: 600;
            color: #1a237e;
            margin-bottom: 10px;
        }
        
        .card-desc {
            color: #666;
            font-size: 0.9em;
            line-height: 1.5;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .badge-danger {
            background: #ff4081;
            color: white;
        }
        
        .badge-success {
            background: #4caf50;
            color: white;
        }
        
        .history-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .section-title {
            color: #1a237e;
            font-size: 1.3em;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e91e63;
        }
        
        .transfer-item {
            padding: 15px;
            background: linear-gradient(135deg, #f8f9fa 0%, #fce4ec 100%);
            border-radius: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .transfer-info {
            flex: 1;
        }
        
        .transfer-recipient {
            font-weight: 600;
            color: #1a237e;
        }
        
        .transfer-date {
            font-size: 0.85em;
            color: #666;
        }
        
        .transfer-amount {
            font-size: 1.2em;
            font-weight: bold;
            color: #e91e63;
        }
        
        .no-history {
            text-align: center;
            color: #999;
            padding: 30px;
        }
        
        @media (max-width: 768px) {
            .header-top {
                flex-direction: column;
                text-align: center;
            }
            
            .user-info {
                text-align: center;
            }
            
            .balance-amount {
                font-size: 2em;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-top">
                <div class="logo">
                    <h1>🏦 Mini Bank Lab</h1>
                    <p style="color: #666;">Cyber Security Virtual Lab</p>
                </div>
                <div class="user-info">
                    <div class="welcome">Selamat Datang,</div>
                    <div class="username"><?= htmlspecialchars($_SESSION['user_name']) ?> ✨</div>
                </div>
            </div>
            
            <div class="balance-card">
                <div class="balance-label">💰 Saldo Anda:</div>
                <div class="balance-amount">Rp <?= number_format($balance, 0, ',', '.') ?></div>
            </div>
        </div>
        
        <div class="menu-grid">
            <a href="transfer_vul.php" class="menu-card vulnerable">
                <div class="card-icon">⚠️</div>
                <div class="card-title">Transfer (CSRF VUL)</div>
                <div class="card-desc">
                    Halaman transfer tanpa proteksi CSRF token. Rentan terhadap serangan Cross-Site Request Forgery.
                </div>
                <span class="badge badge-danger">VULNERABLE</span>
            </a>
            
            <a href="transfer_safe.php" class="menu-card safe">
                <div class="card-icon">✅</div>
                <div class="card-title">Transfer (CSRF SAFE)</div>
                <div class="card-desc">
                    Halaman transfer dengan proteksi CSRF token. Aman dari serangan CSRF.
                </div>
                <span class="badge badge-success">PROTECTED</span>
            </a>
            
            <a href="check_url_vul.php" class="menu-card vulnerable">
                <div class="card-icon">🔗</div>
                <div class="card-title">Check URL (SSRF VUL)</div>
                <div class="card-desc">
                    Fitur cek URL tanpa validasi. Rentan terhadap serangan Server-Side Request Forgery.
                </div>
                <span class="badge badge-danger">VULNERABLE</span>
            </a>
            
            <a href="check_url_safe.php" class="menu-card safe">
                <div class="card-icon">🛡️</div>
                <div class="card-title">Check URL (SSRF SAFE)</div>
                <div class="card-desc">
                    Fitur cek URL dengan whitelist domain. Aman dari serangan SSRF.
                </div>
                <span class="badge badge-success">PROTECTED</span>
            </a>
            
            <a href="logout.php" class="menu-card logout">
                <div class="card-icon">🚪</div>
                <div class="card-title">Logout</div>
                <div class="card-desc">
                    Keluar dari sistem dan hapus sesi login.
                </div>
            </a>
        </div>
        
        <div class="history-section">
            <div class="section-title">📊 Riwayat Transfer Terakhir</div>
            <?php if (count($recent_transfers) > 0): ?>
                <?php foreach ($recent_transfers as $transfer): ?>
                    <div class="transfer-item">
                        <div class="transfer-info">
                            <div class="transfer-recipient">
                                → <?= htmlspecialchars($transfer['recipient_name']) ?>
                            </div>
                            <div class="transfer-date">
                                <?= date('d M Y, H:i', strtotime($transfer['created_at'])) ?>
                            </div>
                        </div>
                        <div class="transfer-amount">
                            -Rp <?= number_format($transfer['amount'], 0, ',', '.') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-history">
                    Belum ada riwayat transfer
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>