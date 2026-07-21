package com.absensd.app.ui.admin

import android.Manifest
import android.app.DatePickerDialog
import android.content.ContentValues
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.provider.MediaStore
import android.view.View
import android.widget.*
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import android.view.LayoutInflater
import android.view.ViewGroup
import com.absensd.app.R
import com.absensd.app.data.RekapKelasData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.io.FileOutputStream
import java.text.SimpleDateFormat
import java.util.*

class AdminRekapActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var rvRekap: RecyclerView
    private lateinit var rvSummaryKelas: RecyclerView
    private lateinit var progressBar: ProgressBar
    private lateinit var tvTanggal: TextView
    private lateinit var btnPilihTanggal: Button
    private lateinit var btnExportCsv: Button
    private lateinit var btnExportPdf: Button
    private lateinit var spinnerRange: Spinner
    
    private lateinit var tvStatHadir: TextView
    private lateinit var tvStatTerlambat: TextView
    private lateinit var tvStatIzinSakit: TextView

    private var tanggal = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())

    private var pendingExport: String = ""

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) { if (pendingExport == "csv") downloadCsv() else downloadPdf() }
        else Toast.makeText(this, "Izin penyimpanan diperlukan.", Toast.LENGTH_LONG).show()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_admin_rekap)

        session         = SessionManager(this)
        rvRekap         = findViewById(R.id.rvRekap)
        rvSummaryKelas  = findViewById(R.id.rvSummaryKelas)
        progressBar     = findViewById(R.id.progressBar)
        tvTanggal       = findViewById(R.id.tvTanggal)
        btnPilihTanggal = findViewById(R.id.btnPilihTanggal)
        btnExportCsv    = findViewById(R.id.btnExportCsv)
        btnExportPdf    = findViewById(R.id.btnExportPdf)
        spinnerRange    = findViewById(R.id.spinnerRange)
        
        tvStatHadir     = findViewById(R.id.tvStatHadir)
        tvStatTerlambat = findViewById(R.id.tvStatTerlambat)
        tvStatIzinSakit = findViewById(R.id.tvStatIzinSakit)
        
        title           = "Rekap Absensi"

        val rangeOptions = arrayOf("Harian", "Mingguan", "Bulanan", "Semester")
        val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_item, rangeOptions)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        spinnerRange.adapter = adapter

        rvRekap.layoutManager = LinearLayoutManager(this)
        rvSummaryKelas.layoutManager = LinearLayoutManager(this)

        tvTanggal.text = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id","ID")).format(Date())

        btnPilihTanggal.setOnClickListener {
            val cal = Calendar.getInstance()
            DatePickerDialog(this, { _, y, m, d ->
                val calendar = Calendar.getInstance()
                calendar.set(y, m, d)
                tanggal = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(calendar.time)
                tvTanggal.text = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id","ID")).format(calendar.time)
                loadRekap()
            }, cal.get(Calendar.YEAR), cal.get(Calendar.MONTH), cal.get(Calendar.DAY_OF_MONTH)).show()
        }

        btnExportCsv.setOnClickListener { pendingExport = "csv"; checkPermissionAndExport() }
        btnExportPdf.setOnClickListener { pendingExport = "pdf"; checkPermissionAndExport() }

        loadRekap()
    }

    private fun loadRekap() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getAdminRekap("Bearer " + session.getToken(), tanggal)
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val body = resp.body()!!
                    runOnUiThread {
                        val hadir     = body.presensis.count { it.status == "Hadir" }
                        val terlambat = body.presensis.count { it.status == "Terlambat" }
                        val izin      = body.izins.count { it.jenis == "Izin" }
                        val sakit     = body.izins.count { it.jenis == "Sakit" }
                        
                        tvStatHadir.text = hadir.toString()
                        tvStatTerlambat.text = terlambat.toString()
                        tvStatIzinSakit.text = (izin + sakit).toString()
                        
                        rvRekap.adapter = AdminRekapAdapter(body.presensis, body.izins)
                        rvSummaryKelas.adapter = SummaryKelasAdapter(body.rekapPerKelas)
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminRekapActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    inner class SummaryKelasAdapter(private val items: List<RekapKelasData>) : RecyclerView.Adapter<SummaryKelasAdapter.VH>() {
        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvKelas: TextView = v.findViewById(R.id.tvKelas)
            val tvTotal: TextView = v.findViewById(R.id.tvTotal)
            val tvHadirIzin: TextView = v.findViewById(R.id.tvHadirIzin)
            val tvPersen: TextView = v.findViewById(R.id.tvPersen)
            val pbPersen: ProgressBar = v.findViewById(R.id.pbPersen)
        }
        override fun onCreateViewHolder(p: ViewGroup, t: Int) = VH(LayoutInflater.from(p.context).inflate(R.layout.item_rekap_kelas_dashboard, p, false))
        override fun getItemCount() = items.size
        override fun onBindViewHolder(h: VH, pos: Int) {
            val item = items[pos]
            h.tvKelas.text = "Kelas ${item.kelas}"
            h.tvTotal.text = item.total.toString()
            h.tvHadirIzin.text = "${item.hadir}/${item.izin}"
            h.tvPersen.text = "${item.persen}%"
            h.pbPersen.progress = item.persen
            val color = when {
                item.persen < 40 -> "#EF4444"
                item.persen < 80 -> "#F59E0B"
                else -> "#10B981"
            }
            h.pbPersen.progressTintList = android.content.res.ColorStateList.valueOf(android.graphics.Color.parseColor(color))
        }
    }

    private fun checkPermissionAndExport() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            if (pendingExport == "csv") downloadCsv() else downloadPdf()
            return
        }
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.WRITE_EXTERNAL_STORAGE) == PackageManager.PERMISSION_GRANTED) {
            if (pendingExport == "csv") downloadCsv() else downloadPdf()
        } else {
            requestPermissionLauncher.launch(Manifest.permission.WRITE_EXTERNAL_STORAGE)
        }
    }

    private fun downloadCsv() {
        btnExportCsv.isEnabled = false
        btnExportCsv.text = "..."
        val selectedRange = spinnerRange.selectedItem.toString().lowercase()
        lifecycleScope.launch {
            try {
                val resp = withContext(Dispatchers.IO) {
                    RetrofitClient.instance.exportRekapCsv("Bearer " + session.getToken(), tanggal, range = selectedRange)
                }
                if (resp.isSuccessful && resp.body() != null) {
                    val namaFile = "Rekap_${selectedRange}_${tanggal}.csv"
                    simpanFile(resp.body()!!.bytes(), namaFile, "text/csv")
                    Toast.makeText(this@AdminRekapActivity, "CSV tersimpan di Downloads", Toast.LENGTH_LONG).show()
                }
            } catch (_: Exception) {}
            finally {
                btnExportCsv.isEnabled = true
                btnExportCsv.text = "Export CSV"
            }
        }
    }

    private fun downloadPdf() {
        btnExportPdf.isEnabled = false
        btnExportPdf.text = "..."
        val selectedRange = spinnerRange.selectedItem.toString().lowercase()
        lifecycleScope.launch {
            try {
                val resp = withContext(Dispatchers.IO) {
                    RetrofitClient.instance.exportRekapPdf("Bearer " + session.getToken(), tanggal, range = selectedRange)
                }
                if (resp.isSuccessful && resp.body() != null) {
                    val namaFile = "Rekap_${selectedRange}_${tanggal}.pdf"
                    simpanFile(resp.body()!!.bytes(), namaFile, "application/pdf")
                    Toast.makeText(this@AdminRekapActivity, "PDF tersimpan di Downloads", Toast.LENGTH_LONG).show()
                }
            } catch (_: Exception) {}
            finally {
                btnExportPdf.isEnabled = true
                btnExportPdf.text = "Export PDF"
            }
        }
    }

    private fun simpanFile(bytes: ByteArray, namaFile: String, mimeType: String) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            val values = ContentValues().apply {
                put(MediaStore.Downloads.DISPLAY_NAME, namaFile)
                put(MediaStore.Downloads.MIME_TYPE, mimeType)
                put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
            }
            val uri = contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
            uri?.let { contentResolver.openOutputStream(it)?.use { out -> out.write(bytes) } }
        } else {
            val dir  = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS)
            if (!dir.exists()) dir.mkdirs()
            FileOutputStream(File(dir, namaFile)).use { it.write(bytes) }
        }
    }
}
