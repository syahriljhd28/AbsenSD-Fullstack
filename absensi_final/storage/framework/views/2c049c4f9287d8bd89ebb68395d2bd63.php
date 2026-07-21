<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> Absensi QR</title>
 <style>
 *{margin:0;padding:0;box-sizing:border-box;}
 :root{
 --sidebar-w:240px;
 --navy:#800000;--navy2:#500000;
 --blue:#800000;--blue2:#500000;
 --green:#16a34a;--red:#dc2626;--orange:#ea580c;
 --bg:#f0f4f8;--card:#fff;
 --text:#1e293b;--muted:#64748b;--border:#e2e8f0;
 }
 body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}

 .sidebar{width:var(--sidebar-w);background:var(--navy);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;}
 .sidebar-logo{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.08);}
 .sidebar-logo h1{font-size:16px;font-weight:800;color:#fff;line-height:1.2;letter-spacing:-.3px;}
 .sidebar-logo span{font-size:11px;color:#7dd3fc;font-weight:400;}
 .sidebar-role{display:inline-block;margin-top:8px;padding:2px 10px;background:rgba(37,99,235,.3);color:#93c5fd;border-radius:20px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;}
 .sidebar-nav{flex:1;padding:12px 0;overflow-y:auto;}
 .nav-section{font-size:10px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.8px;padding:10px 20px 4px;}
 .nav-item{display:flex;align-items:center;gap:10px;padding:10px 20px;color:#94a3b8;font-size:13.5px;font-weight:500;cursor:pointer;transition:all .15s;text-decoration:none;border-left:3px solid transparent;}
 .nav-item:hover{background:rgba(255,255,255,.06);color:#e2e8f0;}
 .nav-item.active{background:rgba(37,99,235,.2);color:#fff;border-left-color:var(--blue);}
 .nav-dot{width:7px;height:7px;border-radius:50%;background:currentColor;flex-shrink:0;opacity:.6;}
 .nav-item.active .nav-dot{opacity:1;}
 .sidebar-footer{padding:14px 20px;border-top:1px solid rgba(255,255,255,.08);}
 .user-badge{display:flex;align-items:center;gap:10px;}
 .user-avatar{width:34px;height:34px;background:var(--blue);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0;}
 .user-name{font-size:13px;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
 .user-role{font-size:11px;color:#64748b;}
 .btn-logout{font-size:11px;color:#f87171;background:none;border:none;cursor:pointer;padding:0;margin-top:2px;display:block;}

 .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;}
 .topbar{background:var(--card);border-bottom:1px solid var(--border);padding:0 28px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
 .topbar-title{font-size:17px;font-weight:700;color:var(--text);}
 .topbar-date{font-size:12px;color:var(--muted);background:var(--bg);padding:5px 12px;border-radius:20px;}
 .page-content{padding:24px 28px;flex:1;}

 .card{background:var(--card);border-radius:12px;border:1px solid var(--border);box-shadow:0 1px 3px rgba(0,0,0,.04);}
 .card-header{padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
 .card-title{font-size:14px;font-weight:700;color:var(--text);}
 .card-body{padding:18px;}

 .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:22px;}
 .stat-card{background:var(--card);border-radius:12px;padding:18px;border:1px solid var(--border);display:flex;align-items:center;gap:14px;}
 .stat-bar{width:4px;height:44px;border-radius:4px;flex-shrink:0;}
 .stat-bar.blue{background:var(--blue);}
 .stat-bar.green{background:var(--green);}
 .stat-bar.orange{background:var(--orange);}
 .stat-bar.red{background:var(--red);}
 .stat-val{font-size:28px;font-weight:800;color:var(--text);line-height:1;}
 .stat-label{font-size:12px;color:var(--muted);margin-top:3px;}

 .tbl{width:100%;border-collapse:collapse;font-size:13.5px;}
 .tbl thead th{background:#f8fafc;padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border);}
 .tbl tbody td{padding:11px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;}
 .tbl tbody tr:last-child td{border-bottom:none;}
 .tbl tbody tr:hover td{background:#f8fafc;}

 .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:600;}
 .badge-green{background:#dcfce7;color:#15803d;}
 .badge-red{background:#fee2e2;color:#b91c1c;}
 .badge-blue{background:#dbeafe;color:#1d4ed8;}
 .badge-orange{background:#fff7ed;color:#c2410c;}
 .badge-gray{background:#f1f5f9;color:#475569;}

 .form-group{margin-bottom:14px;}
 .form-label{display:block;font-size:11.5px;font-weight:700;color:var(--text);margin-bottom:5px;text-transform:uppercase;letter-spacing:.3px;}
 .form-control{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:13.5px;font-family:inherit;color:var(--text);background:#fff;transition:border .15s;}
 .form-control:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 3px rgba(37,99,235,.08);}

 .btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;border:none;cursor:pointer;transition:all .15s;text-decoration:none;}
 .btn-primary{background:var(--blue);color:#fff;} .btn-primary:hover{background:var(--blue2);}
 .btn-success{background:var(--green);color:#fff;} .btn-success:hover{background:#15803d;}
 .btn-danger{background:var(--red);color:#fff;} .btn-danger:hover{background:#b91c1c;}
 .btn-orange{background:var(--orange);color:#fff;} .btn-orange:hover{background:#c2410c;}
 .btn-ghost{background:#f1f5f9;color:var(--text);} .btn-ghost:hover{background:#e2e8f0;}
 .btn-sm{padding:6px 12px;font-size:12px;}

 .alert{padding:11px 16px;border-radius:9px;font-size:13px;margin-bottom:18px;}
 .alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;}
 .alert-danger{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;}

 @media(max-width:768px){
 .sidebar{display:none;}
 .main{margin-left:0;}
 }
 </style>
</head>
<body>
<aside class="sidebar">
 <div class="sidebar-logo">
 <h1>Absensi QR Code</h1>
 <span>Sistem Manajemen Sekolah</span><br>
 <span class="sidebar-role"><?php echo e(ucfirst(auth()->user()->role)); ?></span>
 </div>
 <nav class="sidebar-nav">
 <?php if(auth()->user()->role === 'admin'): ?>
 <div class="nav-section">Menu Utama</div>
 <a href="<?php echo e(route('admin.dashboard')); ?>" class="nav-item <?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Dashboard
 </a>
 <div class="nav-section">Manajemen</div>
 <a href="<?php echo e(route('admin.siswa.index')); ?>" class="nav-item <?php echo e(request()->routeIs('admin.siswa.*') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Data Siswa
 </a>
 <a href="<?php echo e(route('admin.guru.index')); ?>" class="nav-item <?php echo e(request()->routeIs('admin.guru.*') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Data Guru
 </a>
 <div class="nav-section">Laporan</div>
 <a href="<?php echo e(route('admin.rekap.index')); ?>" class="nav-item <?php echo e(request()->routeIs('admin.rekap.*') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Rekap Absensi
 </a>
 <?php elseif(auth()->user()->role === 'guru'): ?>
 <div class="nav-section">Menu Guru</div>
 <a href="<?php echo e(route('guru.home')); ?>" class="nav-item <?php echo e(request()->routeIs('guru.home') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Beranda
 </a>
 <a href="<?php echo e(route('guru.scan')); ?>" class="nav-item <?php echo e(request()->routeIs('guru.scan') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Scan QR Absensi
 </a>
 <a href="<?php echo e(route('guru.absen-manual')); ?>" class="nav-item <?php echo e(request()->routeIs('guru.absen-manual') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Absen Manual
 </a>
 <a href="<?php echo e(route('guru.persetujuan')); ?>" class="nav-item <?php echo e(request()->routeIs('guru.persetujuan') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Persetujuan Izin
 <?php
     $pendingCount = \App\Models\Izin::where('status_pengajuan', 'menunggu')->count();
 ?>
 <?php if($pendingCount > 0): ?>
    <span style="background: #dc2626; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; margin-left: auto;"><?php echo e($pendingCount); ?></span>
 <?php endif; ?>
 </a>
 <a href="<?php echo e(route('guru.rekap')); ?>" class="nav-item <?php echo e(request()->routeIs('guru.rekap') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Rekap Hari Ini
 </a>
 <?php elseif(auth()->user()->role === 'ortu'): ?>
 <div class="nav-section">Menu Wali Murid</div>
 <a href="<?php echo e(route('wali.home')); ?>" class="nav-item <?php echo e(request()->routeIs('wali.home') ? 'active' : ''); ?>">
 <span class="nav-dot"></span> Beranda
 </a>
 <?php endif; ?>
 </nav>
 <div class="sidebar-footer">
 <div class="user-badge">
 <div class="user-avatar"><?php echo e(strtoupper(substr(auth()->user()->name,0,1))); ?></div>
 <div style="flex:1;min-width:0;">
 <div class="user-name"><?php echo e(auth()->user()->name); ?></div>
 <div class="user-role"><?php echo e(ucfirst(auth()->user()->role === 'ortu' ? 'Wali Murid' : auth()->user()->role)); ?></div>
 <form method="POST" action="<?php echo e(route('logout')); ?>">
 <?php echo csrf_field(); ?>
 <button type="submit" class="btn-logout">Keluar</button>
 </form>
 </div>
 </div>
 </div>
</aside>
<main class="main">
 <div class="topbar">
 <div class="topbar-title"><?php echo $__env->yieldContent('page-title', 'Dashboard'); ?></div>
 <div class="topbar-date" id="live-date"></div>
 </div>
 <div class="page-content">
 <?php if(session('success')): ?>
 <div class="alert alert-success"><?php echo e(session('success')); ?></div>
 <?php endif; ?>
 <?php if(session('error') || $errors->any()): ?>
 <div class="alert alert-danger"><?php echo e(session('error') ?? $errors->first()); ?></div>
 <?php endif; ?>
 <?php echo $__env->yieldContent('content'); ?>
 </div>
</main>
<script>
function updateDate(){
 const d=new Date();
 const days=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
 const months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 document.getElementById('live-date').textContent=days[d.getDay()]+', '+d.getDate()+' '+months[d.getMonth()]+' '+d.getFullYear();
}
updateDate();
</script>
</body>
</html>
<?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/layouts/admin.blade.php ENDPATH**/ ?>