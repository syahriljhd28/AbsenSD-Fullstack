<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Login Absensi QR Code</title>
 <style>
 *{margin:0;padding:0;box-sizing:border-box;}
 body{font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh;display:flex;background:#0f172a;}
 .left{flex:1;display:flex;align-items:center;justify-content:center;padding:48px;background:#0f2744;position:relative;overflow:hidden;}
 .grid{position:absolute;inset:0;opacity:.03;background-image:linear-gradient(#fff 1px,transparent 1px),linear-gradient(90deg,#fff 1px,transparent 1px);background-size:40px 40px;}
 .left-content{position:relative;z-index:1;max-width:400px;color:#fff;}
 .brand{font-size:32px;font-weight:900;color:#fff;margin-bottom:10px;letter-spacing:-.5px;}
 .brand span{color:#38bdf8;}
 .tagline{font-size:15px;color:#94a3b8;line-height:1.7;margin-bottom:40px;}
 .feat-list{display:flex;flex-direction:column;gap:12px;}
 .feat{display:flex;align-items:center;gap:14px;padding:14px 16px;background:rgba(255,255,255,.05);border-radius:10px;border:1px solid rgba(255,255,255,.07);}
 .feat-dot{width:8px;height:8px;background:#38bdf8;border-radius:50%;flex-shrink:0;}
 .feat-text{font-size:13.5px;color:#cbd5e1;}
 .feat-text strong{display:block;color:#e2e8f0;font-weight:600;font-size:14px;margin-bottom:1px;}

 .right{width:460px;background:#f8fafc;display:flex;align-items:center;justify-content:center;padding:48px 40px;}
 .login-box{width:100%;}
 .login-box h2{font-size:25px;font-weight:800;color:#0f172a;margin-bottom:4px;}
 .login-box .sub{font-size:13px;color:#64748b;margin-bottom:28px;}
 .field{margin-bottom:18px;}
 .field label{display:block;font-size:11.5px;font-weight:700;color:#334155;margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;}
 .field input{width:100%;padding:11px 14px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:14px;color:#1e293b;font-family:inherit;}
 .field input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1);}
 .btn-masuk{width:100%;padding:13px;background:#2563eb;color:#fff;border:none;border-radius:9px;font-size:15px;font-weight:700;cursor:pointer;margin-top:4px;}
 .btn-masuk:hover{background:#1d4ed8;}
 .error-box{background:#fef2f2;border:1px solid #fecaca;border-radius:9px;padding:11px 14px;font-size:13px;color:#b91c1c;margin-bottom:18px;}
 .divider{display:flex;align-items:center;gap:12px;margin:22px 0;}
 .divider::before,.divider::after{content:'';flex:1;height:1px;background:#e2e8f0;}
 .divider span{font-size:12px;color:#94a3b8;white-space:nowrap;}
 .wali-box{background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:10px;padding:16px 18px;}
 .wali-box p{font-size:13px;color:#166534;margin-bottom:10px;line-height:1.5;}
 .wali-box a{display:block;text-align:center;padding:10px;background:#16a34a;color:#fff;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;}
 .wali-box a:hover{background:#15803d;}
 @media(max-width:768px){.left{display:none;}.right{width:100%;}}
 </style>
</head>
<body>
<div class="left">
 <div class="grid"></div>
 <div class="left-content">
 <div class="brand">Absensi <span>QR</span></div>
 <p class="tagline">Sistem absensi modern berbasis QR Code untuk sekolah. Cepat, akurat, dan terhubung langsung ke wali murid.</p>
 <div class="feat-list">
 <div class="feat">
 <div class="feat-dot"></div>
 <div class="feat-text"><strong>Scan Instan</strong>Absensi selesai dalam hitungan detik per siswa</div>
 </div>
 <div class="feat">
 <div class="feat-dot"></div>
 <div class="feat-text"><strong>Notifikasi Real-time</strong>Wali murid langsung dapat notifikasi saat anak hadir</div>
 </div>
 <div class="feat">
 <div class="feat-dot"></div>
 <div class="feat-text"><strong>Rekap dan Laporan</strong>Export rekap absen ke PDF kapan saja</div>
 </div>
 <div class="feat">
 <div class="feat-dot"></div>
 <div class="feat-text"><strong>Web dan Android</strong>Bisa diakses dari browser maupun aplikasi Android</div>
 </div>
 </div>
 </div>
</div>
<div class="right">
 <div class="login-box">
 <h2>Selamat Datang</h2>
 <p class="sub">Masuk menggunakan akun Anda</p>

 <?php if($errors->any()): ?>
 <div class="error-box"><?php echo e($errors->first()); ?></div>
 <?php endif; ?>
 <?php if(session('status')): ?>
 <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px;padding:11px 14px;font-size:13px;color:#15803d;margin-bottom:18px;"><?php echo e(session('status')); ?></div>
 <?php endif; ?>

 <form method="POST" action="<?php echo e(route('login')); ?>">
 <?php echo csrf_field(); ?>
 <div class="field">
 <label>Email</label>
 <input type="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="email@sekolah.com" required autofocus>
 </div>
 <div class="field">
 <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
 <label style="margin-bottom:0;">Password</label>
 <a href="<?php echo e(route('password.request')); ?>" style="font-size:11.5px; font-weight:600; color:#2563eb; text-decoration:none;">Lupa Password?</a>
 </div>
 <input type="password" name="password" placeholder="Password Anda" required>
 </div>
 <button type="submit" class="btn-masuk">Masuk ke Dashboard</button>
 </form>

 <div class="divider"><span>Wali Murid</span></div>

 <div class="wali-box">
 <p>Belum punya akun? Wali murid dapat mendaftar sendiri dan memantau kehadiran anak melalui web maupun Android.</p>
 <a href="<?php echo e(route('wali.register.form')); ?>">Daftar sebagai Wali Murid</a>
 </div>

 <div class="divider"><span>Aplikasi Android</span></div>
 <div style="text-align:center;">
 <a href="<?php echo e(route('download.app')); ?>" class="btn-ghost" style="display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border:1.5px solid #e2e8f0; border-radius:9px; color:#475569; font-size:13px; font-weight:700; text-decoration:none; width:100%; justify-content:center; background: #fff; transition: all 0.2s;">
 Download Aplikasi Android
 </a>
 <p style="font-size:11px; color:#94a3b8; margin-top:8px;">Tersedia untuk akses lebih cepat dan notifikasi real-time</p>
 </div>
 </div>
</div>
</body>
</html>
<?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/auth/login.blade.php ENDPATH**/ ?>