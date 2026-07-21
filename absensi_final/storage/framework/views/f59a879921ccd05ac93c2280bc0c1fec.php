<?php $__env->startSection('title','Dashboard'); ?>
<?php $__env->startSection('page-title','Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="stats-grid">
 <div class="stat-card">
 <div class="stat-icon blue"></div>
 <div><div class="stat-val"><?php echo e($totalSiswa); ?></div><div class="stat-label">Total Siswa Aktif</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon green"></div>
 <div><div class="stat-val"><?php echo e($hadirHariIni); ?></div><div class="stat-label">Hadir Hari Ini</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon orange"></div>
 <div><div class="stat-val"><?php echo e($izinHariIni); ?></div><div class="stat-label">Izin / Sakit Hari Ini</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon red"></div>
 <div><div class="stat-val"><?php echo e($alphaHariIni); ?></div><div class="stat-label">Belum Absen</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon blue"></div>
 <div><div class="stat-val"><?php echo e($totalGuru); ?></div><div class="stat-label">Total Guru</div></div>
 </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

 
 <div class="card">
 <div class="card-header">
 <span class="card-title"> Absensi Terbaru Hari Ini</span>
 <a href="<?php echo e(route('admin.rekap.index')); ?>" class="btn btn-ghost btn-sm">Lihat Semua</a>
 </div>
 <div class="card-body" style="padding:0;">
 <table class="tbl">
 <thead><tr><th>Siswa</th><th>Kelas</th><th>Jam</th><th>Status</th></tr></thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $presensitTerbaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <tr>
 <td style="font-weight:600;"><?php echo e($p->siswa->nama ?? '-'); ?></td>
 <td><?php echo e($p->siswa->kelas ?? '-'); ?></td>
 <td><?php echo e(\Carbon\Carbon::parse($p->created_at)->format('H:i')); ?></td>
 <td><span class="badge <?php echo e($p->status=='Hadir' ? 'badge-green' : 'badge-orange'); ?>"><?php echo e($p->status); ?></span></td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="4" style="text-align:center;color:#94a3b8;padding:24px;">Belum ada absensi hari ini</td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 </div>
 </div>

 
 <div class="card">
 <div class="card-header">
 <span class="card-title"> Kehadiran per Kelas Hari Ini</span>
 </div>
 <div class="card-body" style="padding:0;">
 <table class="tbl">
 <thead><tr><th>Kelas</th><th>Siswa</th><th>Hadir/Izin</th><th>Persentase</th></tr></thead>
 <tbody>
 <?php $__currentLoopData = $rekapPerKelas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
 <tr>
 <td style="font-weight:600;">Kelas <?php echo e($r->kelas); ?></td>
 <td><?php echo e($r->total); ?></td>
 <td><span style="color:#16a34a;font-weight:700;"><?php echo e($r->hadir); ?></span> / <span style="color:#3b82f6;font-weight:700;"><?php echo e($r->izin); ?></span></td>
 <td>
 <div style="display:flex;align-items:center;gap:8px;">
 <div style="flex:1;height:7px;background:#f1f5f9;border-radius:4px;">
 <div style="width:<?php echo e($r->persen); ?>%;height:100%;background:<?php echo e($r->persen>=80 ? '#16a34a' : ($r->persen>=50 ? '#ea580c' : '#dc2626')); ?>;border-radius:4px;"></div>
 </div>
 <span style="font-size:12px;font-weight:700;color:#374151;"><?php echo e($r->persen); ?>%</span>
 </div>
 </td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
 </tbody>
 </table>
 </div>
 </div>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>