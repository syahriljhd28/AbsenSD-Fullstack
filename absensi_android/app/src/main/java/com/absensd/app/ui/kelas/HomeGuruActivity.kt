package com.absensd.app.ui.kelas

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import com.absensd.app.data.FcmTokenRequest
import com.absensd.app.databinding.ActivityHomeGuruBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.login.LoginActivity
import com.absensd.app.ui.rekap.RekapActivity
import com.absensd.app.utils.SessionManager
import com.google.android.material.chip.Chip
import com.google.firebase.messaging.FirebaseMessaging
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.*

class HomeGuruActivity : AppCompatActivity() {

    private lateinit var binding: ActivityHomeGuruBinding
    private lateinit var session: SessionManager
    private var selectedKelas: String? = null

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { isGranted: Boolean ->
        if (!isGranted) {
            Toast.makeText(this, "Izin notifikasi ditolak. Anda mungkin tidak menerima pemberitahuan penting.", Toast.LENGTH_LONG).show()
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityHomeGuruBinding.inflate(layoutInflater)
        setContentView(binding.root)
        session = SessionManager(this)

        checkNotificationPermission()
        syncFcmToken()

        val sdf = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id", "ID"))
        binding.tvTanggal.text = sdf.format(Date())

        loadClasses()
        loadStatistik(null)

        // Absen dengan scan QR / input NIS
        binding.btnMulaiAbsen.setOnClickListener {
            val intent = if (selectedKelas == null) {
                Intent(this, PilihKelasActivity::class.java)
            } else {
                Intent(this, com.absensd.app.ui.scan.ScanActivity::class.java).apply {
                    putExtra("KELAS", selectedKelas)
                }
            }
            startActivity(intent)
        }

        // Absen massal dengan checkbox
        binding.btnAbsenMassal.setOnClickListener {
            val intent = if (selectedKelas == null) {
                Intent(this, PilihKelasActivity::class.java).putExtra("MODE", "massal")
            } else {
                Intent(this, AbsenMassalActivity::class.java).apply {
                    putExtra("KELAS", selectedKelas)
                }
            }
            startActivity(intent)
        }

        binding.btnLihatRekap.setOnClickListener {
            startActivity(Intent(this, RekapActivity::class.java).putExtra("KELAS", selectedKelas))
        }

        binding.btnLogout.setOnClickListener {
            lifecycleScope.launch {
                try { RetrofitClient.instance.logout("Bearer " + session.getToken()) } catch (_: Exception) {}
                session.clearSession()
                startActivity(Intent(this@HomeGuruActivity, LoginActivity::class.java))
                finishAffinity()
            }
        }
    }

    private fun checkNotificationPermission() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) !=
                PackageManager.PERMISSION_GRANTED
            ) {
                requestPermissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
            }
        }
    }

    private fun syncFcmToken() {
        FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
            if (task.isSuccessful) {
                val token = task.result
                lifecycleScope.launch {
                    try {
                        RetrofitClient.instance.updateFcmToken(
                            "Bearer " + session.getToken(),
                            FcmTokenRequest(token)
                        )
                    } catch (_: Exception) { }
                }
            }
        }
    }

    private fun loadClasses() {
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getKelas("Bearer " + session.getToken()!!)
                if (resp.isSuccessful && resp.body()?.success == true) {
                    setupClassChips(resp.body()!!.kelas)
                }
            } catch (_: Exception) {}
        }
    }

    private fun setupClassChips(classes: List<String>) {
        binding.chipGroupKelas.removeAllViews()
        
        // Chip "Semua"
        val allChip = Chip(this).apply {
            text = "Semua"
            isCheckable = true
            isChecked = selectedKelas == null
            setOnClickListener {
                selectedKelas = null
                loadStatistik(null)
            }
        }
        binding.chipGroupKelas.addView(allChip)

        classes.forEach { k ->
            val chip = Chip(this).apply {
                text = "Kelas $k"
                isCheckable = true
                isChecked = selectedKelas == k
                setOnClickListener {
                    selectedKelas = k
                    loadStatistik(k)
                }
            }
            binding.chipGroupKelas.addView(chip)
        }
    }

    private fun loadStatistik(kelas: String?) {
        binding.progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val token = "Bearer " + session.getToken()
                
                // 1. Ambil rekap hari ini
                val resp = RetrofitClient.instance.getRekapHariIni(token, kelas)
                
                // 2. Ambil data semua siswa untuk hitung "Belum Absen"
                // Gunakan query yang sama dengan rekap (kelas null = semua)
                val respSiswa = RetrofitClient.instance.getSiswaByKelas(token, kelas ?: "")
                
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val data = resp.body()!!
                    
                    // Filter data yang statusnya disetujui atau dicatat guru langsung
                    val validIzins = data.izins.filter { 
                        it.status_pengajuan == "disetujui" || it.status_pengajuan == null
                    }
                    
                    val hadir     = data.presensis.count { it.status == "Hadir" }
                    val terlambat = data.presensis.count { it.status == "Terlambat" }
                    
                    val izin      = validIzins.count { it.jenis == "Izin" }
                    val sakit     = validIzins.count { it.jenis == "Sakit" }
                    
                    var totalSiswaInClass = 0
                    if (respSiswa.isSuccessful && respSiswa.body()?.success == true) {
                        totalSiswaInClass = respSiswa.body()!!.siswas.size
                    }

                    val sudahAbsen = data.presensis.size + validIzins.size
                    val belumAbsen = if (totalSiswaInClass > sudahAbsen) totalSiswaInClass - sudahAbsen else 0

                    runOnUiThread {
                        binding.tvHadir.text      = hadir.toString()
                        binding.tvTerlambat.text  = terlambat.toString()
                        binding.tvIzinSakit.text  = (izin + sakit).toString()
                        binding.tvTotalHadir.text = belumAbsen.toString()
                    }
                }
            } catch (e: Exception) {
                e.printStackTrace()
            } finally {
                runOnUiThread { binding.progressBar.visibility = View.GONE }
            }
        }
    }

    override fun onResume() { 
        super.onResume()
        loadStatistik(selectedKelas) 
    }
}
