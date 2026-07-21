<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>@yield('title', 'Absensi QR') Sistem Absensi</title>
 <style>
 *{margin:0;padding:0;box-sizing:border-box;}
 :root{
 --sidebar-w:240px;
 --navy:#0f2744;
 --navy2:#1a3a5c;
 --blue:#2563eb;
 --blue2:#1d4ed8;
 --green:#16a34a;
 --red:#dc2626;
 --orange:#ea580c;
 --yellow:#d97706;
 --bg:#f0f4f8;
 --card:#fff;
 --text:#1e293b;
 --muted:#64748b;
 --border:#e2e8f0;
 }
 body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}

 /* ===== SIDEBAR ===== */
 .sidebar{width:var(--sidebar-w);background:var(--navy);color:#fff;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;}
 .sidebar-brand{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.07);}
 .brand-name{font-size:17px;font-weight:800;color:#fff;letter-spacing:-.3px;}
 .brand-sub{font-size:11px;color:#7dd3fc;margin-top:2px;}
 .role-badge{display:inline-block;margin-top:8px;padding:3px 10px;border-radius:20px;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;}
 .role-badge.admin{background:rgba(37,99,235,.3);color:#93c5fd;}
 .role-badge.guru{background:rgba(22,163,74,.3);color:#86efac;}
 .role-badge.wali{background:rgba(234,88,12,.25);color:#fdba74;}

 .sidebar-nav{flex:1;padding:14px 0;overflow-y:auto;}
 .nav-group-label{font-size:9.5px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.8px;padding:10px 20px 4px;}
 .nav-link{display:flex;align-items:center;gap:11px;padding:10px 20px;color:#94a3b8;font-size:13.5px;font-weight:500;text-decoration:none;border-left:3px solid transparent;transition:all .15s;}
 .nav-link:hover{background:rgba(255,255,255,.05);color:#e2e8f0;border-left-color:rgba(255,255,255,.15);}
 .nav-link.active{background:rgba(37,99,235,.2);color:#fff;border-left-color:var(--blue);}
 .nav-link .nav-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;}
 .nav-link .nav-dot.blue{background:#3b82f6;}
 .nav-link .nav-dot.green{background:#22c55e;}
 .nav-link .nav-dot.orange{background:#f97316;}
 .nav-link .nav-dot.red{background:#ef4444;}
 .nav-link .nav-dot.yellow{background:#eab308;}
 .nav-link .nav-dot.teal{background:#14b8a6;}
 .nav-link .nav-dot.purple{background:#a855f7;}

 .sidebar-footer{padding:14px 20px;border-top:1px solid rgba(255,255,255,.07);}
 .user-row{display:flex;align-items:center;gap:10px;}
 .user-ava{width:34px;height:34px;background:var(--blue);border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;color:#fff;flex-shrink:0;}
 .user-name{font-size:13px;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
 .user-email{font-size:10.5px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
 .btn-out{font-size:11px;color:#f87171;background:none;border:none;cursor:pointer;padding:2px 0;display:block;text-align:left;}
 .btn-out:hover{color:#fca5a5;}

 /* ===== MAIN ===== */
 .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;overflow:hidden;}
 .topbar{background:var(--card);border-bottom:1px solid var(--border);padding:0 28px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
 .topbar-left{display:flex;align-items:center;gap:12px;}
 .topbar-title{font-size:17px;font-weight:700;color:var(--text);}
 .topbar-right{display:flex;align-items:center;gap:10px;}
 .chip{background:var(--bg);border:1px solid var(--border);padding:5px 13px;border-radius:20px;font-size:12px;color:var(--muted);}
 .page{padding:26px 28px;flex:1;}

 /* ===== STATS ===== */
 .stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:16px;margin-bottom:24px;}
 .stat{background:var(--card);border-radius:14px;padding:18px 20px;border:1px solid var(--border);display:flex;align-items:center;gap:14px;}
 .stat-ico{width:46px;height:46px;border-radius:12px;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
 .stat-ico.b{background:#eff6ff;} .stat-ico.g{background:#f0fdf4;} .stat-ico.o{background:#fff7ed;} .stat-ico.r{background:#fef2f2;} .stat-ico.y{background:#fefce8;} .stat-ico.p{background:#faf5ff;}
 .stat-ico svg{width:22px;height:22px;}
 .stat-num{font-size:26px;font-weight:800;line-height:1;color:var(--text);}
 .stat-lbl{font-size:12px;color:var(--muted);margin-top:2px;}

 /* ===== CARD ===== */
 .card{background:var(--card);border-radius:14px;border:1px solid var(--border);overflow:hidden;}
 .card+.card{margin-top:18px;}
 .ch{padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
 .ct{font-size:14.5px;font-weight:700;color:var(--text);}
 .cb{padding:18px;}
 .grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
 .grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}

 /* ===== TABLE ===== */
 .tbl{width:100%;border-collapse:collapse;font-size:13.5px;}
 .tbl th{background:#f8fafc;padding:9px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border);}
 .tbl td{padding:10px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;}
 .tbl tr:last-child td{border-bottom:none;}
 .tbl tr:hover td{background:#fafbff;}

 /* ===== BADGE ===== */
 .badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11.5px;font-weight:600;}
 .bg{background:#dcfce7;color:#15803d;}
 .br{background:#fee2e2;color:#b91c1c;}
 .bb{background:#dbeafe;color:#1d4ed8;}
 .bo{background:#fff7ed;color:#c2410c;}
 .by{background:#fefce8;color:#a16207;}
 .bgr{background:#f1f5f9;color:#475569;}

 /* ===== FORM ===== */
 .fg{margin-bottom:14px;}
 .fl{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:5px;text-transform:uppercase;letter-spacing:.3px;}
 .fi{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;font-size:13.5px;font-family:inherit;color:var(--text);background:#fff;transition:border .15s;}
 .fi:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 3px rgba(37,99,235,.08);}
 .fg2{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
 .fg3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
 .fg4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:14px;}
 .fg5{display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr;gap:12px;}

 /* ===== BUTTONS ===== */
 .btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;border:none;cursor:pointer;transition:all .15s;text-decoration:none;}
 .btn-p{background:var(--blue);color:#fff;} .btn-p:hover{background:var(--blue2);}
 .btn-g{background:var(--green);color:#fff;} .btn-g:hover{background:#15803d;}
 .btn-r{background:var(--red);color:#fff;} .btn-r:hover{background:#b91c1c;}
 .btn-o{background:var(--orange);color:#fff;} .btn-o:hover{background:#c2410c;}
 .btn-y{background:var(--yellow);color:#fff;} .btn-y:hover{background:#b45309;}
 .btn-ghost{background:#f1f5f9;color:var(--text);border:1px solid var(--border);} .btn-ghost:hover{background:#e2e8f0;}
 .btn-sm{padding:5px 11px;font-size:11.5px;}
 .btn-xs{padding:4px 9px;font-size:11px;}

 /* ===== ALERT ===== */
 .alert{padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:18px;}
 .al-ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;}
 .al-err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;}
 .al-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;}

 /* ===== PROGRESS ===== */
 .prog-row{margin-bottom:10px;}
 .prog-label{display:flex;justify-content:space-between;font-size:12px;color:var(--muted);margin-bottom:4px;}
 .prog-bar{height:6px;background:#e2e8f0;border-radius:3px;overflow:hidden;}
 .prog-fill{height:100%;background:var(--blue);border-radius:3px;transition:width .6s;}

 @media(max-width:900px){.sidebar{transform:translateX(-100%)}.main{margin-left:0}.grid2,.grid3{grid-template-columns:1fr}.fg2,.fg3,.fg4,.fg5{grid-template-columns:1fr 1fr}}
 </style>
</head>
<body>

<aside class="sidebar">
 <div class="sidebar-brand">
 <div class="brand-name">Absensi QR</div>
 <div class="brand-sub">Sistem Manajemen Sekolah</div>
 <span class="role-badge {{ auth()->user()->role }}">{{ ucfirst(auth()->user()->role == 'ortu' ? 'Wali Murid' : auth()->user()->role) }}</span>
 </div>
 <nav class="sidebar-nav">
 @yield('sidebar-nav')
 </nav>
 <div class="sidebar-footer">
 <div class="user-row">
 <div class="user-ava">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</div>
 <div style="flex:1;min-width:0;">
 <div class="user-name">{{ auth()->user()->name }}</div>
 <div class="user-email">{{ auth()->user()->email }}</div>
 <form method="POST" action="{{ route('logout') }}">
 @csrf<button type="submit" class="btn-out">Keluar dari sistem</button>
 </form>
 </div>
 </div>
 </div>
</aside>

<main class="main">
 <div class="topbar">
 <div class="topbar-left">
 <div class="topbar-title">@yield('page-title','Beranda')</div>
 </div>
 <div class="topbar-right">
 <span class="chip" id="live-time"></span>
 </div>
 </div>
 <div class="page">
 @if(session('success'))<div class="alert al-ok">{{ session('success') }}</div>@endif
 @if(session('error'))<div class="alert al-err">{{ session('error') }}</div>@endif
 @if($errors->any())<div class="alert al-err">{{ $errors->first() }}</div>@endif
 @yield('content')
 </div>
</main>

<script>
function tick(){
 const d=new Date();
 const p=n=>String(n).padStart(2,'0');
 const days=['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
 const months=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
 document.getElementById('live-time').textContent=
 days[d.getDay()]+' '+d.getDate()+' '+months[d.getMonth()]+' '+d.getFullYear()+
 ' '+p(d.getHours())+':'+p(d.getMinutes());
}
tick(); setInterval(tick,1000);
</script>
</body>
</html>
