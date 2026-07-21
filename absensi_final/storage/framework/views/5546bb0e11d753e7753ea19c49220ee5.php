<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Download Aplikasi Absensi Guru</title>
 <style>
 *{margin:0;padding:0;box-sizing:border-box;}
 body{font-family:'Segoe UI',system-ui,sans-serif;background:#f8fafc;color:#1e293b;line-height:1.6;}
 .header{background:#0f2744;color:#fff;padding:60px 20px;text-align:center;}
 .header h1{font-size:32px;font-weight:900;margin-bottom:10px;}
 .header p{font-size:16px;color:#94a3b8;max-width:600px;margin:0 auto;}
 .container{max-width:800px;margin:-40px auto 40px;padding:0 20px;}
 .main-card{background:#fff;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.05);padding:40px;display:flex;gap:40px;align-items:center;flex-wrap:wrap;}
 .app-info{flex:1;min-width:300px;}
 .app-info h2{font-size:24px;margin-bottom:15px;color:#0f172a;}
 .app-meta{display:flex;gap:20px;margin-bottom:25px;font-size:13px;color:#64748b;}
 .app-meta strong{color:#1e293b;}
 .btn-download{display:inline-flex;align-items:center;gap:10px;padding:15px 30px;background:#2563eb;color:#fff;text-decoration:none;border-radius:12px;font-weight:700;font-size:16px;transition:all 0.2s;}
 .btn-download:hover{background:#1d4ed8;transform:translateY(-2px);box-shadow:0 5px 15px rgba(37,99,235,0.3);}
 .qr-section{text-align:center;background:#f1f5f9;padding:30px;border-radius:16px;border:2px dashed #cbd5e1;}
 .qr-code{width:150px;height:150px;background:#fff;margin:0 auto 15px;display:flex;align-items:center;justify-content:center;border-radius:10px;font-weight:bold;color:#cbd5e1;border:1px solid #e2e8f0;}
 .qr-section p{font-size:12px;color:#64748b;font-weight:600;}
 .instructions{margin-top:40px;}
 .instructions h3{font-size:18px;margin-bottom:20px;}
 .step{display:flex;gap:15px;margin-bottom:20px;}
 .step-num{width:28px;height:28px;background:#0f2744;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;flex-shrink:0;}
 .step-text{font-size:14px;color:#475569;}
 .step-text strong{color:#1e293b;}
 .footer{text-align:center;padding:40px;color:#94a3b8;font-size:13px;}
 @media(max-width:600px){.main-card{padding:25px;}.header{padding:40px 20px;}}
 </style>
</head>
<body>
 <div class="header">
 <h1>Absensi Guru Mobile</h1>
 <p>Pantau kehadiran siswa lebih mudah dan cepat langsung dari genggaman Anda.</p>
 </div>

 <div class="container">
 <div class="main-card">
 <div class="app-info">
 <h2>Versi Android Terbaru</h2>
 <div class="app-meta">
 <span>Versi: <strong>1.0.0 (Stabil)</strong></span>
 <span>Ukuran: <strong>~15 MB</strong></span>
 </div>
 <p style="margin-bottom:30px; color:#64748b;">Aplikasi khusus Guru untuk melakukan scan QR Code dan Wali Murid untuk memantau kehadiran anak secara real-time.</p>
 <a href="#" class="btn-download" onclick="alert('File APK akan segera diunduh...')">
 Download APK Sekarang
 </a>
 </div>
 <div class="qr-section">
 <div class="qr-code">
 
 <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo e(urlencode(route('download.app'))); ?>" alt="QR Code Download">
 </div>
 <p>Scan untuk download di HP</p>
 </div>
 </div>

 <div class="instructions">
 <h3>Panduan Instalasi:</h3>
 <div class="step">
 <div class="step-num">1</div>
 <div class="step-text">Klik tombol <strong>Download APK</strong> di atas atau scan QR Code menggunakan ponsel Anda.</div>
 </div>
 <div class="step">
 <div class="step-num">2</div>
 <div class="step-text">Buka file yang telah diunduh. Jika muncul peringatan keamanan, pilih <strong>Setelan</strong>.</div>
 </div>
 <div class="step">
 <div class="step-num">3</div>
 <div class="step-text">Aktifkan opsi <strong>Izinkan dari sumber ini</strong> atau <strong>Sumber tidak dikenal</strong>.</div>
 </div>
 <div class="step">
 <div class="step-num">4</div>
 <div class="step-text">Kembali ke instalasi dan klik <strong>Instal</strong>. Aplikasi siap digunakan!</div>
 </div>
 </div>
 </div>

 <div class="footer">
 &copy; <?php echo e(date('Y')); ?> Absensi Guru. All rights reserved.<br>
 <a href="<?php echo e(route('login')); ?>" style="color:#2563eb; text-decoration:none; margin-top:10px; display:inline-block;">Kembali ke Login</a>
 </div>
</body>
</html>
<?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/download.blade.php ENDPATH**/ ?>