<?php $__env->startSection('title','Scan QR Absensi'); ?>
<?php $__env->startSection('page-title','Scan QR Absensi'); ?>

<?php $__env->startSection('content'); ?>

<?php if(session('success')): ?>
<div class="alert alert-success"> <?php echo e(session('success')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
<div class="alert alert-danger"> <?php echo e(session('error')); ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start;">

 
 <div>
 <div class="card" style="margin-bottom:16px;">
 <div class="card-header"><span class="card-title"> Cara Absen via QR</span></div>
 <div class="card-body">
 <div class="step-guide">
 <div class="sg-item"><div class="sg-num">1</div><div>Buka aplikasi Android (Guru)</div></div>
 <div class="sg-item"><div class="sg-num">2</div><div>Pilih kelas tap <strong>Scan QR</strong></div></div>
 <div class="sg-item"><div class="sg-num">3</div><div>Arahkan kamera ke kartu QR siswa</div></div>
 <div class="sg-item"><div class="sg-num">4</div><div>Sistem otomatis mencatat kehadiran</div></div>
 </div>

 <div class="info-box" style="margin-top:14px;">
 <div style="font-size:12px;font-weight:700;color:#1e40af;margin-bottom:4px;"> Ketentuan</div>
 <div style="font-size:12px;color:#1d4ed8;line-height:1.7;">
 Scan 07:30 <strong>Hadir</strong><br>
 Scan > 07:30 <strong>Terlambat</strong>
 </div>
 </div>

 <a href="<?php echo e(route('guru.absen-manual')); ?>" class="btn btn-success" style="width:100%;justify-content:center;margin-top:14px;padding:11px;">
 Absen Manual (tanpa QR)
 </a>
 </div>
 </div>

 
 <div class="card">
 <div class="card-body" style="padding:14px 16px;">
 <form method="GET" action="<?php echo e(route('guru.scan')); ?>">
 <label class="form-label" style="margin-bottom:6px;">Filter Kelas</label>
 <div style="display:flex;gap:8px;">
 <select name="kelas" class="form-control" style="flex:1;">
 <option value="">Semua Kelas</option>
 <?php for($i=1;$i<=6;$i++): ?>
 <option value="<?php echo e($i); ?>" <?php echo e($kelas==$i?'selected':''); ?>>Kelas <?php echo e($i); ?></option>
 <?php endfor; ?>
 </select>
 <button type="submit" class="btn btn-primary" style="white-space:nowrap;">Tampilkan</button>
 </div>
 </form>
 </div>
 </div>
 </div>

 
 <div class="card">
 <div class="card-header">
 <span class="card-title"> Status Kehadiran Hari Ini <?php echo e($kelas ? ' Kelas '.$kelas : ''); ?></span>
 <div style="display:flex;gap:8px;align-items:center;">
 <?php
 $sdHadir = $siswas->filter(fn($s) => \App\Models\Presensi::where('siswa_id',$s->id)->whereDate('created_at',today())->exists())->count();
 $sdIzin = $siswas->filter(fn($s) => \App\Models\Izin::where('siswa_id',$s->id)->where('tanggal',today()->toDateString())->exists())->count();
 $belum = $siswas->count() - $sdHadir - $sdIzin;
 ?>
 <span class="badge badge-green"> <?php echo e($sdHadir); ?> Hadir</span>
 <span class="badge badge-blue"> <?php echo e($sdIzin); ?> Izin/Sakit</span>
 <span class="badge badge-gray"> <?php echo e($belum); ?> Belum</span>
 </div>
 </div>
 <div style="overflow-x:auto;">
 <table class="tbl">
 <thead>
 <tr>
 <th style="width:40px;text-align:center;">No</th>
 <th>Nama Siswa</th>
 <th>NIS</th>
 <th style="text-align:center;">Kelas</th>
 <th>Status</th>
 <th>Jam Masuk</th>
 </tr>
 </thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $siswas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <?php
 $p = \App\Models\Presensi::where('siswa_id',$s->id)->whereDate('created_at',today())->first();
 $iz = \App\Models\Izin::where('siswa_id',$s->id)->where('tanggal',today()->toDateString())->first();
 ?>
 <tr>
 <td style="text-align:center;color:#94a3b8;font-size:12px;font-weight:700;"><?php echo e($idx+1); ?></td>
 <td style="font-weight:600;"><?php echo e($s->nama); ?></td>
 <td><span class="nis-badge"><?php echo e($s->nis); ?></span></td>
 <td style="text-align:center;"><span class="badge badge-blue"><?php echo e($s->kelas); ?></span></td>
 <td>
 <?php if($p): ?>
 <span class="badge <?php echo e($p->status=='Hadir'?'badge-green':'badge-orange'); ?>">
 <?php echo e($p->status=='Hadir'?'':''); ?> <?php echo e($p->status); ?>

 </span>
 <?php elseif($iz): ?>
 <span class="badge <?php echo e($iz->jenis=='Sakit'?'badge-red':'badge-blue'); ?>">
 <?php echo e($iz->jenis=='Sakit'?'':''); ?> <?php echo e($iz->jenis); ?>

 <?php if($iz->diajukan_oleh=='wali'): ?>
 <span style="font-size:10px;opacity:.7;">(wali)</span>
 <?php endif; ?>
 </span>
 <?php else: ?>
 <span class="badge badge-gray"> Belum Absen</span>
 <?php endif; ?>
 </td>
 <td style="font-weight:700;color:#0f2744;">
 <?php echo e($p ? \Carbon\Carbon::parse($p->created_at)->format('H:i') : ''); ?>

 </td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="6" style="text-align:center;padding:32px;color:#94a3b8;">
 <div style="font-size:32px;margin-bottom:8px;"></div>Tidak ada data siswa
 </td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 </div>
 </div>
</div>

<style>
.alert{padding:12px 18px;border-radius:10px;margin-bottom:16px;font-weight:600;font-size:13.5px;}
.alert-success{background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;}
.alert-danger{background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;}
.info-box{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:12px 14px;}
.step-guide{display:flex;flex-direction:column;gap:10px;}
.sg-item{display:flex;align-items:flex-start;gap:10px;font-size:13px;color:#374151;}
.sg-num{width:22px;height:22px;border-radius:50%;background:#0f2744;color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;}
.nis-badge{font-family:monospace;font-size:12px;color:#475569;background:#f8fafc;padding:2px 7px;border-radius:5px;border:1px solid #e2e8f0;}
.tbl{width:100%;border-collapse:collapse;font-size:13.5px;}
.tbl thead th{background:#f8fafc;padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #e2e8f0;}
.tbl tbody td{padding:11px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;}
.tbl tbody tr:last-child td{border-bottom:none;}
.tbl tbody tr:hover td{background:#fafbff;}
</style>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/guru/scan.blade.php ENDPATH**/ ?>