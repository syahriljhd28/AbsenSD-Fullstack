<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Daftar Wali Murid Absensi QR</title>
 <style>
 *{margin:0;padding:0;box-sizing:border-box;}
 body{font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh;display:flex;background:#0f172a;}
 .left{flex:1;display:flex;align-items:center;justify-content:center;padding:48px;position:relative;overflow:hidden;background:#0f2744;}
 .left-content{position:relative;z-index:1;max-width:380px;color:#fff;}
 .left h1{font-size:30px;font-weight:800;line-height:1.2;margin-bottom:12px;color:#fff;}
 .left h1 span{color:#38bdf8;}
 .left p{font-size:14px;color:#94a3b8;line-height:1.7;margin-bottom:32px;}
 .step{display:flex;align-items:flex-start;gap:14px;margin-bottom:18px;}
 .step-num{width:28px;height:28px;background:#2563eb;color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;margin-top:1px;}
 .step-text strong{display:block;font-size:14px;color:#e2e8f0;margin-bottom:2px;}
 .step-text span{font-size:12px;color:#64748b;}

 .right{width:480px;background:#f8fafc;display:flex;align-items:center;justify-content:center;padding:48px 40px;}
 .form-box{width:100%;}
 .form-box h2{font-size:24px;font-weight:800;color:#0f172a;margin-bottom:4px;}
 .form-box .sub{font-size:13px;color:#64748b;margin-bottom:28px;}
 .field{margin-bottom:18px;}
 .field label{display:block;font-size:11.5px;font-weight:700;color:#334155;margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;}
 .field input{width:100%;padding:11px 14px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:14px;color:#1e293b;font-family:inherit;}
 .field input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1);}
 .btn-submit{width:100%;padding:13px;background:#16a34a;color:#fff;border:none;border-radius:9px;font-size:15px;font-weight:700;cursor:pointer;margin-top:4px;}
 .btn-submit:hover{background:#15803d;}
 .error{background:#fef2f2;border:1px solid #fecaca;border-radius:9px;padding:11px 14px;font-size:13px;color:#b91c1c;margin-bottom:18px;}
 .divider{text-align:center;margin:20px 0;font-size:13px;color:#94a3b8;}
 .info-box{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px 16px;font-size:13px;color:#1d4ed8;line-height:1.6;}
 .btn-login{display:block;text-align:center;margin-top:16px;padding:11px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:13px;color:#374151;font-weight:600;text-decoration:none;}
 .btn-login:hover{background:#f1f5f9;}
 @media(max-width:768px){.left{display:none;}.right{width:100%;}}
 </style>
</head>
<body>
<div class="left">
 <div class="left-content">
 <h1>Daftar sebagai<br><span>Wali Murid</span></h1>
 <p>Pantau kehadiran putra/putri Anda secara real-time melalui web atau aplikasi Android.</p>
 <div class="step">
 <div class="step-num">1</div>
 <div class="step-text">
 <strong>Buat akun</strong>
 <span>Isi nama, email, dan password</span>
 </div>
 </div>
 <div class="step">
 <div class="step-num">2</div>
 <div class="step-text">
 <strong>Hubungi admin sekolah</strong>
 <span>Minta admin menghubungkan akun Anda dengan data anak</span>
 </div>
 </div>
 <div class="step">
 <div class="step-num">3</div>
 <div class="step-text">
 <strong>Pantau kehadiran</strong>
 <span>Lihat status harian dan riwayat lengkap anak</span>
 </div>
 </div>
 </div>
</div>
<div class="right">
 <div class="form-box">
 <h2>Buat Akun Wali Murid</h2>
 <p class="sub">Gratis tidak perlu kode khusus</p>

 @if($errors->any())
 <div class="error">{{ $errors->first() }}</div>
 @endif

 <form method="POST" action="{{ route('wali.register') }}">
 @csrf
 <div class="field">
 <label>Nama Lengkap</label>
 <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama Anda" required>
 </div>
 <div class="field">
 <label>Email</label>
 <input type="email" name="email" value="{{ old('email') }}" placeholder="email@gmail.com" required>
 </div>
 <div class="field">
 <label>Password</label>
 <input type="password" name="password" placeholder="Min. 8 karakter" required>
 </div>
 <div class="field">
 <label>Konfirmasi Password</label>
 <input type="password" name="password_confirmation" placeholder="Ulangi password" required>
 </div>
 <button type="submit" class="btn-submit">Buat Akun</button>
 </form>

 <div class="divider">Sudah punya akun?</div>
 <a href="{{ route('login') }}" class="btn-login">Masuk ke Akun</a>

 <div class="info-box" style="margin-top:20px;">
 Setelah daftar, hubungi admin sekolah dengan menyebutkan email Anda agar data anak dapat dihubungkan ke akun ini.
 </div>
 </div>
</div>
</body>
</html>
