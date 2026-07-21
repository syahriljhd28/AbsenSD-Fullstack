<?php $__env->startSection('title','Absen Manual'); ?>
<?php $__env->startSection('page-title','Absen Manual'); ?>

<?php $__env->startSection('content'); ?>

<?php if(session('success')): ?>
<div class="alert alert-success"> <?php echo e(session('success')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
<div class="alert alert-danger"> <?php echo e(session('error')); ?></div>
<?php endif; ?>


<div class="card" style="margin-bottom:16px;">
 <div class="card-body" style="padding:14px 18px;">
 <form method="GET" action="<?php echo e(route('guru.absen-manual')); ?>" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
 <span style="font-size:13px;font-weight:600;color:#374151;white-space:nowrap;">Pilih Kelas:</span>
 <?php for($i=1;$i<=6;$i++): ?>
 <a href="<?php echo e(route('guru.absen-manual', ['kelas'=>$i])); ?>"
 class="kelas-btn <?php echo e($kelas==$i ? 'active' : ''); ?>">Kelas <?php echo e($i); ?></a>
 <?php endfor; ?>
 <a href="<?php echo e(route('guru.absen-manual')); ?>"
 class="kelas-btn <?php echo e(!$kelas ? 'active' : ''); ?>">Semua</a>
 </form>
 </div>
</div>

<form method="POST" action="<?php echo e(route('guru.absen-manual.simpan')); ?>" id="form-manual">
<?php echo csrf_field(); ?>

<div class="card">
 <div class="card-header">
 <div style="display:flex;align-items:center;gap:10px;">
 <span class="card-title"> Absen Manual <?php echo e($kelas ? ' Kelas '.$kelas : ''); ?></span>
 <span class="badge badge-blue"><?php echo e($siswas->count()); ?> siswa</span>
 </div>
 <div style="display:flex;gap:8px;">
 <button type="button" onclick="pilihSemua('Hadir')" class="btn btn-sm btn-ghost"> Set Semua Hadir</button>
 <button type="button" onclick="resetSemua()" class="btn btn-sm btn-ghost"> Reset</button>
 <button type="submit" class="btn btn-primary" id="btn-simpan" onclick="return validasi()">
 Simpan
 </button>
 </div>
 </div>

 
 <div class="counter-bar">
 <div class="counter-item green"><span id="cnt-hadir">0</span><small>Hadir</small></div>
 <div class="counter-item orange"><span id="cnt-terlambat">0</span><small>Terlambat</small></div>
 <div class="counter-item blue"><span id="cnt-izin">0</span><small>Izin</small></div>
 <div class="counter-item red"><span id="cnt-sakit">0</span><small>Sakit</small></div>
 <div class="counter-item gray"><span id="cnt-kosong"><?php echo e($siswas->count()); ?></span><small>Belum Dipilih</small></div>
 </div>

 <div style="overflow-x:auto;">
 <table class="tbl">
 <thead>
 <tr>
 <th style="width:36px;text-align:center;">
 <input type="checkbox" id="cb-all" title="Pilih semua"
 style="width:15px;height:15px;cursor:pointer;" onchange="toggleCheckAll(this)">
 </th>
 <th style="width:36px;text-align:center;">No</th>
 <th>Nama Siswa</th>
 <th style="text-align:center;width:80px;">Kelas</th>
 <th style="width:240px;">Status Kehadiran</th>
 <th>Keterangan</th>
 <th>Status Saat Ini</th>
 </tr>
 </thead>
 <tbody>
 <?php $__empty_1 = true; $__currentLoopData = $siswas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
 <?php
 $p = \App\Models\Presensi::where('siswa_id',$s->id)->whereDate('created_at',today())->first();
 $iz = \App\Models\Izin::where('siswa_id',$s->id)->where('tanggal',today()->toDateString())->first();
 $sudah = $p || $iz;
 ?>
 <tr class="row-siswa <?php echo e($sudah ? 'row-sudah' : ''); ?>" data-id="<?php echo e($s->id); ?>">
 
 <td style="text-align:center;">
 <?php if(!$sudah): ?>
 <input type="checkbox" class="cb-siswa" data-idx="<?php echo e($idx); ?>"
 style="width:15px;height:15px;cursor:pointer;accent-color:#16a34a;"
 onchange="onCheckbox(this,<?php echo e($idx); ?>)">
 <?php else: ?>
 <span style="font-size:16px;">
 <?php if($p): ?> <?php echo e($p->status=='Hadir'?'':''); ?>

 <?php else: ?> <?php echo e($iz->jenis=='Sakit'?'':''); ?> <?php endif; ?>
 </span>
 <?php endif; ?>
 </td>

 <td style="text-align:center;color:#94a3b8;font-size:12px;font-weight:700;"><?php echo e($idx+1); ?></td>

 <td>
 <div style="display:flex;align-items:center;gap:8px;">
 <div class="av"><?php echo e(strtoupper(substr($s->nama,0,1))); ?></div>
 <span style="font-weight:600;<?php echo e($sudah?'color:#94a3b8':''); ?>"><?php echo e($s->nama); ?></span>
 <?php if(!$sudah && \App\Models\Izin::where('siswa_id', $s->id)->where('status_pengajuan', 'menunggu')->exists()): ?>
    <span title="Ada pengajuan izin baru" style="width: 8px; height: 8px; background: #dc2626; border-radius: 50%; display: inline-block; margin-left: 4px; animation: pulse 2s infinite;"></span>
 <?php endif; ?>
 </div>
 <?php if(!$sudah): ?>
 <input type="hidden" name="absen[<?php echo e($idx); ?>][nis]" value="<?php echo e($s->nis); ?>" class="input-nis" data-idx="<?php echo e($idx); ?>">
 <?php endif; ?>
 </td>

 <td style="text-align:center;"><span class="badge badge-blue"><?php echo e($s->kelas); ?></span></td>

 
 <td>
 <?php if(!$sudah): ?>
 <div class="status-picker" id="picker-<?php echo e($idx); ?>">
 <label class="sp-option hadir">
 <input type="radio" name="absen[<?php echo e($idx); ?>][status]" value="Hadir"
 class="sp-radio" data-idx="<?php echo e($idx); ?>" onchange="onStatus(this)">
 <span> Hadir</span>
 </label>
 <label class="sp-option terlambat">
 <input type="radio" name="absen[<?php echo e($idx); ?>][status]" value="Terlambat"
 class="sp-radio" data-idx="<?php echo e($idx); ?>" onchange="onStatus(this)">
 <span> Terlambat</span>
 </label>
 <label class="sp-option izin">
 <input type="radio" name="absen[<?php echo e($idx); ?>][status]" value="Izin"
 class="sp-radio" data-idx="<?php echo e($idx); ?>" onchange="onStatus(this)">
 <span> Izin</span>
 </label>
 <label class="sp-option sakit">
 <input type="radio" name="absen[<?php echo e($idx); ?>][status]" value="Sakit"
 class="sp-radio" data-idx="<?php echo e($idx); ?>" onchange="onStatus(this)">
 <span> Sakit</span>
 </label>
 </div>
 <?php else: ?>
 <span class="badge <?php echo e($p ? ($p->status=='Hadir'?'badge-green':'badge-orange') : ($iz->jenis=='Sakit'?'badge-red':'badge-blue')); ?>">
 <?php echo e($p ? $p->status : $iz->jenis); ?>

 </span>
 <?php endif; ?>
 </td>

 
 <td>
 <?php if(!$sudah): ?>
 <input type="text" name="absen[<?php echo e($idx); ?>][keterangan]"
 class="form-control-sm ket-input" id="ket-<?php echo e($idx); ?>"
 placeholder="Keterangan izin/sakit..."
 style="display:none;min-width:160px;">
 <?php else: ?>
 <span style="font-size:12px;color:#94a3b8;">
 <?php echo e($p ? 'Scan QR / manual' : ($iz->keterangan ?? '')); ?>

 </span>
 <?php endif; ?>
 </td>

 
 <td>
 <?php if($sudah): ?>
 <div style="font-size:11px;color:#64748b;">
 <?php echo e($p ? \Carbon\Carbon::parse($p->created_at)->format('H:i') : today()->format('d M Y')); ?>

 </div>
 <?php else: ?>
 <span class="badge badge-gray" style="font-size:11px;">Belum</span>
 <?php endif; ?>
 </td>
 </tr>
 <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
 <tr><td colspan="7" style="text-align:center;padding:32px;color:#94a3b8;">
 <div style="font-size:32px;margin-bottom:8px;"></div>Pilih kelas terlebih dahulu
 </td></tr>
 <?php endif; ?>
 </tbody>
 </table>
 </div>

 <div style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:8px;">
 <button type="button" onclick="pilihSemua('Hadir')" class="btn btn-ghost"> Set Semua Hadir</button>
 <button type="submit" class="btn btn-primary" style="padding:10px 28px;" onclick="return validasi()">
 Simpan Absensi
 </button>
 </div>
</div>
</form>

<style>
.alert{padding:12px 18px;border-radius:10px;margin-bottom:16px;font-weight:600;font-size:13.5px;}
.alert-success{background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;}
.alert-danger{background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;}

.kelas-btn{padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;color:#374151;background:#f1f5f9;text-decoration:none;border:1.5px solid transparent;transition:all .15s;}
.kelas-btn:hover{background:#e2e8f0;}
.kelas-btn.active{background:#0f2744;color:#fff;border-color:#0f2744;}

.counter-bar{display:flex;border-bottom:1px solid #f1f5f9;}
.counter-item{flex:1;display:flex;flex-direction:column;align-items:center;padding:12px 8px;gap:2px;}
.counter-item span{font-size:20px;font-weight:800;}
.counter-item small{font-size:11px;color:#94a3b8;font-weight:500;}
.counter-item.green span{color:#16a34a;} .counter-item.orange span{color:#ea580c;}
.counter-item.blue span{color:#2563eb;} .counter-item.red span{color:#dc2626;}
.counter-item.gray span{color:#94a3b8;}

.row-sudah{opacity:.55;}
.row-sudah:hover td{background:#f8fafc!important;}

.av{width:28px;height:28px;border-radius:8px;background:#dbeafe;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:#1e40af;flex-shrink:0;}

/* Status picker */
.status-picker{display:flex;gap:4px;flex-wrap:wrap;}
.sp-option{display:flex;align-items:center;gap:0;cursor:pointer;}
.sp-option input{display:none;}
.sp-option span{padding:4px 8px;border-radius:6px;font-size:12px;font-weight:600;border:1.5px solid #e2e8f0;color:#64748b;transition:all .12s;white-space:nowrap;}
.sp-option.hadir input:checked ~ span{background:#dcfce7;border-color:#86efac;color:#15803d;}
.sp-option.terlambat input:checked ~ span{background:#fff7ed;border-color:#fed7aa;color:#c2410c;}
.sp-option.izin input:checked ~ span{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8;}
.sp-option.sakit input:checked ~ span{background:#fee2e2;border-color:#fca5a5;color:#b91c1c;}
.sp-option:hover span{border-color:#94a3b8;color:#374151;}

.form-control-sm{border:1.5px solid #e2e8f0;border-radius:8px;padding:5px 10px;font-size:12.5px;color:#374151;outline:none;}
.form-control-sm:focus{border-color:#3b82f6;}

.btn-ghost{background:#f1f5f9;color:#374151;border:none;} .btn-ghost:hover{background:#e2e8f0;}

.tbl{width:100%;border-collapse:collapse;font-size:13.5px;}
.tbl thead th{background:#f8fafc;padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #e2e8f0;}
.tbl tbody td{padding:10px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;}
.tbl tbody tr:last-child td{border-bottom:none;}
.tbl tbody tr:not(.row-sudah):hover td{background:#fafbff;}

@keyframes pulse {
  0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
  70% { transform: scale(1); box-shadow: 0 0 0 5px rgba(220, 38, 38, 0); }
  100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
}
</style>

<script>
const counts = {Hadir:0,Terlambat:0,Izin:0,Sakit:0};
let totalBelum = <?php echo e($siswas->filter(fn($s)=>!\App\Models\Presensi::where('siswa_id',$s->id)->whereDate('created_at',today())->exists() && !\App\Models\Izin::where('siswa_id',$s->id)->where('tanggal',today()->toDateString())->exists())->count()); ?>;

function updateCounter(){
 document.getElementById('cnt-hadir').textContent = counts.Hadir;
 document.getElementById('cnt-terlambat').textContent= counts.Terlambat;
 document.getElementById('cnt-izin').textContent = counts.Izin;
 document.getElementById('cnt-sakit').textContent = counts.Sakit;
 const dipilih = counts.Hadir+counts.Terlambat+counts.Izin+counts.Sakit;
 document.getElementById('cnt-kosong').textContent = totalBelum - dipilih;
}

function onCheckbox(cb, idx){
 const row = cb.closest('tr');
 const picker = document.getElementById('picker-'+idx);
 if(!cb.checked){
 // uncheck clear radio
 const radios = picker?.querySelectorAll('.sp-radio');
 radios?.forEach(r => {
 if(r.checked){ counts[r.value]--; r.checked=false; }
 });
 document.getElementById('ket-'+idx).style.display='none';
 updateCounter();
 }
}

function onStatus(radio){
 const idx = radio.dataset.idx;
 const cb = document.querySelector(`.cb-siswa[data-idx="${idx}"]`);
 const ket = document.getElementById('ket-'+idx);
 const picker = document.getElementById('picker-'+idx);

 // Update count: kurangi status lama
 picker.querySelectorAll('.sp-radio').forEach(r => {
 if(r !== radio && r.dataset.idx === idx){
 // do nothing here handled by radio group
 }
 });
 // Hitung ulang semua
 Object.keys(counts).forEach(k => counts[k]=0);
 document.querySelectorAll('.sp-radio:checked').forEach(r => counts[r.value]++);

 // Auto-check checkbox
 if(cb) cb.checked = true;

 // Tampilkan keterangan kalau Izin/Sakit
 if(ket){
 const showKet = radio.value === 'Izin' || radio.value === 'Sakit';
 ket.style.display = showKet ? 'block' : 'none';
 if(showKet) ket.focus();
 }
 updateCounter();
}

function toggleCheckAll(master){
 document.querySelectorAll('.cb-siswa').forEach(cb => {
 if(master.checked && !cb.checked) cb.click();
 else if(!master.checked && cb.checked) {
 cb.checked = false;
 const idx = cb.dataset.idx;
 const picker = document.getElementById('picker-'+idx);
 picker?.querySelectorAll('.sp-radio').forEach(r => { if(r.checked){ counts[r.value]--; r.checked=false; }});
 const ket = document.getElementById('ket-'+idx);
 if(ket) ket.style.display='none';
 }
 });
 Object.keys(counts).forEach(k => counts[k]=0);
 document.querySelectorAll('.sp-radio:checked').forEach(r => counts[r.value]++);
 updateCounter();
}

function pilihSemua(status){
 document.querySelectorAll('.cb-siswa').forEach(cb => {
 cb.checked = true;
 const idx = cb.dataset.idx;
 const radio = document.querySelector(`input[name="absen[${idx}][status]"][value="${status}"]`);
 if(radio && !radio.checked){ radio.checked=true; onStatus(radio); }
 });
}

function resetSemua(){
 document.querySelectorAll('.cb-siswa').forEach(cb => { cb.checked = false; });
 document.querySelectorAll('.sp-radio').forEach(r => { r.checked = false; });
 document.querySelectorAll('.ket-input').forEach(k => { k.style.display='none'; k.value=''; });
 Object.keys(counts).forEach(k => counts[k]=0);
 updateCounter();
}

function validasi(){
 // Ambil hanya baris yang di-check dan pastikan ada status
 const rows = document.querySelectorAll('.cb-siswa:checked');
 if(rows.length === 0){
 alert(' Pilih minimal 1 siswa terlebih dahulu!');
 return false;
 }
 let invalid = false;
 rows.forEach(cb => {
 const idx = cb.dataset.idx;
 const picked = document.querySelector(`input[name="absen[${idx}][status]"]:checked`);
 if(!picked){ invalid = true; cb.closest('tr').style.outline='2px solid red'; }
 else cb.closest('tr').style.outline='none';
 });
 if(invalid){
 alert(' Semua siswa yang dipilih harus mempunyai status kehadiran!');
 return false;
 }

 const total = rows.length;
 if(!confirm(` Simpan keterangan untuk ${total} siswa?`)) return false;

 // Hapus input untuk yang tidak di-check (agar tidak terkirim)
 document.querySelectorAll('.cb-siswa').forEach(cb => {
 const idx = cb.dataset.idx;
 const nis = document.querySelector(`.input-nis[data-idx="${idx}"]`);
 const radios = document.querySelectorAll(`input[name="absen[${idx}][status]"]`);
 const ket = document.getElementById('ket-'+idx);

 if(!cb.checked){
 if(nis) nis.disabled = true;
 if(radios) radios.forEach(r => r.disabled = true);
 if(ket) ket.disabled = true;
 }
 });

 return true;
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\kp\KP_FINAL_FIXED\output_project\absensi_final\resources\views/guru/absen_manual.blade.php ENDPATH**/ ?>