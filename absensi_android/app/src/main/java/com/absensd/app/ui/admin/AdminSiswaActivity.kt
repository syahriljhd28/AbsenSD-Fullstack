package com.absensd.app.ui.admin

import android.app.Activity
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.view.*
import android.widget.*
import android.widget.ArrayAdapter
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.SiswaAdminData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch
import org.apache.poi.ss.usermodel.WorkbookFactory
import java.io.InputStream

class AdminSiswaActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var rvSiswa: RecyclerView
    private lateinit var progressBar: ProgressBar
    private lateinit var etCari: EditText
    private lateinit var btnTambah: Button
    private lateinit var btnImportExcel: Button
    private lateinit var btnNaikKelas: Button
    private var allSiswa: List<SiswaAdminData> = emptyList()
    private var allWali: List<com.absensd.app.data.ParentData> = emptyList()

    private val pickExcel = registerForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        uri?.let { prosesExcel(it) }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_admin_siswa)
        session = SessionManager(this)
        title   = "Data Siswa"

        rvSiswa       = findViewById(R.id.rvSiswa)
        progressBar   = findViewById(R.id.progressBar)
        etCari        = findViewById(R.id.etCari)
        btnTambah     = findViewById(R.id.btnTambahSiswa)
        btnImportExcel= findViewById(R.id.btnImportExcel)
        btnNaikKelas  = findViewById(R.id.btnNaikKelas)

        rvSiswa.layoutManager = LinearLayoutManager(this)

        etCari.addTextChangedListener(object : android.text.TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, st: Int, c: Int, a: Int) {}
            override fun onTextChanged(s: CharSequence?, st: Int, c: Int, a: Int) { filter(s.toString()) }
            override fun afterTextChanged(s: android.text.Editable?) {}
        })

        btnTambah.setOnClickListener { showTambahSiswaDialog() }
        btnImportExcel.setOnClickListener { pickExcel.launch("application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") }
        btnNaikKelas.setOnClickListener { showNaikKelasDialog() }

        loadSiswa()
        loadWali()
    }

    private fun loadWali() {
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getAdminWali("Bearer " + session.getToken())
                if (resp.isSuccessful && resp.body()?.success == true) {
                    allWali = resp.body()!!.data
                }
            } catch (_: Exception) {}
        }
    }

    private fun loadSiswa() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getAdminSiswa("Bearer " + session.getToken())
                if (resp.isSuccessful && resp.body()?.success == true) {
                    allSiswa = resp.body()!!.data
                    runOnUiThread { showList(allSiswa) }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminSiswaActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    private fun filter(q: String) {
        val filtered = if (q.isEmpty()) allSiswa
        else allSiswa.filter { it.nama.contains(q, true) || it.nis.contains(q, true) || it.kelas.toString() == q }
        showList(filtered)
    }

    private fun showList(list: List<SiswaAdminData>) {
        rvSiswa.adapter = AdminSiswaAdapter(list,
            onEditStatus = { siswa -> showEditStatusDialog(siswa) },
            onHubungWali = { siswa -> showHubungWaliDialog(siswa) },
            onRiwayat    = { siswa -> startActivity(Intent(this, RiwayatSiswaActivity::class.java).putExtra("SISWA_ID", siswa.id).putExtra("SISWA_NAMA", siswa.nama)) },
            onCetakKartu = { siswa ->
                val intent = Intent(this, CetakKartuQrActivity::class.java).apply {
                    putExtra("SISWA_ID", siswa.id)
                    putExtra("SISWA_NAMA", siswa.nama)
                    putExtra("SISWA_NIS", siswa.nis)
                    putExtra("SISWA_KELAS", siswa.kelas.toString())
                }
                startActivity(intent)
            }
        )
    }

    private fun showTambahSiswaDialog() {
        val v = LayoutInflater.from(this).inflate(R.layout.dialog_tambah_siswa, null)
        val etEmailWali = v.findViewById<AutoCompleteTextView>(R.id.etEmailWali)
        
        // Setup AutoComplete for Wali
        val waliNames = allWali.map { "${it.name} (${it.email})" }
        val adapter = ArrayAdapter(this, android.R.layout.simple_dropdown_item_1line, waliNames)
        etEmailWali.setAdapter(adapter)

        AlertDialog.Builder(this)
            .setTitle("Tambah Siswa Baru")
            .setView(v)
            .setPositiveButton("Simpan") { _, _ ->
                val nis   = v.findViewById<EditText>(R.id.etNis).text.toString().trim()
                val nama  = v.findViewById<EditText>(R.id.etNama).text.toString().trim()
                val kelas = v.findViewById<EditText>(R.id.etKelas).text.toString().trim()
                val waliInput = etEmailWali.text.toString().trim()
                
                // Extract email from "Name (email)" or just use as is
                val emailWali = if (waliInput.contains("(") && waliInput.endsWith(")")) {
                    waliInput.substringAfterLast("(").substringBeforeLast(")")
                } else {
                    waliInput
                }
                
                if (nis.isEmpty() || nama.isEmpty() || kelas.isEmpty()) {
                    Toast.makeText(this, "Field bertanda * wajib diisi!", Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }
                simpanSiswa(nis, nama, kelas, emailWali)
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun simpanSiswa(nis: String, nama: String, kelas: String, emailWali: String) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val params = mutableMapOf("nis" to nis, "nama" to nama, "kelas" to kelas)
                if (emailWali.isNotEmpty()) params["email_wali"] = emailWali
                
                val resp = RetrofitClient.instance.tambahSiswa(
                    "Bearer " + session.getToken(),
                    params
                )
                runOnUiThread {
                    if (resp.isSuccessful) {
                        Toast.makeText(this@AdminSiswaActivity, "✅ Siswa berhasil ditambahkan!", Toast.LENGTH_SHORT).show()
                        loadSiswa()
                    } else {
                        Toast.makeText(this@AdminSiswaActivity, "Gagal: ${resp.message()}", Toast.LENGTH_SHORT).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminSiswaActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    // ── Import dari Excel ──────────────────────────────────────────────────
    private fun prosesExcel(uri: Uri) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val inputStream: InputStream = contentResolver.openInputStream(uri)!!
                val workbook  = WorkbookFactory.create(inputStream)
                val sheet     = workbook.getSheetAt(0)
                val dataList  = mutableListOf<Map<String, String>>()
                val errors    = mutableListOf<String>()
                var currentKelas: String? = null

                for (i in 0..sheet.lastRowNum) {
                    val row = sheet.getRow(i) ?: continue
                    
                    // 1. Deteksi Kelas dari Header (Cari pola "Kelas 1" s/d "Kelas 6")
                    for (c in 0 until row.lastCellNum) {
                        val cellVal = row.getCell(c)?.toString() ?: ""
                        if (cellVal.contains("Kelas", ignoreCase = true)) {
                            val regex = Regex("Kelas\\s*([1-6])", RegexOption.IGNORE_CASE)
                            regex.find(cellVal)?.let {
                                currentKelas = it.groupValues[1]
                            }
                        }
                    }

                    // 2. Baca Baris Data (Cek jika kolom 0 berisi No urut numerik)
                    val col0 = row.getCell(0)?.toString()?.trim() ?: ""
                    val col0Num = col0.replace(".0", "").toIntOrNull()
                    
                    if (col0Num != null && col0Num > 0 && col0Num < 100) {
                        // Ini kemungkinan baris data (No urut)
                        // Template Absensi: Col 1 = NISN/NIS, Col 2 = Nama
                        val nisRaw = row.getCell(1)?.toString()?.trim() ?: ""
                        val nis = if (nisRaw.contains("/")) nisRaw.substringAfterLast("/").trim() else nisRaw.replace(".0", "")
                        val nama = row.getCell(2)?.toString()?.trim() ?: ""
                        
                        // Fallback jika formatnya sederhana (A=NIS, B=Nama, C=Kelas)
                        if (nis.isEmpty() && nama.isNotEmpty()) {
                             // Lewati
                        } else if (currentKelas != null && nis.isNotEmpty() && nama.isNotEmpty()) {
                             dataList.add(mapOf("nis" to nis, "nama" to nama, "kelas" to currentKelas!!))
                        } else {
                            // Cek format simple A=NIS, B=Nama, C=Kelas
                            val simpleNis = col0.replace(".0", "")
                            val simpleNama = row.getCell(1)?.toString()?.trim() ?: ""
                            val simpleKelas = row.getCell(2)?.toString()?.trim()?.replace(".0", "") ?: ""
                            if (simpleNis.length > 4 && simpleNama.isNotEmpty() && simpleKelas.isNotEmpty()) {
                                dataList.add(mapOf("nis" to simpleNis, "nama" to simpleNama, "kelas" to simpleKelas))
                            }
                        }
                    }
                }

                workbook.close()
                inputStream.close()

                if (dataList.isEmpty()) {
                    runOnUiThread {
                        progressBar.visibility = View.GONE
                        Toast.makeText(this@AdminSiswaActivity, "Tidak ada data valid di file Excel!", Toast.LENGTH_LONG).show()
                    }
                    return@launch
                }

                // Konfirmasi sebelum import
                runOnUiThread {
                    progressBar.visibility = View.GONE
                    AlertDialog.Builder(this@AdminSiswaActivity)
                        .setTitle("📊 Konfirmasi Import")
                        .setMessage("Ditemukan ${dataList.size} siswa siap diimport.\n${if (errors.isNotEmpty()) "⚠️ ${errors.size} baris dilewati (tidak lengkap)." else ""}\n\nLanjutkan import?")
                        .setPositiveButton("Import") { _, _ -> kirimImport(dataList) }
                        .setNegativeButton("Batal", null)
                        .show()
                }

            } catch (e: Exception) {
                runOnUiThread {
                    progressBar.visibility = View.GONE
                    Toast.makeText(this@AdminSiswaActivity, "Gagal baca Excel: ${e.message}", Toast.LENGTH_LONG).show()
                }
            }
        }
    }

    private fun kirimImport(dataList: List<Map<String, String>>) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val siswas = dataList.map { 
                    com.absensd.app.data.SiswaImportData(
                        it["nis"] ?: "",
                        it["nama"] ?: "",
                        it["kelas"] ?: ""
                    )
                }
                val resp = RetrofitClient.instance.importSiswa(
                    "Bearer " + session.getToken(),
                    com.absensd.app.data.ImportSiswaRequest(siswas)
                )
                runOnUiThread {
                    if (resp.isSuccessful && resp.body()?.success == true) {
                        val body = resp.body()!!
                        val msg  = "✅ Berhasil import ${body.berhasil} siswa.\n" +
                                   if (body.gagal > 0) "⚠️ ${body.gagal} gagal (NIS duplikat).\n${body.errors?.take(3)?.joinToString("\n") ?: ""}" else ""
                        AlertDialog.Builder(this@AdminSiswaActivity)
                            .setTitle("Hasil Import")
                            .setMessage(msg)
                            .setPositiveButton("OK") { _, _ -> loadSiswa() }
                            .show()
                    } else {
                        Toast.makeText(this@AdminSiswaActivity, "Import gagal: ${resp.message()}", Toast.LENGTH_SHORT).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminSiswaActivity, "Error: ${e.message}", Toast.LENGTH_LONG).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    // ── Edit status siswa ──────────────────────────────────────────────────
    private fun showEditStatusDialog(siswa: SiswaAdminData) {
        val opsi = arrayOf("Aktif", "Lulus", "Pindah", "Tinggal")
        AlertDialog.Builder(this)
            .setTitle("Ubah Status: ${siswa.nama}")
            .setItems(opsi) { _, idx ->
                val status = opsi[idx]
                progressBar.visibility = View.VISIBLE
                lifecycleScope.launch {
                    try {
                        val resp = RetrofitClient.instance.editStatusSiswa(
                            "Bearer " + session.getToken(), siswa.id, mapOf("status" to status)
                        )
                        runOnUiThread {
                            if (resp.isSuccessful) {
                                Toast.makeText(this@AdminSiswaActivity, "✅ Status diubah ke $status", Toast.LENGTH_SHORT).show()
                                loadSiswa()
                            } else {
                                val errorBody = resp.errorBody()?.string()
                                val message = try {
                                    org.json.JSONObject(errorBody).getString("message")
                                } catch (e: Exception) {
                                    "Gagal ubah status"
                                }
                                Toast.makeText(this@AdminSiswaActivity, message, Toast.LENGTH_SHORT).show()
                            }
                        }
                    } catch (e: Exception) {
                        runOnUiThread { Toast.makeText(this@AdminSiswaActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
                    } finally { runOnUiThread { progressBar.visibility = View.GONE } }
                }
            }.show()
    }

    // ── Hubungkan ke wali ──────────────────────────────────────────────────
    private fun showHubungWaliDialog(siswa: SiswaAdminData) {
        val etInput = EditText(this).apply { hint = "Email atau Nama Lengkap Wali"; inputType = android.text.InputType.TYPE_CLASS_TEXT }
        AlertDialog.Builder(this)
            .setTitle("Hubungkan Wali: ${siswa.nama}")
            .setMessage("Masukkan email atau nama lengkap akun wali yang sudah terdaftar:")
            .setView(etInput)
            .setPositiveButton("Hubungkan") { _, _ ->
                val query = etInput.text.toString().trim()
                if (query.isEmpty()) return@setPositiveButton
                lifecycleScope.launch {
                    try {
                        val resp = RetrofitClient.instance.hubungWali(
                            "Bearer " + session.getToken(), siswa.id, mapOf("wali" to query)
                        )
                        runOnUiThread {
                            if (resp.isSuccessful) { 
                                val msg = resp.body()?.message ?: "Wali berhasil dihubungkan!"
                                Toast.makeText(this@AdminSiswaActivity, "✅ $msg", Toast.LENGTH_SHORT).show()
                                loadSiswa() 
                            }
                            else Toast.makeText(this@AdminSiswaActivity, "Gagal: Wali tidak ditemukan", Toast.LENGTH_SHORT).show()
                        }
                    } catch (e: Exception) {
                        runOnUiThread { Toast.makeText(this@AdminSiswaActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
                    }
                }
            }
            .setNegativeButton("Batal", null).show()
    }

    // ── Naik kelas massal ─────────────────────────────────────────────────
    private fun showNaikKelasDialog() {
        AlertDialog.Builder(this)
            .setTitle("⬆️ Naik Kelas Massal")
            .setMessage("Semua siswa aktif akan dinaikkan satu kelas.\nSiswa kelas 6 akan dinonaktifkan.\n\nLanjutkan?")
            .setPositiveButton("Ya, Naik Kelas") { _, _ ->
                progressBar.visibility = View.VISIBLE
                lifecycleScope.launch {
                    try {
                        val resp = RetrofitClient.instance.naikKelas("Bearer " + session.getToken())
                        runOnUiThread {
                            if (resp.isSuccessful) { Toast.makeText(this@AdminSiswaActivity, "✅ Naik kelas berhasil!", Toast.LENGTH_SHORT).show(); loadSiswa() }
                            else Toast.makeText(this@AdminSiswaActivity, "Gagal naik kelas", Toast.LENGTH_SHORT).show()
                        }
                    } catch (e: Exception) {
                        runOnUiThread { Toast.makeText(this@AdminSiswaActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
                    } finally { runOnUiThread { progressBar.visibility = View.GONE } }
                }
            }
            .setNegativeButton("Batal", null).show()
    }
}
