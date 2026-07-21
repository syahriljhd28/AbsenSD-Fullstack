<!DOCTYPE html>
<html>
<head>
    <title>Daftar Hadir Siswa</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 7pt;
            margin: 0;
            padding: 0;
        }
        .header { text-align: center; font-weight: bold; margin-bottom: 10px; }
        .header h3 { margin: 1px 0; text-transform: uppercase; font-size: 11pt; }

        .info-table { width: 100%; margin-bottom: 5px; border-collapse: collapse; font-size: 8pt; }
        .info-table td { padding: 1px; }

        /* Aturan Super Ketat: Fixed Table Layout */
        table.main-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.main-table th, table.main-table td {
            border: 0.5pt solid black;
            text-align: center;
            padding: 2px 0;
            overflow: hidden;
            white-space: nowrap;
            height: 12pt;
            vertical-align: middle;
        }

        table.main-table thead th { background-color: #f2f2f2; font-weight: bold; font-size: 6.5pt; }

        /* Alokasi Lebar Kolom (Total 100%) */
        .col-no { width: 3%; }
        .col-nis { width: 8%; }
        .col-nama { width: 15%; text-align: left !important; padding-left: 2px !important; }
        .col-lp { width: 3%; }
        /* 31 kolom tanggal @ 2% = 62% */
        .col-tgl { width: 2%; font-size: 6pt; }
        /* 4 kolom rekap @ 2.25% = 9% */
        .col-summary { width: 2.25%; font-weight: bold; background-color: #f9f9f9; }

        .check-mark { color: #10b981; font-weight: bold; }
        .s-mark { color: #3b82f6; font-weight: bold; }
        .i-mark { color: #f59e0b; font-weight: bold; }
        .a-mark { color: #ef4444; font-weight: bold; }

        .footer { margin-top: 15px; width: 100%; }
        .footer-left { float: left; width: 25%; }
        .footer-center { float: left; width: 45%; text-align: center; margin-top: 10px; }
        .footer-right { float: right; width: 30%; text-align: center; margin-top: 10px; }

        .keterangan-box { border: 0.5pt solid black; padding: 3px; width: 90px; margin-bottom: 5px; font-size: 6.5pt; line-height: 1.1; }
        .clear { clear: both; }
    </style>
</head>
<body>
    <div class="header">
        <h3>DAFTAR HADIR SISWA</h3>
        <h3>SD NEGERI TEGAL</h3>
        <h3>TAHUN PELAJARAN 2025/2026</h3>
    </div>

    <?php
        $namaKepsek = \DB::table('settings')->where('key', 'nama_kepsek')->value('value') ?? '.......................';
        $nipKepsek = \DB::table('settings')->where('key', 'nip_kepsek')->value('value') ?? '.......................';
    ?>

    <table class="info-table">
        <tr>
            <td style="width: 50%">Jenis Rombel: <b>Kelas Utama</b> - Nama Rombel: <b>Kelas <?php echo e($kelas); ?></b></td>
            <td style="text-align: right">Semester: <b>Genap</b> - Wali Kelas: <b><?php echo e($waliKelas->name ?? '.......................'); ?></b></td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th rowspan="3" class="col-no">NO</th>
                <th rowspan="3" class="col-nis">NISN/NIS</th>
                <th rowspan="3" class="col-nama">NAMA SISWA</th>
                <th rowspan="3" class="col-lp">L/P</th>
                <th colspan="<?php echo e($daysInMonth); ?>">Bulan <?php echo e($monthName); ?></th>
                <th colspan="4">REKAP</th>
            </tr>
            <tr>
                <th colspan="<?php echo e($daysInMonth); ?>">Tanggal</th>
                <th rowspan="2" class="col-summary">S</th>
                <th rowspan="2" class="col-summary">I</th>
                <th rowspan="2" class="col-summary">A</th>
                <th rowspan="2" class="col-summary">H</th>
            </tr>
            <tr>
                <?php for($d=1; $d<=$daysInMonth; $d++): ?>
                    <th class="col-tgl"><?php echo e($d); ?></th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $siswa = is_array($row) ? $row['siswa'] : $row->siswa;
                // Aturan Ketat: Substring nama agar tidak melar (maks 22 karakter)
                $nama = strtoupper($siswa->nama);
                $displayNama = strlen($nama) > 22 ? substr($nama, 0, 19) . '...' : $nama;
            ?>
            <tr>
                <td><?php echo e($index + 1); ?></td>
                <td><?php echo e($siswa->nis); ?></td>
                <td class="col-nama"><?php echo e($displayNama); ?></td>
                <td><?php echo e($siswa->jenis_kelamin ?? '-'); ?></td>
                <?php for($d=1; $d<=$daysInMonth; $d++): ?>
                    <?php $abs = is_array($row) ? $row['absensi'][$d] : $row->absensi[$d]; ?>
                    <td>
                        <?php if($abs == 'H'): ?>
                            <span class="check-mark">✔</span>
                        <?php elseif($abs == 'S'): ?>
                            <span class="s-mark">S</span>
                        <?php elseif($abs == 'I'): ?>
                            <span class="i-mark">I</span>
                        <?php elseif($abs == 'A'): ?>
                            <span class="a-mark">A</span>
                        <?php endif; ?>
                    </td>
                <?php endfor; ?>
                <?php $total = is_array($row) ? $row['total'] : $row->total; ?>
                <td class="col-summary"><?php echo e(is_array($total) ? ($total['S'] ?: '') : ($total->S ?: '')); ?></td>
                <td class="col-summary"><?php echo e(is_array($total) ? ($total['I'] ?: '') : ($total->I ?: '')); ?></td>
                <td class="col-summary"><?php echo e(is_array($total) ? ($total['A'] ?: '') : ($total->A ?: '')); ?></td>
                <td class="col-summary"><?php echo e(is_array($total) ? ($total['H'] ?: '') : ($total->H ?: '')); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>

    <div class="footer">
        <div class="footer-left">
            <div class="keterangan-box">
                <b>Keterangan:</b><br>
                <span class="check-mark">✔</span>:Hadir | <span class="s-mark">S</span>:Sakit<br>
                <span class="i-mark">I</span>:Izin | <span class="a-mark">A</span>:Alpa
            </div>
            <p style="margin-top: 2px; font-size: 7.5pt; line-height: 1.2;">
                <?php
                    $isArr = is_array($data[0] ?? null);
                    $L = count(array_filter($data, fn($r) => ($isArr ? $r['siswa']->jenis_kelamin : $r->siswa->jenis_kelamin) == 'L'));
                    $P = count(array_filter($data, fn($r) => ($isArr ? $r['siswa']->jenis_kelamin : $r->siswa->jenis_kelamin) == 'P'));
                ?>
                Laki-laki : <?php echo e($L); ?> Orang<br>
                Perempuan : <?php echo e($P); ?> Orang<br>
                <b>Jumlah : <?php echo e(count($data)); ?> Orang</b>
            </p>
        </div>

        <div class="footer-center">
            MENGETAHUI,<br>
            KEPALA SEKOLAH
            <br><br><br>
            <u><b><?php echo e(strtoupper($namaKepsek)); ?></b></u><br>
            NIP. <?php echo e($nipKepsek); ?>

        </div>

        <div class="footer-right">
            PAGEDANGAN, <?php echo e(date('d F Y')); ?><br>
            WALI KELAS
            <br><br><br>
            <u><b><?php echo e(strtoupper($waliKelas->name ?? '.......................')); ?></b></u><br>
            NIP. <?php echo e($waliKelas->nip ?? '.......................'); ?>

        </div>
    </div>
    <div class="clear"></div>
</body>
</html>
<?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/admin/rekap/pdf_grid.blade.php ENDPATH**/ ?>