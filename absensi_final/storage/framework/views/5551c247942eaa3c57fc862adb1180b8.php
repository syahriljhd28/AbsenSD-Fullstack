<!DOCTYPE html>
<html>
<head>
    <title>Kartu QR - <?php echo e($siswa->nama); ?></title>
    <style>
        @page { margin: 0; }
        body { font-family: 'Helvetica', sans-serif; background-color: #f8fafc; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }

        .card {
            width: 380px;
            height: 600px;
            background: #ffffff;
            border: 4px solid #803a40;
            border-radius: 25px;
            margin: 50px auto;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .header {
            background-color: #803a40;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding-top: 25px;
        }

        .header-text {
            color: #ffffff;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0;
        }

        .content {
            padding: 20px;
            text-align: center;
        }

        .siswa-name {
            font-size: 24px;
            font-weight: 900;
            color: #0f172a;
            margin: 20px 0 10px 0;
            text-transform: uppercase;
        }

        .qr-section {
            margin: 20px 0;
        }

        .qr-section svg {
            width: 220px;
            height: 220px;
        }

        .divider {
            height: 2px;
            background-color: #e2e8f0;
            margin: 20px 40px;
        }

        .details {
            font-size: 18px;
            color: #334155;
            font-weight: bold;
        }

        .footer {
            position: absolute;
            bottom: 20px;
            width: 100%;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div class="header-text">SDN TEGAL PAGEDANGAN</div>
        </div>

        <div class="content">
            <div class="siswa-name"><?php echo e($siswa->nama); ?></div>

            <div class="qr-section">
                <img src="data:image/svg+xml;base64,<?php echo e($qrcode); ?>" width="200" height="200">
            </div>

            <div class="divider"></div>

            <div class="details">
                NIS: <?php echo e($siswa->nis); ?><br>
                KELAS: <?php echo e($siswa->kelas); ?>

            </div>
        </div>

        <div class="footer">
            Scan QR untuk presensi harian
        </div>
    </div>
</body>
</html>
<?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/admin/siswa/kartu.blade.php ENDPATH**/ ?>