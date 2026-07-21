
<?php $__env->startSection('title','Persetujuan Izin'); ?>
<?php $__env->startSection('page-title','Persetujuan Izin'); ?>
<?php $__env->startSection('content'); ?>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 18px;">
        <form method="GET" action="<?php echo e(route('guru.persetujuan')); ?>" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <span style="font-size:13px;font-weight:600;color:#374151;white-space:nowrap;">Filter Kelas:</span>
            <select name="kelas" class="form-control" style="width:140px;" onchange="this.form.submit()">
                <option value="">Semua Kelas</option>
                <?php for($i=1;$i<=6;$i++): ?>
                <option value="<?php echo e($i); ?>" <?php echo e($kelas==$i?'selected':''); ?>>Kelas <?php echo e($i); ?></option>
                <?php endfor; ?>
            </select>
            <a href="<?php echo e(route('guru.persetujuan')); ?>" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Daftar Pengajuan Izin/Sakit dari Wali Murid</span>
    </div>
    <div class="card-body">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Jenis</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Berkas</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $pengajuans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td style="font-weight:600;"><?php echo e($p->siswa->nama); ?></td>
                    <td><?php echo e($p->siswa->kelas); ?></td>
                    <td>
                        <span class="badge <?php echo e($p->jenis == 'Izin' ? 'badge-blue' : 'badge-orange'); ?>">
                            <?php echo e($p->jenis); ?>

                        </span>
                    </td>
                    <td><?php echo e($p->tanggal->format('d/m/Y')); ?></td>
                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo e($p->keterangan); ?>">
                        <?php echo e($p->keterangan); ?>

                    </td>
                    <td>
                        <?php if($p->bukti_path): ?>
                            <a href="/api/lampiran/<?php echo e($p->bukti_path); ?>" target="_blank" class="btn btn-ghost btn-sm">
                                Lihat Berkas
                            </a>
                        <?php else: ?>
                            <span style="color:#94a3b8; font-size:12px;">Tanpa Berkas</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex; gap:8px;">
                            <form action="<?php echo e(route('guru.persetujuan.konfirmasi', $p->id)); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="aksi" value="disetujui">
                                <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                            </form>
                            <form action="<?php echo e(route('guru.persetujuan.konfirmasi', $p->id)); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="aksi" value="ditolak">
                                <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="7" style="text-align:center;padding:40px;color:#94a3b8;">
                        Tidak ada pengajuan izin yang menunggu persetujuan.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/guru/persetujuan.blade.php ENDPATH**/ ?>