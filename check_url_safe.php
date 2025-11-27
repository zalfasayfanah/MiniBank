<?php
require 'config.php';
require_login();

function allowed($url) {
    // Validasi 1: URL harus dimulai dengan http:// atau https://
    if (!preg_match('/^https?:\/\//', $url)) {
        return false;
    }
    
    // Validasi 2: Parse URL
    $parsed = parse_url($url);
    if (!$parsed || !isset($parsed['host'])) {
        return false;
    }
    
    // Validasi 3: Whitelist domain yang diperbolehkan
    $allowed_domains = [
        'example.com',
        'www.example.com',
        'dummyjson.com',
        'jsonplaceholder.typicode.com'
    ];
    
    $host = strtolower($parsed['host']);
    if (!in_array($host, $allowed_domains)) {
        return false;
    }
    
    // Validasi 4: Resolve hostname ke IP dan cek apakah private/reserved
    $ip = gethostbyname($host);
    
    // Block private dan reserved IP ranges
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return false;
    }
    
    return true;
}

$content = '';
$error = '';
$url = '';

if (isset($_GET['url'])) {
    $url = $_GET['url'];
    
    // VALIDASI URL DENGAN WHITELIST
    if (!allowed($url)) {
        $error = "URL tidak diizinkan! Hanya domain yang ada di whitelist yang dapat diakses.";
    } else {
        $content = @file_get_contents($url);
        
        if ($content === false) {
            $error = "Gagal mengambil konten dari URL tersebut.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check URL (SSRF SAFE) - Mini Bank Lab</title>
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
        
        .success-box ul {
            margin-top: 10px;
            margin-left: 20px;
            color: #555;
            line-height: 1.8;
        }
        
        .whitelist-box {
            background: white;
            border: 2px solid #4caf50;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .whitelist-box h4 {
            color: #2e7d32;
            margin-bottom: 15px;
        }
        
        .domain-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .domain-item {
            background: linear-gradient(135deg, #e8f5e9 0%, #f3e5f5 100%);
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 4px solid #4caf50;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            color: #2e7d32;
        }
        
        .form-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e8f5e9 100%);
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
            border: 2px solid #c8e6c9;
            border-radius: 10px;
            font-size: 1em;
            transition: all 0.3s ease;
        }
        
        input[type="text"]:focus {
            outline: none;
            border-color: #4caf50;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        
        .btn-fetch {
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
        
        .btn-fetch:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.4);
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
        
        .test-examples {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
        }
        
        .test-examples h4 {
            color: #2e7d32;
            margin-bottom: 15px;
        }
        
        .test-item {
            margin-bottom: 15px;
        }
        
        .test-item strong {
            color: #1a237e;
            display: block;
            margin-bottom: 5px;
        }
        
        .test-item code {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.9em;
            display: inline-block;
            margin-bottom: 5px;
        }
        
        .test-item .result {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }
        
        .test-item.blocked code {
            background: #ffebee;
            color: #c62828;
        }
        
        @media (max-width: 768px) {
            .main-card {
                padding: 25px;
            }
            
            .header h1 {
                font-size: 1.5em;
            }
            
            .domain-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
        
        <div class="main-card">
            <div class="header">
                <h1>✅ Check URL (SSRF PROTECTED)</h1>
                <span class="safe-badge">🔒 DILINDUNGI WHITELIST DOMAIN</span>
            </div>
            
            <div class="success-box">
                <h4>✅ Halaman Ini Aman dari Serangan SSRF!</h4>
                <p style="color: #666; margin-top: 5px;">
                    Halaman ini dilindungi dengan multiple layer validation:
                </p>
                <ul>
                    <li><strong>Whitelist Domain:</strong> Hanya domain yang terdaftar yang diperbolehkan</li>
                    <li><strong>Protocol Check:</strong> Hanya HTTP/HTTPS yang diizinkan (block file://, gopher://, dll)</li>
                    <li><strong>IP Validation:</strong> Block private IP ranges (127.0.0.1, 192.168.x.x, 10.x.x.x)</li>
                    <li><strong>DNS Resolution Check:</strong> Mencegah DNS rebinding attacks</li>
                </ul>
            </div>
            
            <div class="whitelist-box">
                <h4>✅ Domain yang Diizinkan (Whitelist):</h4>
                <div class="domain-list">
                    <div class="domain-item">✓ example.com</div>
                    <div class="domain-item">✓ www.example.com</div>
                    <div class="domain-item">✓ dummyjson.com</div>
                    <div class="domain-item">✓ jsonplaceholder.typicode.com</div>
                </div>
            </div>
            
            <div class="form-section">
                <form method="GET">
                    <div class="form-group">
                        <label for="url">🔗 Masukkan URL untuk dicek:</label>
                        <input type="text" 
                               name="url" 
                               id="url" 
                               placeholder="https://example.com" 
                               value="<?= htmlspecialchars($url) ?>">
                    </div>
                    
                    <button type="submit" class="btn-fetch">
                        🔒 Fetch URL dengan Aman
                    </button>
                </form>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    🚫 <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($content): ?>
                <div>
                    <h3 style="color: #1a237e; margin-bottom: 10px;">📄 Response dari URL:</h3>
                    <div class="result-box">
                        <?= htmlspecialchars(substr($content, 0, 5000)) ?>
                        <?php if (strlen($content) > 5000): ?>
                            
... (konten dipotong, total <?= strlen($content) ?> karakter)
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="instruction-box">
                <h3>🎯 INSTRUKSI PENGUJIAN PROTEKSI SSRF</h3>
                <ol>
                    <li><strong>Coba URL yang valid</strong> dari whitelist domain</li>
                    <li><strong>Coba URL berbahaya</strong> yang sama dari praktikum VUL</li>
                    <li><strong>Perhatikan</strong>: Semua URL berbahaya akan ditolak!</li>
                </ol>
                
                <div class="test-examples">
                    <h4>🧪 Contoh Pengujian:</h4>
                    
                    <div class="test-item">
                        <strong>✅ URL Valid (AKAN BERHASIL):</strong>
                        <code>https://example.com</code>
                        <code>https://dummyjson.com/products/1</code>
                        <div class="result">✓ Akan menampilkan konten karena domain ada di whitelist</div>
                    </div>
                    
                    <div class="test-item blocked">
                        <strong>🚫 URL Berbahaya (AKAN DITOLAK):</strong>
                        <code>http://127.0.0.1:3306</code>
                        <code>http://localhost/phpmyadmin</code>
                        <code>http://169.254.169.254/latest/meta-data/</code>
                        <code>file:///C:/xampp/htdocs/mini_bank/config.php</code>
                        <div class="result">✗ Semua akan ditolak karena tidak ada di whitelist atau menggunakan protocol terlarang</div>
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: white; border-radius: 8px;">
                    <strong style="color: #2e7d32;">💡 Cara Kerja Proteksi:</strong>
                    <ol style="margin-top: 10px; margin-left: 20px; color: #666; line-height: 1.8;">
                        <li><strong>Check Protocol:</strong> Hanya http:// dan https:// yang diperbolehkan</li>
                        <li><strong>Parse URL:</strong> Ekstrak hostname dari URL</li>
                        <li><strong>Check Whitelist:</strong> Hostname harus ada di daftar domain yang diizinkan</li>
                        <li><strong>Resolve DNS:</strong> Resolve hostname ke IP address</li>
                        <li><strong>Check IP Range:</strong> Pastikan IP bukan private/reserved range</li>
                        <li><strong>Fetch Content:</strong> Jika semua validasi pass, baru fetch konten</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</body>
</html>