package com.absensd.app.ui.rekap

import android.Manifest
import android.content.ContentValues
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.provider.MediaStore
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.absensd.app.data.IzinData
import com.absensd.app.data.PresensiData
import com.absensd.app.databinding.ActivityRekapBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import com.google.android.material.chip.Chip
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.io.FileOutputStream
import java.text.SimpleDateFormat
import java.util.*

class RekapActivity : AppCompatActivity() {

    private lateinit var binding: ActivityRekapBinding
    private lateinit var session: SessionManager
    private var currentKelas: String? = null
    private var pendingExportType: String? = null

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) {
            pendingExportType?.let { executeDownload(it) }
        } else {
            Toast.makeText(this, "Izin penyimpanan diperlukan untuk mengunduh rekap.", Toast.LENGTH_LONG).show()
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityRekapBinding.inflate(layoutInflater)
        setContentView(binding.root)
        supportActionBar?.hide()

        session = SessionManager(this)
        currentKelas = intent.getStringExtra("KELAS")

        binding.btnBack.setOnClickListener { finish() }

        setupRangeSpinner()
        
        binding.btnExportCsv.setOnClickListener { checkPermissionAndDownload("csv") }
        binding.btnExportPdf.setOnClickListener { checkPermissionAndDownload("pdf") }

        loadClasses()
        loadRekap(currentKelas)
    }

    private fun setupRangeSpinner() {
        val options = arrayOf("Harian", "Mingguan", "Bulanan")
        val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_item, options)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerRange.adapter = adapter
    }

    private fun checkPermissionAndDownload(type: String) {
        pendingExportType = type
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            executeDownload(type)
        } else {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.WRITE_EXTERNAL_STORAGE) == PackageManager.PERMISSION_GRANTED) {
                executeDownload(type)
            } else {
                requestPermissionLauncher.launch(Manifest.permission.WRITE_EXTERNAL_STORAGE)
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
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }
    }

    private fun setupClassChips(classes: List<String>) {
        binding.chipGroupKelas.removeAllViews()

        val allChip = Chip(this).apply {
            text = "Semua"
            isCheckable = true
            isChecked = currentKelas == null
            setOnClickListener {
                currentKelas = null
                loadRekap(null)
            }
        }
        binding.chipGroupKelas.addView(allChip)

        classes.forEach { k ->
            val chip = Chip(this).apply {
                text = "Kelas $k"
                isCheckable = true
                isChecked = currentKelas == k
                setOnClickListener {
                    currentKelas = k
                    loadRekap(k)
                }
            }
            binding.chipGroupKelas.addView(chip)
        }
    }

    private fun loadRekap(kelas: String?) {
        binding.progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getRekapHariIni(
                    "Bearer " + session.getToken()!!,
                    kelas
                )
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val data = resp.body()!!
                    runOnUiThread {
                        val totalHadirIzin = data.presensis.size + data.izins.count { 
                            it.status_pengajuan == "disetujui" || it.status_pengajuan == "menunggu" || it.status_pengajuan == null 
                        }
                        binding.tvTotal.text = if (kelas == null) "Hadir/Izin (Semua): $totalHadirIzin" else "Hadir/Izin Kelas $kelas: $totalHadirIzin"
                        setupRecycler(data.presensis, data.izins)
                    }
                } else {
                    Toast.makeText(this@RekapActivity, "Gagal memuat rekap", Toast.LENGTH_SHORT).show()
                }
            } catch (e: Exception) {
                Toast.makeText(this@RekapActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            } finally {
                runOnUiThread { binding.progressBar.visibility = View.GONE }
            }
        }
    }

    private fun setupRecycler(presensis: List<PresensiData>, izins: List<IzinData>) {
        binding.rvRekap.layoutManager = LinearLayoutManager(this)
        binding.rvRekap.adapter = RekapAdapter(presensis, izins)
    }

    private fun executeDownload(type: String) {
        val range = binding.spinnerRange.selectedItem.toString().lowercase()
        val token = "Bearer " + session.getToken()!!
        val tanggal = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(Date())
        val kelasParam = currentKelas

        binding.progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = withContext(Dispatchers.IO) {
                    if (type == "csv") {
                        RetrofitClient.instance.exportRekapCsvGuru(token, tanggal, kelasParam, range)
                    } else {
                        RetrofitClient.instance.exportRekapPdfGuru(token, tanggal, kelasParam, range)
                    }
                }

                if (resp.isSuccessful && resp.body() != null) {
                    val ext = if (type == "csv") "csv" else "pdf"
                    val mime = if (type == "csv") "text/csv" else "application/pdf"
                    val kelasName = if (currentKelas == null) "Semua" else "Kelas$currentKelas"
                    val namaFile = "Rekap_${range}_${kelasName}_${tanggal}.$ext"
                    
                    saveFile(resp.body()!!.bytes(), namaFile, mime)
                    runOnUiThread { 
                        Toast.makeText(this@RekapActivity, "Berhasil mengunduh $ext", Toast.LENGTH_SHORT).show() 
                    }
                } else {
                    val rawError = resp.errorBody()?.string() ?: ""
                    val errorMsg = if (rawError.contains("<!DOCTYPE html>")) "Route tidak ditemukan (404)" else rawError
                    runOnUiThread { 
                        Toast.makeText(this@RekapActivity, "Gagal: $errorMsg", Toast.LENGTH_LONG).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@RekapActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { binding.progressBar.visibility = View.GONE }
            }
        }
    }

    private fun saveFile(bytes: ByteArray, namaFile: String, mimeType: String) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            val values = ContentValues().apply {
                put(MediaStore.Downloads.DISPLAY_NAME, namaFile)
                put(MediaStore.Downloads.MIME_TYPE, mimeType)
                put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
            }
            val uri = contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
            uri?.let { contentResolver.openOutputStream(it)?.use { out -> out.write(bytes) } }
        } else {
            val dir = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS)
            if (!dir.exists()) dir.mkdirs()
            FileOutputStream(File(dir, namaFile)).use { it.write(bytes) }
        }
    }
}
