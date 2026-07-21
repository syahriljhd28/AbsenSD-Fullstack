package com.absensd.app.ui.kelas

import android.graphics.Color
import android.os.Bundle
import android.view.View
import android.widget.*
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.data.SiswaData
import com.absensd.app.data.IzinData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import com.absensd.app.R
import kotlinx.coroutines.launch

class AbsenMassalActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var rvSiswa: RecyclerView
    private lateinit var btnSimpan: Button
    private lateinit var btnPilihSemua: Button
    private lateinit var progressBar: ProgressBar
    private lateinit var tvKeterangan: TextView
    
    private lateinit var tvStatHadir: TextView
    private lateinit var tvStatIzin: TextView
    private lateinit var tvStatSakit: TextView
    private lateinit var tvStatBelum: TextView

    private var kelas: String = ""
    private val selectedNis = mutableSetOf<String>()
    private val selectedIzin = mutableMapOf<String, String>() // NIS -> "Izin" or "Sakit"
    private val mapIzinWali = mutableMapOf<Int, IzinData>() // SiswaId -> IzinData
    private var siswas: List<SiswaData> = emptyList()
    private val sudahAbsenMap = mutableMapOf<Int, String>() // id -> status (Hadir, Izin, Sakit, dll)

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_absen_massal)
        session = SessionManager(this)
        kelas = intent.getStringExtra("KELAS") ?: ""

        rvSiswa      = findViewById(R.id.rvSiswa)
        btnSimpan    = findViewById(R.id.btnSimpan)
        btnPilihSemua = findViewById(R.id.btnPilihSemua)
        progressBar  = findViewById(R.id.progressBar)
        tvKeterangan = findViewById(R.id.tvKeterangan)
        
        tvStatHadir  = findViewById(R.id.tvStatHadir)
        tvStatIzin   = findViewById(R.id.tvStatIzin)
        tvStatSakit  = findViewById(R.id.tvStatSakit)
        tvStatBelum  = findViewById(R.id.tvStatBelum)

        title = if (kelas.isNotEmpty()) "Absen Manual — Kelas $kelas" else "Absen Manual"
        rvSiswa.layoutManager = LinearLayoutManager(this)

        loadSiswa()

        btnPilihSemua.setOnClickListener {
            val belumAbsen = siswas.filter { it.id !in sudahAbsenMap.keys }
            if (selectedNis.size == belumAbsen.size) {
                selectedNis.clear()
            } else {
                selectedNis.clear()
                selectedIzin.clear()
                selectedNis.addAll(belumAbsen.map { it.nis })
            }
            updateAdapter()
            updateCounter()
        }

        btnSimpan.setOnClickListener {
            if (selectedNis.isEmpty() && selectedIzin.isEmpty()) {
                Toast.makeText(this, "Pilih status siswa dulu!", Toast.LENGTH_SHORT).show()
                return@setOnClickListener
            }
            val total = selectedNis.size + selectedIzin.size
            AlertDialog.Builder(this)
                .setTitle("Simpan Kehadiran")
                .setMessage("Simpan data untuk $total siswa?")
                .setPositiveButton("Simpan") { _, _ -> simpanAbsenMassal() }
                .setNegativeButton("Batal", null)
                .show()
        }
    }

    private fun loadSiswa() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val token = "Bearer " + session.getToken()
                val resp = RetrofitClient.instance.getSiswaByKelas(token, kelas)
                val rekapResp = RetrofitClient.instance.getRekapHariIni(token, kelas)
                val pengajuanResp = RetrofitClient.instance.getPengajuanIzin(token)

                if (resp.isSuccessful && resp.body() != null) {
                    siswas = resp.body()?.siswas ?: emptyList()
                    if (rekapResp.isSuccessful) {
                        val body = rekapResp.body()
                        sudahAbsenMap.clear()
                        body?.presensis?.forEach { p ->
                            p.siswaId?.let { id -> sudahAbsenMap[id] = p.status ?: "HADIR" }
                        }
                        body?.izins?.forEach { i ->
                            // Hanya masukkan ke map "Sudah" jika sudah disetujui atau dicatat guru
                            if (i.status_pengajuan == "disetujui" || i.status_pengajuan == null) {
                                i.siswaId?.let { id -> sudahAbsenMap[id] = i.jenis.uppercase() }
                            }
                        }
                    }
                    if (pengajuanResp.isSuccessful && pengajuanResp.body() != null) {
                        mapIzinWali.clear()
                        pengajuanResp.body()?.data?.forEach {
                             mapIzinWali[it.siswaId] = it
                        }
                    }
                    runOnUiThread {
                        updateAdapter()
                        updateCounter()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AbsenMassalActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    private fun updateAdapter() {
        rvSiswa.adapter = AbsenMassalAdapter(siswas, selectedNis, selectedIzin, mapIzinWali, sudahAbsenMap) {
            updateCounter()
        }
    }

    private fun updateCounter() {
        val countHadir = selectedNis.size
        val countIzin = selectedIzin.values.count { it == "Izin" }
        val countSakit = selectedIzin.values.count { it == "Sakit" }
        val totalBelumAbsen = siswas.count { it.id !in sudahAbsenMap.keys }
        val countBelum = totalBelumAbsen - countHadir - countIzin - countSakit

                tvStatHadir.text = countHadir.toString()
                tvStatIzin.text = countIzin.toString()
                tvStatSakit.text = countSakit.toString()
                tvStatBelum.text = (if (countBelum < 0) 0 else countBelum).toString()
                
                // Update colors for better visibility
                tvStatHadir.setTextColor(Color.parseColor("#10B981"))
                tvStatIzin.setTextColor(Color.parseColor("#3B82F6"))
                tvStatSakit.setTextColor(Color.parseColor("#EF4444"))

        tvKeterangan.text = "${siswas.size} total siswa | $totalBelumAbsen belum absen"
        btnSimpan.text = if (countHadir + countIzin + countSakit == 0) "Simpan" else "Simpan (${countHadir + countIzin + countSakit})"
    }

    private fun simpanAbsenMassal() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val token = "Bearer " + session.getToken()
                
                // Construct the combined request
                val req = com.absensd.app.data.AbsenMassalRequest(
                    nisList = selectedNis.toList(),
                    izinList = selectedIzin
                )
                
                val resp = RetrofitClient.instance.absenMassal(token, req)
                
                runOnUiThread {
                    if (resp.isSuccessful && resp.body()?.success == true) {
                        Toast.makeText(this@AbsenMassalActivity, "Berhasil disimpan!", Toast.LENGTH_SHORT).show()
                        finish()
                    } else {
                        val errorMsg = try {
                            resp.errorBody()?.string()?.let { org.json.JSONObject(it).optString("message", "Gagal menyimpan") }
                        } catch (_: Exception) { null } ?: "Gagal menyimpan"
                        Toast.makeText(this@AbsenMassalActivity, errorMsg, Toast.LENGTH_LONG).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AbsenMassalActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }
}
