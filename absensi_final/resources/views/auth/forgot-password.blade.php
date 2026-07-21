<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Lupa Password - Absensi QR Code</title>
 <style>
 *{margin:0;padding:0;box-sizing:border-box;}
 body{font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;padding:20px;}
 .login-box{width:100%;max-width:400px;background:#f8fafc;padding:40px;border-radius:16px;box-shadow:0 10px 25px rgba(0,0,0,0.2);}
 .login-box h2{font-size:24px;font-weight:800;color:#0f172a;margin-bottom:8px;text-align:center;}
 .login-box .sub{font-size:13.5px;color:#64748b;margin-bottom:28px;text-align:center;line-height:1.5;}
 .field{margin-bottom:18px;}
 .field label{display:block;font-size:11.5px;font-weight:700;color:#334155;margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;}
 .field input{width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:14px;color:#1e293b;font-family:inherit;}
 .field input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,0.1);}
 .btn-masuk{width:100%;padding:13px;background:#2563eb;color:#fff;border:none;border-radius:9px;font-size:15px;font-weight:700;cursor:pointer;margin-top:10px;transition:all 0.2s;}
 .btn-masuk:hover{background:#1d4ed8;transform:translateY(-1px);}
 .btn-kembali{display:block;text-align:center;margin-top:20px;font-size:13px;font-weight:600;color:#64748b;text-decoration:none;}
 .btn-kembali:hover{color:#0f172a;}
 .status-box{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px;padding:12px 14px;font-size:13px;color:#15803d;margin-bottom:20px;line-height:1.4;}
 .error-box{background:#fef2f2;border:1px solid #fecaca;border-radius:9px;padding:12px 14px;font-size:13px;color:#b91c1c;margin-bottom:20px;}
 </style>
</head>
<body>
 <div class="login-box">
 <h2>Lupa Password?</h2>
 <p class="sub">Jangan khawatir! Masukkan email Anda dan kami akan mengirimkan link untuk mengatur ulang password Anda.</p>

 @if(session('status'))
 <div class="status-box">
 <strong>Berhasil!</strong><br>
 {{ session('status') }}
 </div>
 @endif

 @if($errors->any())
 <div class="error-box">
 {{ $errors->first() }}
 </div>
 @endif

 <form method="POST" action="{{ route('password.email') }}">
 @csrf
 <div class="field">
 <label>Alamat Email</label>
 <input type="email" name="email" value="{{ old('email') }}" placeholder="Masukkan email terdaftar" required autofocus>
 </div>

 <button type="submit" class="btn-masuk">Kirim Link Reset</button>
 </form>

 <a href="{{ route('login') }}" class="btn-kembali">Kembali ke Halaman Login</a>
 </div>
</body>
</html>
