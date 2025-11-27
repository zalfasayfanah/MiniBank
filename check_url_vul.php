<?php
require 'config.php';
require_login();

$content = '';
$error = '';
$url = '';

if (isset($_GET['url'])) {
    $url = $_GET['url'];
    
    // TIDAK ADA VALIDASI → SSRF VULNERABLE
    $content = @file_get_contents($url);
    
    if ($content === false) {
        $error = "Gagal mengambil konten dari URL tersebut.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check URL (SSRF VUL) - Mini Bank Lab</title>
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
            max-width: 1000px;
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
            background: linear-gradient(135deg, #ff4081 0%, #f50057 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .vulnerability-badge {
            display: inline-block;
            background: linear-gradient(135deg, #ff4081 0%, #f50057 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
        }
        
        .warning-box {
            background: linear-gradient(135deg, #ffebee 0%, #fce4ec 100%);
            border: 2px solid #ff4081;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .warning-box h4 {
            color: #d32f2f;
            margin-bottom: 10px;
        }
        
        .warning-box p {
            color: #666;
            line-height: 1.6;
        }
        
        .form-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #fce4ec 100%);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            color: #1a237e;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        input[type="text"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1bee7;
            border-radius: 10px;
            font-size: 1em;
            transition: all 0.3s ease;
        }
        
        input[type="text"]:focus {
            outline: none;
            border-color: #e91e63;
            box-shadow: 0 0 0 3px rgba(233, 30, 99, 0.1);
        }
        
        .btn-fetch {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #e91e63 0%, #9c27b0 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-fetch:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(233, 30, 99, 0.4);
        }
        
        .result-box {
            background: #263238;
            color: #aed581;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            max-height: 400px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            line-height: 1.6;
        }
        
        .error-message {
            background: linear-gradient(135deg, #ff4081 0%, #f50057 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .instruction-box {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0e0 100%);
            border-left: 4px solid #ff4081;
            padding: 25px;
            border-radius: 10px;
            margin-top: 30px;
        }
        
        .instruction-box h3 {
            color: #d32f2f;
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
        
        .example-attacks {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
        }
        
        .example-attacks h4 {
            color: #d32f2f;
            margin-bottom: 15px;
        }
        
        .attack-item {
            background: #f5f5f5;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 4px solid #ff4081;
        }
        
        .attack-item code {
            background: #263238;
            color: #aed581;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 0.9em;
        }
        
        .attack-item p {
            color: #666;
            font-size: 0.9em;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .main-card {
                padding: 25px;
            }
            
            .header h1 {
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
                <h1>⚠️ Check URL (SSRF VULNERABLE)</h1>
                <span class="vulnerability-badge">🔓 TIDAK ADA VALIDASI URL</span>
            </div>
            
            <div class="warning-box">
                <h4>⚠️ PERHATIAN: Halaman Rentan SSRF!</h4>
                <p>
                    Halaman ini <strong>tidak memvalidasi URL input</strong>. Penyerang dapat 
                    memanfaatkan server untuk melakukan request ke resource internal yang seharusnya 
                    tidak dapat diakses dari luar (localhost, internal network, cloud metadata, dll).
                </p>
            </div>
            
            <div class="form-section">
                <form method="GET">
                    <div class="form-group">
                        <label for="url">🔗 Masukkan URL untuk dicek:</label>
                        <input type="text" 
                               name="url" 
                               id="url" 
                               placeholder="http://example.com" 
                               value="<?= htmlspecialchars($url) ?>">
                    </div>
                    
                    <button type="submit" class="btn-fetch">
                        🚀 Fetch URL
                    </button>
                </form>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($content): ?>
                <div>
                    <h3 style="color: #1a237e; margin-bottom: 10px;">📄 Response dari URL:</h3>
                    <div class="result-box">
                        <?= htmlspecialchars($content) ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="instruction-box">
                <h3>🎯 INSTRUKSI PRAKTIKUM SERANGAN SSRF</h3>
                <ol>
                    <li><strong>Pastikan XAMPP berjalan</strong> (Apache dan MySQL aktif)</li>
                    <li><strong>Coba URL berbahaya berikut</strong> satu per satu di form di atas</li>
                    <li><strong>Amati hasilnya</strong> - server akan melakukan request ke resource internal!</li>
                </ol>
                
                <div class="example-attacks">
                    <h4>🔥 Contoh Serangan SSRF:</h4>
                    
                    <div class="attack-item">
                        <strong>1. Akses Database MySQL (Port 3306)</strong>
                        <code>http://127.0.0.1:3306</code>
                        <p>Mencoba mengakses MySQL server yang seharusnya hanya bisa diakses dari localhost</p>
                    </div>
                    
                    <div class="attack-item">
                        <strong>2. Akses Localhost Loopback</strong>
                        <code>http://localhost/phpmyadmin</code>
                        <p>Akses phpMyAdmin yang seharusnya dibatasi hanya untuk admin</p>
                    </div>
                    
                    <div class="attack-item">
                        <strong>3. Cloud Metadata (AWS EC2)</strong>
                        <code>http://169.254.169.254/latest/meta-data/</code>
                        <p>Di cloud AWS, ini bisa expose credentials dan konfigurasi instance</p>
                    </div>
                    
                    <div class="attack-item">
                        <strong>4. File Protocol</strong>
                        <code>file:///C:/xampp/htdocs/mini_bank/config.php</code>
                        <p>Mencoba membaca file lokal yang berisi password database</p>
                    </div>
                    
                    <div class="attack-item">
                        <strong>5. Internal Network Scan</strong>
                        <code>http://192.168.1.1</code>
                        <p>Scan internal network untuk menemukan device atau service yang berjalan</p>
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: white; border-radius: 8px;">
                    <strong style="color: #d32f2f;">⚠️ Dampak Serangan SSRF:</strong>
                    <ul style="margin-top: 10px; margin-left: 20px; color: #666; line-height: 1.8;">
                        <li>Akses ke service internal yang tidak seharusnya terbuka ke publik</li>
                        <li>Membaca file sensitive di server</li>
                        <li>Bypass firewall dan access control</li>
                        <li>Port scanning internal network</li>
                        <li>Eksploitasi service lain di internal network</li>
                        <li>Steal cloud credentials (AWS, Azure, GCP metadata)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</body>
</html>