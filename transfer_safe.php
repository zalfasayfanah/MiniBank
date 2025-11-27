<?php
require 'config.php';
require_login();

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_token'];

// Ambil saldo
$stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$balance = $stmt->fetchColumn();

$msg = '';
$msg_type = '';

if (isset($_POST['transfer'])) {
    
    // VALIDASI CSRF TOKEN
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $msg = "🚫 CSRF TOKEN INVALID! Serangan CSRF terdeteksi dan diblokir.";
        $msg_type = 'error';
    } else {
        $to = (int) $_POST['to_user_id'];
        $amount = (int) $_POST['amount'];
        
        if ($amount > 0 && $amount <= $balance) {
            try {
                $pdo->beginTransaction();
                
                $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")
                    ->execute([$amount, $_SESSION['user_id']]);
                
                $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
                    ->execute([$amount, $to]);
                
                $pdo->prepare("INSERT INTO transfers (from_user_id, to_user_id, amount) VALUES (?,?,?)")
                    ->execute([$_SESSION['user_id'], $to, $amount]);
                
                $pdo->commit();
                
                $msg = "✅ Transfer berhasil! Rp " . number_format($amount, 0, ',', '.') . " telah dikirim dengan aman.";
                $msg_type = 'success';
                
                // Generate token baru setelah transaksi berhasil
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $token = $_SESSION['csrf_token'];
                
                // Update balance
                $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $balance = $stmt->fetchColumn();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $msg = "Transfer gagal: " . $e->getMessage();
                $msg_type = 'error';
            }
        } else {
            $msg = "Saldo tidak cukup atau nominal tidak valid!";
            $msg_type = 'error';
        }
    }
}

// Get list of users for dropdown
$users = $pdo->query("SELECT id, name FROM users WHERE id != {$_SESSION['user_id']}")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer (CSRF SAFE) - Mini Bank Lab</title>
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
            max-width: 900px;
            margin: 0 auto;
        }
        
        .back-btn {
            display: inline-block;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .main-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .safe-badge {
            display: inline-block;
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
        }
        
        .balance-display {
            background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .balance-label {
            font-size: 0.9em;
            opacity: 0.9;
        }
        
        .balance-amount {
            font-size: 1.8em;
            font-weight: bold;
            margin-top: 5px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #ff4081 0%, #f50057 100%);
            color: white;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            color: #1a237e;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        select, input[type="number"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #c8e6c9;
            border-radius: 10px;
            font-size: 1em;
            transition: all 0.3s ease;
        }
        
        select:focus, input[type="number"]:focus {
            outline: none;
            border-color: #4caf50;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        
        .csrf-token-display {
            background: #f1f8e9;
            border: 2px solid #4caf50;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        .csrf-token-display strong {
            color: #2e7d32;
            display: block;
            margin-bottom: 5px;
        }
        
        .csrf-token-display code {
            background: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85em;
            color: #1b5e20;
            word-break: break-all;
            display: block;
            margin-top: 5px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.4);
        }
        
        .instruction-box {
            background: linear-gradient(135deg, #e8f5e9 0%, #f3e5f5 100%);
            border-left: 4px solid #4caf50;
            padding: 25px;
            border-radius: 10px;
            margin-top: 30px;
        }
        
        .instruction-box h3 {
            color: #2e7d32;
            margin-bottom: 15px;
            font-size: 1.2em;
        }
        
        .instruction-box ol {
            margin-left: 20px;
            color: #666;
            line-height: 1.8;
        }
        
        .instruction-box li {
            margin-bottom: 10px;
        }
        
        .success-box {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border: 2px solid #4caf50;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .success-box h4 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        .success-box p {
            color: #666;
            line-height: 1.6;
        }
        
        .success-box ul {
            margin-top: 10px;
            margin-left: 20px;
            color: #555;
        }
        
        @media (max-width: 768px) {
            .main-card {
                padding: 25px;
            }
            
            .header h1 {
                font-size: 1.5em;
            }
            
            .balance-amount {
                font-size: 1.5em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
        
        <div class="main-card">
            <div class="header">
                <h1>✅ Transfer Uang (CSRF PROTECTED)</h1>
                <span class="safe-badge">🔒 DILINDUNGI CSRF TOKEN</span>
            </div>
            
            <div class="success-box">
                <h4>✅ Halaman Ini Aman dari Serangan CSRF!</h4>
                <p>
                    Halaman ini <strong>dilindungi dengan CSRF token</strong> yang unik untuk setiap sesi. 
                    Proteksi ini mencegah serangan CSRF karena:
                </p>
                <ul>
                    <li>Token di-generate secara random dan tidak dapat ditebak</li>
                    <li>Token harus ada di setiap request POST</li>
                    <li>Penyerang tidak dapat membaca token dari domain lain (Same-Origin Policy)</li>
                    <li>Token di-regenerate setelah setiap transaksi berhasil</li>
                </ul>
            </div>
            
            <div class="balance-display">
                <div class="balance-label">💰 Saldo Anda Saat Ini:</div>
                <div class="balance-amount">Rp <?= number_format($balance, 0, ',', '.') ?></div>
            </div>
            
            <?php if ($msg): ?>
                <div class="alert alert-<?= $msg_type ?>">
                    <?= $msg ?>
                </div>
            <?php endif; ?>
            
            <div class="csrf-token-display">
                <strong>🔑 CSRF Token Aktif:</strong>
                <small style="color: #666;">Token ini dikirim bersama form untuk validasi</small>
                <code><?= htmlspecialchars($token) ?></code>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="to_user_id">👤 Transfer Ke:</label>
                    <select name="to_user_id" id="to_user_id" required>
                        <option value="">-- Pilih Penerima --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>">
                                <?= htmlspecialchars($user['name']) ?> (ID: <?= $user['id'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="amount">💵 Jumlah Transfer (Rp):</label>
                    <input type="number" name="amount" id="amount" 
                           placeholder="Masukkan nominal" 
                           min="1000" 
                           max="<?= $balance ?>" 
                           step="1000" 
                           required>
                </div>
                
                <!-- CSRF TOKEN HIDDEN INPUT -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                
                <button type="submit" name="transfer" class="btn-submit">
                    🔒 Kirim Transfer dengan Aman
                </button>
            </form>
            
            <div class="instruction-box">
                <h3>🎯 INSTRUKSI PENGUJIAN PROTEKSI CSRF</h3>
                <ol>
                    <li><strong>Coba gunakan file attacker.html</strong> yang sama dari praktikum VUL</li>
                    <li><strong>Login sebagai Alice</strong> di browser utama</li>
                    <li><strong>Buka attacker.html</strong> dengan double-click</li>
                    <li><strong>Perhatikan hasilnya</strong>: Akan muncul error <code>"CSRF TOKEN INVALID!"</code></li>
                    <li><strong>Transfer tidak akan berhasil</strong> karena penyerang tidak memiliki token yang valid</li>
                    <li><strong>Cek saldo Alice</strong>: Tidak berkurang karena dilindungi!</li>
                    <li><strong>Kesimpulan</strong>: CSRF token berhasil melindungi dari serangan!</li>
                </ol>
                
                <div style="margin-top: 20px; padding: 15px; background: white; border-radius: 8px;">
                    <strong style="color: #2e7d32;">💡 Mengapa Penyerang Gagal?</strong>
                    <p style="color: #666; margin-top: 8px; line-height: 1.6;">
                        Penyerang tidak dapat membaca token dari halaman ini karena <strong>Same-Origin Policy</strong> 
                        browser. File attacker.html berada di domain berbeda (file:///) sehingga tidak bisa 
                        mengakses token dari http://localhost. Tanpa token yang valid, server menolak request.
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>