package com.absensd.app.ui.wali

import android.Manifest
import android.app.AlertDialog
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.widget.*
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import com.absensd.app.R
import com.absensd.app.data.AnakHomeData
import com.absensd.app.data.FcmTokenRequest
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.login.LoginActivity
import com.absensd.app.utils.SessionManager
import com.absensd.app.utils.TimeUtils
import com.google.firebase.messaging.FirebaseMessaging
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.*

class HomeWaliActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var containerAnak: LinearLayout
    private lateinit var progressBar: ProgressBar
    private lateinit var tvTanggal: TextView
    private lateinit var tvKosong: TextView
    private lateinit var btnLogout: Button
    private lateinit var btnEditProfil: Button

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { isGranted: Boolean ->
        if (!isGranted) {
            Toast.makeText(this, "Izin notifikasi ditolak. Anda mungkin tidak menerima pemberitahuan penting.", Toast.LENGTH_LONG).show()
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_home_wali)
        session = SessionManager(this)

        checkNotificationPermission()
        syncFcmToken()

        containerAnak = findViewById(R.id.containerAnak)
        progressBar   = findViewById(R.id.progressBar)
        tvTanggal     = findViewById(R.id.tvTanggal)
        tvKosong      = findViewById(R.id.tvKosong)
        btnLogout     = findViewById(R.id.btnLogout)
        btnEditProfil = findViewById(R.id.btnEditProfil)

        tvTanggal.text = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id", "ID")).format(Date())

        btnLogout.setOnClickListener {
            lifecycleScope.launch {
                try { RetrofitClient.instance.logout("Bearer " + session.getToken()) } catch (_: Exception) {}
                session.clearSession()
                startActivity(Intent(this@HomeWaliActivity, LoginActivity::class.java))
                finishAffinity()
            }
        }

        btnEditProfil.setOnClickListener {
            tampilkanDialogEditProfil()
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

    private fun tampilkanDialogEditProfil() {
        val dialogView = LayoutInflater.from(this).inflate(R.layout.dialog_edit_profil, null)
        val etNama  = dialogView.findViewById<EditText>(R.id.etNama)
        val etEmail = dialogView.findViewById<EditText>(R.id.etEmail)
        val etPass  = dialogView.findViewById<EditText>(R.id.etPassword)
        val tvInfo  = dialogView.findViewById<TextView>(R.id.tvInfo)

        // Isi nilai awal dari sesi
        etNama.setText(session.getUserName() ?: "")
        etEmail.setText(session.getEmail() ?: "")
        tvInfo.text = "Kosongkan kolom password jika tidak ingin mengubah password."

        AlertDialog.Builder(this)
            .setTitle("Edit Profil Saya")
            .setView(dialogView)
            .setPositiveButton("Simpan") { _, _ ->
                val nama  = etNama.text.toString().trim()
                val email = etEmail.text.toString().trim()
                val pass  = etPass.text.toString().trim()

                if (nama.isEmpty() || email.isEmpty()) {
                    Toast.makeText(this, "Nama dan email tidak boleh kosong", Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }
                if (pass.isNotEmpty() && pass.length < 8) {
                    Toast.makeText(this, "Password minimal 8 karakter", Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }

                simpanProfil(nama, email, pass)
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun simpanProfil(nama: String, email: String, password: String) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val body = mutableMapOf("name" to nama, "email" to email)
                if (password.isNotEmpty()) body["password"] = password

                val resp = RetrofitClient.instance.updateProfile(
                    "Bearer " + session.getToken(),
                    body
                )
                runOnUiThread {
                    if (resp.isSuccessful) {
                        session.saveUserName(nama)
                        session.saveEmail(email)
                        Toast.makeText(this@HomeWaliActivity, "Profil berhasil diperbarui", Toast.LENGTH_SHORT).show()
                    } else {
                        val msg = try {
                            org.json.JSONObject(resp.errorBody()?.string() ?: "{}").optString("message", "Gagal memperbarui profil")
                        } catch (_: Exception) { "Gagal memperbarui profil (${resp.code()})" }
                        Toast.makeText(this@HomeWaliActivity, msg, Toast.LENGTH_LONG).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@HomeWaliActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    private fun loadData() {
        progressBar.visibility = View.VISIBLE
        containerAnak.removeAllViews()
        lifecycleScope.launch {
            try {
                android.util.Log.d("HomeWali", "Token: Bearer " + session.getToken())
                val resp = RetrofitClient.instance.getWaliHome("Bearer " + session.getToken())
                if (resp.isSuccessful) {
                    val body = resp.body()
                    if (body != null) {
                        val dataList = body.data ?: emptyList()
                        runOnUiThread {
                            if (dataList.isEmpty()) {
                                tvKosong.visibility = View.VISIBLE
                            } else {
                                tvKosong.visibility = View.GONE
                                dataList.forEach { addAnakCard(it) }
                            }
                        }
                    }
                } else {
                    runOnUiThread {
                        tvKosong.visibility = View.VISIBLE
                        Toast.makeText(this@HomeWaliActivity, "Gagal memuat data: ${resp.code()}", Toast.LENGTH_SHORT).show()
                    }
                }
            } catch (e: Exception) {
                android.util.Log.e("HomeWali", "Exception: ${e.message}", e)
                runOnUiThread {
                    tvKosong.visibility = View.VISIBLE
                    Toast.makeText(this@HomeWaliActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show()
                }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    private fun addAnakCard(item: AnakHomeData) {
        val card = LayoutInflater.from(this).inflate(R.layout.item_anak_home, containerAnak, false)

        val sId = when {
            item.siswaId != 0 -> item.siswaId
            item.id != 0 -> item.id
            item.siswa?.id != null && item.siswa.id != 0 -> item.siswa.id
            else -> 0
        }

        val sNama  = item.nama ?: item.name ?: item.siswa?.nama ?: "Siswa"
        val sNis   = item.nis ?: item.siswa?.nis ?: ""
        val sKelas = item.kelas ?: item.siswa?.kelas ?: "-"

        card.findViewById<TextView>(R.id.tvNamaAnak).text  = sNama
        card.findViewById<TextView>(R.id.tvKelasAnak).text = "Kelas $sKelas"

        val tvStatus = card.findViewById<TextView>(R.id.tvStatusHariIni)
        val status = item.statusHariIni ?: "Belum Absen"
        tvStatus.text = status

        val bgDrawable = androidx.core.content.ContextCompat.getDrawable(this, R.drawable.bg_status_badge)?.mutate()
        val color = when (status) {
            "Hadir"     -> 0xFF16A34A.toInt()
            "Terlambat" -> 0xFFD97706.toInt()
            "Izin"      -> 0xFF2563EB.toInt()
            "Sakit"     -> 0xFFDC2626.toInt()
            else        -> 0xFF6B7280.toInt()
        }
        (bgDrawable as? android.graphics.drawable.GradientDrawable)?.setColor(color)
        tvStatus.background = bgDrawable

        val tvJam = card.findViewById<TextView>(R.id.tvJamMasuk)
        if (!item.jamMasuk.isNullOrEmpty()) {
            tvJam.visibility = View.VISIBLE
            tvJam.text = "Jam: ${TimeUtils.formatUtcToLocal(item.jamMasuk)}"
        } else {
            tvJam.visibility = View.GONE
        }

        val bulan = item.bulan
        card.findViewById<TextView>(R.id.tvHadir).text     = (bulan?.hadir ?: 0).toString()
        card.findViewById<TextView>(R.id.tvTerlambat).text = (bulan?.terlambat ?: 0).toString()
        card.findViewById<TextView>(R.id.tvIzin).text      = (bulan?.izin ?: 0).toString()
        card.findViewById<TextView>(R.id.tvSakit).text     = (bulan?.sakit ?: 0).toString()
        card.findViewById<TextView>(R.id.tvAlpa).text      = (bulan?.alpa ?: 0).toString()

        card.findViewById<Button>(R.id.btnLihatDetail).setOnClickListener {
            if (sId != 0) {
                startActivity(
                    Intent(this, DetailAnakActivity::class.java)
                        .putExtra("SISWA_ID", sId)
                        .putExtra("SISWA_NAMA", sNama)
                        .putExtra("SISWA_NIS", sNis)
                )
            } else {
                Toast.makeText(this, "ID Siswa tidak ditemukan", Toast.LENGTH_SHORT).show()
            }
        }

        card.findViewById<Button>(R.id.btnAjukanIzin).setOnClickListener {
            if (sId != 0) {
                startActivity(
                    Intent(this, AjukanIzinActivity::class.java)
                        .putExtra("SISWA_ID", sId)
                        .putExtra("SISWA_NAMA", sNama)
                )
            } else {
                Toast.makeText(this, "ID Siswa tidak ditemukan", Toast.LENGTH_SHORT).show()
            }
        }

        card.findViewById<Button>(R.id.btnCetakKartu).setOnClickListener {
            if (sId != 0) {
                startActivity(
                    Intent(this, com.absensd.app.ui.admin.CetakKartuQrActivity::class.java)
                        .putExtra("SISWA_ID", sId)
                        .putExtra("SISWA_NAMA", sNama)
                        .putExtra("SISWA_NIS", sNis)
                        .putExtra("SISWA_KELAS", sKelas)
                        .putExtra("SISWA_QR", item.siswa?.qrPath)
                )
            } else {
                Toast.makeText(this, "ID Siswa tidak ditemukan", Toast.LENGTH_SHORT).show()
            }
        }

        containerAnak.addView(card)
    }

    override fun onResume() { super.onResume(); loadData() }
}
