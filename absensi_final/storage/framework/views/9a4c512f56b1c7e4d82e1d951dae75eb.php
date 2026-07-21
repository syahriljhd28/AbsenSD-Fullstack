<?php $__env->startSection('title','Riwayat '.$siswa->nama); ?>
<?php $__env->startSection('page-title','Riwayat Absen'); ?>
<?php $__env->startSection('content'); ?>

<div style="margin-bottom:18px;">
 <a href="<?php echo e(route('wali.home')); ?>" class="btn btn-ghost btn-sm">Kembali ke Beranda</a>
</div>

<div class="card" style="margin-bottom:18px;">
 <div class="card-body" style="padding:16px 20px;display:flex;align-items:center;gap:16px;">
 <div style="width:48px;height:48px;background:#dbeafe;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;color:#1d4ed8;flex-shrink:0;">
 <?php echo e(strtoupper(substr($siswa->nama,0,1))); ?>

 </div>
 <div>
 <div style="font-size:18px;font-weight:800;color:#0f172a;"><?php echo e($siswa->nama); ?></div>
 <div style="font-size:13px;color:#64748b;margin-top:2px;">Kelas <?php echo e($siswa->kelas); ?> &nbsp;|&nbsp; NIS: <?php echo e($siswa->nis); ?></div>
 </div>
 </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
 <div class="card">
 <div class="card-header">
 <span class="card-title">Riwayat Kehadiran</span>
 <span style="font-size:12px;color:#64748b;"><?php echo e($presensis->total()); ?> data</span>
 </div>
 <table class="tbl">
 <thead><tr><th>Tanggal</th><th>Jam</th><th>Status</th></tr></thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $presensis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <tr>
 <td><?php echo e(\Carbon\Carbon::parse($p->created_at)->isoFormat('D MMM Y')); ?></td>
 <td style="font-weight:700;color:#1e3a5f;"><?php echo e(\Carbon\Carbon::parse($p->created_at)->format('H:i')); ?></td>
 <td><span class="badge <?php echo e($p->status=='Hadir'?'badge-green':'badge-orange'); ?>"><?php echo e($p->status); ?></span></td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="3" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada data</td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 <div style="padding:12px 16px;"><?php echo e($presensis->links()); ?></div>
 </div>

 <div class="card">
 <div class="card-header">
 <span class="card-title">Riwayat Izin dan Sakit</span>
 <span style="font-size:12px;color:#64748b;"><?php echo e($izins->total()); ?> data</span>
 </div>
 <table class="tbl">
 <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Berkas</th></tr></thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $izins; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $iz): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <tr>
 <td><?php echo e(\Carbon\Carbon::parse($iz->tanggal)->isoFormat('D MMM Y')); ?></td>
 <td><span class="badge <?php echo e($iz->jenis=='Sakit'?'badge-red':'badge-blue'); ?>"><?php echo e($iz->jenis); ?></span></td>
 <td style="color:#64748b;font-size:13px;"><?php echo e($iz->keterangan ?? '-'); ?></td>
 <td>
    <?php if($iz->bukti_path): ?>
        <a href="/api/lampiran/<?php echo e($iz->bukti_path); ?>" target="_blank" class="btn btn-ghost btn-sm">Lihat</a>
    <?php else: ?>
        <span style="color:#cbd5e1">-</span>
    <?php endif; ?>
 </td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada data</td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 <div style="padding:12px 16px;"><?php echo e($izins->links()); ?></div>
 </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/wali/riwayat.blade.php ENDPATH**/ ?>