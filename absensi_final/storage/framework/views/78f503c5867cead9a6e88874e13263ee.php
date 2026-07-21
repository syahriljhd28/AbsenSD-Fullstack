<?php $__env->startSection('title', 'Riwayat '.$siswa->nama); ?>
<?php $__env->startSection('page-title', 'Riwayat Absen Siswa'); ?>

<?php $__env->startSection('content'); ?>
<div style="margin-bottom:20px;">
 <a href="<?php echo e(route('admin.siswa.index')); ?>" class="btn btn-ghost"> Kembali ke Data Siswa</a>
</div>


<div class="card" style="margin-bottom:20px;">
 <div class="card-body">
 <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
 <div class="siswa-avatar-lg"><?php echo e(strtoupper(substr($siswa->nama,0,1))); ?></div>
 <div style="flex:1;min-width:200px;">
 <div style="font-size:22px;font-weight:800;color:#0f172a;"><?php echo e($siswa->nama); ?></div>
 <div style="display:flex;gap:16px;margin-top:6px;flex-wrap:wrap;">
 <span class="info-chip"> NIS: <strong><?php echo e($siswa->nis); ?></strong></span>
 <span class="info-chip"> Kelas: <strong><?php echo e($siswa->kelas); ?></strong></span>
 <span class="info-chip"> Wali: <strong><?php echo e($siswa->parent->name ?? 'Belum terhubung'); ?></strong></span>
 </div>
 </div>
 <span class="badge <?php echo e($siswa->status=='Aktif' ? 'badge-green' : 'badge-orange'); ?>" style="font-size:14px;padding:8px 18px;">
 <?php echo e($siswa->status); ?>

 </span>
 </div>
 </div>
</div>


<?php
 $totalHadir = $presensis->where('status','Hadir')->count();
 $totalTerlambat = $presensis->where('status','Terlambat')->count();
 $totalIzin = $izins->where('jenis','Izin')->count();
 $totalSakit = $izins->where('jenis','Sakit')->count();
?>
<div class="stats-grid" style="margin-bottom:20px;">
 <div class="stat-card"><div class="stat-bar green"></div>
 <div><div class="stat-val"><?php echo e($totalHadir); ?></div><div class="stat-label">Total Hadir</div></div></div>
 <div class="stat-card"><div class="stat-bar orange"></div>
 <div><div class="stat-val"><?php echo e($totalTerlambat); ?></div><div class="stat-label">Terlambat</div></div></div>
 <div class="stat-card"><div class="stat-bar blue"></div>
 <div><div class="stat-val"><?php echo e($totalIzin); ?></div><div class="stat-label">Izin</div></div></div>
 <div class="stat-card"><div class="stat-bar red"></div>
 <div><div class="stat-val"><?php echo e($totalSakit); ?></div><div class="stat-label">Sakit</div></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">


<div class="card">
 <div class="card-header">
 <span class="card-title"> Riwayat Kehadiran</span>
 <span class="badge badge-blue"><?php echo e($presensis->total()); ?> data</span>
 </div>
 <table class="tbl">
 <thead>
 <tr>
 <th>Tanggal</th>
 <th style="text-align:center;">Jam Masuk</th>
 <th>Status</th>
 <th>Dicatat Oleh</th>
 </tr>
 </thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $presensis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <tr>
 <td style="font-size:13px;"><?php echo e(\Carbon\Carbon::parse($p->created_at)->isoFormat('D MMM Y, dddd')); ?></td>
 <td style="text-align:center;">
 <span class="jam-badge"><?php echo e(\Carbon\Carbon::parse($p->created_at)->format('H:i')); ?></span>
 </td>
 <td>
 <span class="badge <?php echo e($p->status=='Hadir'?'badge-green':'badge-orange'); ?>">
 <?php echo e($p->status=='Hadir' ? ' '.$p->status : ' '.$p->status); ?>

 </span>
 </td>
 <td style="font-size:12px;color:#64748b;"><?php echo e($p->keterangan ?? 'Scan QR'); ?></td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="4" style="text-align:center;padding:28px;color:#94a3b8;">
 <div style="font-size:28px;margin-bottom:6px;"></div>Belum ada data kehadiran
 </td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 <div style="padding:12px 16px;border-top:1px solid #f1f5f9;"><?php echo e($presensis->links()); ?></div>
</div>


<div class="card">
 <div class="card-header">
 <span class="card-title"> Riwayat Izin & Sakit</span>
 <span class="badge badge-orange"><?php echo e($izins->total()); ?> data</span>
 </div>
 <table class="tbl">
 <thead>
 <tr>
 <th>Tanggal</th>
 <th>Jenis</th>
 <th>Keterangan</th>
 </tr>
 </thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $izins; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $iz): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <tr>
 <td style="font-size:13px;"><?php echo e(\Carbon\Carbon::parse($iz->tanggal)->isoFormat('D MMM Y, dddd')); ?></td>
 <td>
 <span class="badge <?php echo e($iz->jenis=='Sakit'?'badge-red':'badge-blue'); ?>">
 <?php echo e($iz->jenis=='Sakit' ? ' '.$iz->jenis : ' '.$iz->jenis); ?>

 </span>
 </td>
 <td style="color:#64748b;font-size:13px;"><?php echo e($iz->keterangan ?? ''); ?></td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="3" style="text-align:center;padding:28px;color:#94a3b8;">
 <div style="font-size:28px;margin-bottom:6px;"></div>Belum ada data izin/sakit
 </td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 <div style="padding:12px 16px;border-top:1px solid #f1f5f9;"><?php echo e($izins->links()); ?></div>
</div>

</div>

<style>
.siswa-avatar-lg{width:64px;height:64px;border-radius:16px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:800;color:#fff;flex-shrink:0;}
.info-chip{background:#f1f5f9;color:#374151;padding:4px 12px;border-radius:20px;font-size:12.5px;}
.jam-badge{font-weight:800;font-size:14px;color:#0f2744;background:#f0f9ff;padding:3px 10px;border-radius:6px;border:1px solid #bae6fd;}
.btn-ghost{background:#f1f5f9;color:#374151;display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;border:none;cursor:pointer;transition:all .15s;text-decoration:none;}
.btn-ghost:hover{background:#e2e8f0;}
.tbl{width:100%;border-collapse:collapse;font-size:13.5px;}
.tbl thead th{background:#f8fafc;padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #e2e8f0;}
.tbl tbody td{padding:11px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;}
.tbl tbody tr:last-child td{border-bottom:none;}
.tbl tbody tr:hover td{background:#fafbff;}
</style>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/admin/siswa/riwayat.blade.php ENDPATH**/ ?>