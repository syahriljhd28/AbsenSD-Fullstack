<?php $__env->startSection('title','Ajukan Izin / Sakit'); ?>
<?php $__env->startSection('page-title','Ajukan Izin / Sakit'); ?>

<?php $__env->startSection('content'); ?>

<div style="margin-bottom:16px;">
 <a href="<?php echo e(route('wali.home')); ?>" class="btn btn-ghost"> Kembali</a>
</div>

<?php if($errors->any()): ?>
<div class="alert alert-danger"> <?php echo e($errors->first()); ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 380px;gap:20px;align-items:start;">

 
 <div class="card">
 <div class="card-header">
 <span class="card-title"> Form Pengajuan Ketidakhadiran</span>
 </div>
 <div class="card-body">

 
 <div class="siswa-banner">
 <div class="s-avatar"><?php echo e(strtoupper(substr($siswa->nama,0,1))); ?></div>
 <div>
 <div style="font-weight:800;font-size:16px;color:#0f172a;"><?php echo e($siswa->nama); ?></div>
 <div style="font-size:12px;color:#64748b;">Kelas <?php echo e($siswa->kelas); ?> &nbsp;|&nbsp; NIS: <?php echo e($siswa->nis); ?></div>
 </div>
 </div>

 <form method="POST" action="<?php echo e(route('wali.ajukan-izin.simpan')); ?>" enctype="multipart/form-data">
 <?php echo csrf_field(); ?>
 <input type="hidden" name="siswa_id" value="<?php echo e($siswa->id); ?>">

 
 <div class="form-group">
 <label class="form-label">Jenis Ketidakhadiran</label>
 <div class="jenis-grid">
 <label class="jenis-card izin-card <?php echo e(old('jenis')=='Izin'?'selected':''); ?>">
 <input type="radio" name="jenis" value="Izin" required
 <?php echo e(old('jenis')=='Izin'?'checked':''); ?>

 onchange="onJenis(this)">
 <div class="jenis-icon"></div>
 <div class="jenis-title">Izin</div>
 <div class="jenis-desc">Keperluan keluarga, acara, atau alasan lain yang dapat direncanakan sebelumnya</div>
 </label>
 <label class="jenis-card sakit-card <?php echo e(old('jenis')=='Sakit'?'selected':''); ?>">
 <input type="radio" name="jenis" value="Sakit" required
 <?php echo e(old('jenis')=='Sakit'?'checked':''); ?>

 onchange="onJenis(this)">
 <div class="jenis-icon"></div>
 <div class="jenis-title">Sakit</div>
 <div class="jenis-desc">Anak sedang sakit dan tidak bisa hadir. Sertakan surat keterangan dokter jika ada</div>
 </label>
 </div>
 </div>

 
 <div class="form-group">
 <label class="form-label"> Tanggal Tidak Hadir</label>
 <input type="date" name="tanggal" class="form-control"
 value="<?php echo e(old('tanggal', date('Y-m-d'))); ?>" required>
 <p style="font-size:11.5px;color:#94a3b8;margin-top:4px;">
 Bisa diisi untuk hari ini atau hari mendatang
 </p>
 </div>

 
 <div class="form-group">
 <label class="form-label"> Keterangan <span style="color:#dc2626;">*</span></label>
 <textarea name="keterangan" class="form-control" rows="4" required
 placeholder="Contoh: Ananda demam tinggi sejak semalam dan sudah dibawa ke dokter..."
 maxlength="500"><?php echo e(old('keterangan')); ?></textarea>
 <p style="font-size:11.5px;color:#94a3b8;margin-top:4px;">
 Jelaskan alasan ketidakhadiran dengan lengkap (maks. 500 karakter)
 </p>
 </div>

 
 <div class="form-group">
 <label class="form-label"> Lampiran Bukti <span style="color:#94a3b8;font-weight:400;">(opsional)</span></label>
 <div class="upload-area" id="upload-area" onclick="document.getElementById('file-bukti').click()">
 <div id="upload-placeholder">
 <div style="font-size:32px;margin-bottom:8px;"></div>
 <div style="font-weight:600;color:#374151;margin-bottom:4px;">Klik untuk pilih file</div>
 <div style="font-size:12px;color:#94a3b8;">Foto surat dokter, foto kondisi anak, atau bukti lainnya</div>
 <div style="font-size:11px;color:#94a3b8;margin-top:4px;">JPG, PNG, PDF Maks. 5 MB</div>
 </div>
 <div id="upload-preview" style="display:none;text-align:center;">
 <div style="font-size:32px;margin-bottom:6px;" id="file-icon"></div>
 <div style="font-weight:600;color:#16a34a;" id="file-name"></div>
 <div style="font-size:12px;color:#64748b;" id="file-size"></div>
 <button type="button" onclick="clearFile(event)" style="margin-top:8px;font-size:12px;color:#dc2626;background:none;border:none;cursor:pointer;text-decoration:underline;">Hapus file</button>
 </div>
 </div>
 <input type="file" name="bukti" id="file-bukti"
 accept=".jpg,.jpeg,.png,.pdf"
 style="display:none;" onchange="onFileChange(this)">
 </div>

 <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;font-size:14px;">
 Kirim Pengajuan
 </button>
 </form>
 </div>
 </div>

 
 <div>
 <div class="card" style="margin-bottom:16px;">
 <div class="card-header"><span class="card-title"> Alur Pengajuan</span></div>
 <div class="card-body" style="padding:16px 18px;">
 <div class="alur-item"><div class="alur-dot">1</div><div><strong>Wali mengisi form</strong> ini dan upload bukti (jika ada)</div></div>
 <div class="alur-garis"></div>
 <div class="alur-item"><div class="alur-dot">2</div><div>Pengajuan masuk ke guru dengan status <strong>Menunggu</strong></div></div>
 <div class="alur-garis"></div>
 <div class="alur-item"><div class="alur-dot">3</div><div>Guru mereview dan <strong>menyetujui/menolak</strong></div></div>
 <div class="alur-garis"></div>
 <div class="alur-item"><div class="alur-dot" style="background:#16a34a;"></div><div>Jika disetujui, otomatis tercatat sebagai <strong>Izin/Sakit</strong></div></div>

 <div class="tip" style="margin-top:14px;">
 <strong> Tips:</strong> Upload surat dokter untuk pengajuan Sakit agar lebih mudah disetujui guru.
 </div>
 </div>
 </div>

 
 <?php
 $riwayatIzin = \App\Models\Izin::where('siswa_id',$siswa->id)
 ->where('diajukan_oleh','wali')
 ->orderBy('tanggal','desc')->take(5)->get();
 ?>
 <?php if($riwayatIzin->isNotEmpty()): ?>
 <div class="card">
 <div class="card-header"><span class="card-title"> Riwayat Pengajuan</span></div>
 <div style="padding:8px 0;">
 <?php $__currentLoopData = $riwayatIzin; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
 <div class="riwayat-item">
 <span style="font-size:16px;"><?php echo e($r->jenis=='Sakit'?'':''); ?></span>
 <div style="flex:1;">
 <div style="font-weight:600;font-size:13px;"><?php echo e($r->jenis); ?> <?php echo e(\Carbon\Carbon::parse($r->tanggal)->isoFormat('D MMM Y')); ?></div>
 <div style="font-size:11px;color:#64748b;"><?php echo e(Str::limit($r->keterangan,40)); ?></div>
 </div>
 <span class="badge-status <?php echo e($r->status_pengajuan); ?>">
 <?php echo e(['disetujui'=>' Disetujui','menunggu'=>' Menunggu','ditolak'=>' Ditolak'][$r->status_pengajuan] ?? $r->status_pengajuan); ?>

 </span>
 </div>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
 </div>
 </div>
 <?php endif; ?>
 </div>
</div>

<style>
.alert{padding:12px 18px;border-radius:10px;margin-bottom:16px;font-weight:600;font-size:13.5px;}
.alert-danger{background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;}
.btn-ghost{background:#f1f5f9;color:#374151;display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;border:none;cursor:pointer;transition:all .15s;text-decoration:none;}
.btn-ghost:hover{background:#e2e8f0;}

.siswa-banner{display:flex;align-items:center;gap:14px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:14px 16px;margin-bottom:20px;}
.s-avatar{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;color:#fff;flex-shrink:0;}

/* Jenis card */
.jenis-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.jenis-card{display:flex;flex-direction:column;align-items:center;text-align:center;padding:16px 12px;border:2px solid #e2e8f0;border-radius:12px;cursor:pointer;transition:all .15s;gap:6px;}
.jenis-card input{display:none;}
.jenis-card:hover{border-color:#94a3b8;background:#f8fafc;}
.jenis-card.selected.izin-card,.izin-card:has(input:checked){border-color:#3b82f6;background:#eff6ff;}
.jenis-card.selected.sakit-card,.sakit-card:has(input:checked){border-color:#ef4444;background:#fff5f5;}
.jenis-icon{font-size:28px;}
.jenis-title{font-size:15px;font-weight:700;color:#0f172a;}
.jenis-desc{font-size:12px;color:#64748b;line-height:1.5;}

/* Upload area */
.upload-area{border:2px dashed #e2e8f0;border-radius:12px;padding:24px;text-align:center;cursor:pointer;transition:all .15s;min-height:120px;display:flex;align-items:center;justify-content:center;}
.upload-area:hover{border-color:#3b82f6;background:#f0f9ff;}

/* Alur */
.alur-item{display:flex;align-items:flex-start;gap:10px;font-size:13px;color:#374151;}
.alur-dot{width:24px;height:24px;border-radius:50%;background:#0f2744;color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;}
.alur-garis{width:2px;height:14px;background:#e2e8f0;margin-left:11px;}
.tip{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 12px;font-size:12.5px;color:#78350f;}

/* Riwayat */
.riwayat-item{display:flex;align-items:center;gap:10px;padding:10px 16px;border-bottom:1px solid #f1f5f9;}
.riwayat-item:last-child{border-bottom:none;}
.badge-status{font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;}
.badge-status.disetujui{background:#dcfce7;color:#15803d;}
.badge-status.menunggu{background:#fef3c7;color:#92400e;}
.badge-status.ditolak{background:#fee2e2;color:#b91c1c;}
</style>

<script>
function onJenis(radio) {
 document.querySelectorAll('.jenis-card').forEach(c => c.classList.remove('selected'));
 radio.closest('.jenis-card').classList.add('selected');
}
function onFileChange(input) {
 const file = input.files[0];
 if (!file) return;
 const isImg = file.type.startsWith('image/');
 document.getElementById('file-icon').textContent = isImg ? '' : '';
 document.getElementById('file-name').textContent = file.name;
 document.getElementById('file-size').textContent = (file.size/1024/1024).toFixed(2) + ' MB';
 document.getElementById('upload-placeholder').style.display = 'none';
 document.getElementById('upload-preview').style.display = 'block';
}
function clearFile(e) {
 e.stopPropagation();
 document.getElementById('file-bukti').value = '';
 document.getElementById('upload-placeholder').style.display = 'block';
 document.getElementById('upload-preview').style.display = 'none';
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/wali/ajukan_izin.blade.php ENDPATH**/ ?>