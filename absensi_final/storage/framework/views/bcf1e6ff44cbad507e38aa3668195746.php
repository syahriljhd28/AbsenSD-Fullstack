<?php $__env->startSection('title','Beranda Guru'); ?>
<?php $__env->startSection('page-title','Beranda'); ?>
<?php $__env->startSection('content'); ?>

<div class="stats-grid">
 <div class="stat-card">
 <div class="stat-bar green"></div>
 <div><div class="stat-val"><?php echo e($hadirHariIni); ?></div><div class="stat-label">Hadir Hari Ini</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-bar orange"></div>
 <div><div class="stat-val"><?php echo e($terlambat); ?></div><div class="stat-label">Terlambat</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-bar blue"></div>
 <div><div class="stat-val"><?php echo e($izinHariIni); ?></div><div class="stat-label">Izin / Sakit</div></div>
 </div>
 <div class="stat-card" onclick="location.href='<?php echo e(route('guru.persetujuan')); ?>'" style="cursor:pointer;">
 <div class="stat-bar <?php echo e($menungguPersetujuan > 0 ? 'red' : 'green'); ?>"></div>
 <div><div class="stat-val"><?php echo e($menungguPersetujuan); ?></div><div class="stat-label">Butuh Persetujuan</div></div>
 </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

 <div class="card">
 <div class="card-header">
 <span class="card-title">Absensi Terbaru Hari Ini</span>
 <a href="<?php echo e(route('guru.rekap')); ?>" class="btn btn-ghost btn-sm">Lihat Semua</a>
 </div>
 <table class="tbl">
 <thead><tr><th>Siswa</th><th>Kelas</th><th>Jam</th><th>Status</th></tr></thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $absenTerbaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <tr>
 <td style="font-weight:600;"><?php echo e($p->siswa->nama ?? '-'); ?></td>
 <td><?php echo e($p->siswa->kelas ?? '-'); ?></td>
 <td style="font-weight:700;color:#1e3a5f;"><?php echo e(\Carbon\Carbon::parse($p->created_at)->format('H:i')); ?></td>
 <td><span class="badge <?php echo e($p->status=='Hadir'?'badge-green':'badge-orange'); ?>"><?php echo e($p->status); ?></span></td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="4" style="text-align:center;padding:28px;color:#94a3b8;">Belum ada absensi hari ini</td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 </div>

 <div class="card">
 <div class="card-header"><span class="card-title">Aksi Cepat</span></div>
 <div class="card-body" style="display:flex;flex-direction:column;gap:12px;">
 <a href="<?php echo e(route('guru.scan')); ?>" class="btn btn-primary" style="justify-content:center;padding:14px;">
 Input Absensi Siswa
 </a>
 <a href="<?php echo e(route('guru.persetujuan')); ?>" class="btn btn-ghost" style="justify-content:center;padding:14px; position:relative;">
 Persetujuan Izin
 <?php if($menungguPersetujuan > 0): ?>
 <span style="position:absolute; top:-5px; right:-5px; background:red; color:white; border-radius:50%; width:20px; height:20px; font-size:12px; display:flex; align-items:center; justify-content:center;"><?php echo e($menungguPersetujuan); ?></span>
 <?php endif; ?>
 </a>
 <a href="<?php echo e(route('guru.rekap')); ?>" class="btn btn-ghost" style="justify-content:center;padding:14px;">
 Lihat Rekap Hari Ini
 </a>
 </div>
 </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/guru/home.blade.php ENDPATH**/ ?>