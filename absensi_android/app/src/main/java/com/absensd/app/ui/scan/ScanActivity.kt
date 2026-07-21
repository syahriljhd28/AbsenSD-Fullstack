package com.absensd.app.ui.scan

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.camera.core.*
import androidx.camera.lifecycle.ProcessCameraProvider
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import com.absensd.app.data.IzinRequest
import com.absensd.app.data.PresensiRequest
import com.absensd.app.databinding.ActivityScanBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.rekap.RekapActivity
import com.absensd.app.utils.SessionManager
import com.absensd.app.utils.TimeUtils
import com.google.mlkit.vision.barcode.BarcodeScanning
import com.google.mlkit.vision.barcode.common.Barcode
import com.google.mlkit.vision.common.InputImage
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.concurrent.ExecutorService
import java.util.concurrent.Executors

class ScanActivity : AppCompatActivity() {

    private lateinit var binding: ActivityScanBinding
    private lateinit var session: SessionManager
    private lateinit var cameraExecutor: ExecutorService

    private var kelas: String? = null
    private var isProcessing = false  // Mencegah scan ganda
    private var scanCount = 0

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) startCamera()
        else Toast.makeText(this, "Izin kamera diperlukan untuk scan QR", Toast.LENGTH_LONG).show()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityScanBinding.inflate(layoutInflater)
        setContentView(binding.root)

        session = SessionManager(this)
        kelas   = intent.getStringExtra("KELAS")
        cameraExecutor = Executors.newSingleThreadExecutor()

        binding.tvKelas.text = "Scan Absensi — Kelas $kelas"
        binding.tvCounter.text = "Sudah scan: 0 siswa"

        // Minta izin kamera
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA)
            == PackageManager.PERMISSION_GRANTED) {
            startCamera()
        } else {
            requestPermissionLauncher.launch(Manifest.permission.CAMERA)
        }

        // Tombol Rekap
        binding.btnRekap.setOnClickListener {
            startActivity(Intent(this, RekapActivity::class.java).putExtra("KELAS", kelas))
        }

        // Tombol Pesan Izin (Buka Absen Massal untuk proses pesan)
        binding.btnIzin.setOnClickListener {
            startActivity(Intent(this, com.absensd.app.ui.kelas.AbsenMassalActivity::class.java).putExtra("KELAS", kelas))
        }

        // Tombol Ganti Kelas
        binding.btnGantiKelas.setOnClickListener { finish() }

        loadPendingIzin()
    }

    private fun loadPendingIzin() {
        lifecycleScope.launch {
            try {
                val token = "Bearer " + session.getToken()
                val resp = RetrofitClient.instance.getPengajuanIzin(token)
                if (resp.isSuccessful && resp.body() != null) {
                    val count = resp.body()!!.data.size
                    runOnUiThread {
                        if (count > 0) {
                            binding.tvBadgeIzin.visibility = View.VISIBLE
                            binding.tvBadgeIzin.text = count.toString()
                        } else {
                            binding.tvBadgeIzin.visibility = View.GONE
                        }
                    }
                }
            } catch (e: Exception) {
                // Silently fail for badge
            }
        }
    }

    override fun onResume() {
        super.onResume()
        loadPendingIzin()
    }

    private fun startCamera() {
        val cameraProviderFuture = ProcessCameraProvider.getInstance(this)
        cameraProviderFuture.addListener({
            val cameraProvider = cameraProviderFuture.get()

            val preview = Preview.Builder().build().also {
                it.setSurfaceProvider(binding.previewView.surfaceProvider)
            }

            val imageAnalyzer = ImageAnalysis.Builder()
                .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                .build()
                .also { analysis ->
                    analysis.setAnalyzer(cameraExecutor) { imageProxy ->
                        processImage(imageProxy)
                    }
                }

            try {
                cameraProvider.unbindAll()
                cameraProvider.bindToLifecycle(
                    this,
                    CameraSelector.DEFAULT_BACK_CAMERA,
                    preview,
                    imageAnalyzer
                )
            } catch (e: Exception) {
                Toast.makeText(this, "Kamera gagal: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }, ContextCompat.getMainExecutor(this))
    }

    @androidx.annotation.OptIn(ExperimentalGetImage::class)
    private fun processImage(imageProxy: ImageProxy) {
        if (isProcessing) {
            imageProxy.close()
            return
        }

        val mediaImage = imageProxy.image ?: run { imageProxy.close(); return }
        val image = InputImage.fromMediaImage(mediaImage, imageProxy.imageInfo.rotationDegrees)
        val scanner = BarcodeScanning.getClient()

        scanner.process(image)
            .addOnSuccessListener { barcodes ->
                for (barcode in barcodes) {
                    if (barcode.format == Barcode.FORMAT_QR_CODE) {
                        val nis = barcode.rawValue ?: continue
                        if (!isProcessing) {
                            isProcessing = true
                            kirimPresensi(nis)
                        }
                        break
                    }
                }
            }
            .addOnCompleteListener { imageProxy.close() }
    }

    private fun kirimPresensi(nis: String) {
        runOnUiThread {
            binding.tvStatus.text = "Memproses: $nis..."
            binding.tvStatus.setBackgroundColor(ContextCompat.getColor(this, android.R.color.holo_blue_light))
        }

        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.scanPresensi(
                    "Bearer " + session.getToken()!!,
                    PresensiRequest(nis)
                )
                val body = resp.body()
                runOnUiThread {
                    if (resp.isSuccessful && body?.success == true) {
                        scanCount++
                        binding.tvCounter.text = "Sudah scan: $scanCount siswa"
                        val waktuLocal = TimeUtils.formatUtcToLocal(body.waktu)
                        binding.tvStatus.text = "${body.namaSiswa} - ${body.status} $waktuLocal"
                        binding.tvStatus.setBackgroundColor(
                            ContextCompat.getColor(this@ScanActivity, android.R.color.holo_green_light))
                        binding.tvLastScan.text = "Terakhir: ${body.namaSiswa} (Kelas ${body.kelas})"
                    } else {
                        val msg = body?.message ?: "QR tidak dikenal"
                        binding.tvStatus.text = "$msg"
                        binding.tvStatus.setBackgroundColor(
                            ContextCompat.getColor(this@ScanActivity, android.R.color.holo_red_light))
                    }
                    // Reset setelah 4 detik → siap scan berikutnya
                    binding.tvStatus.postDelayed({
                        isProcessing = false
                        binding.tvStatus.text = "Arahkan kamera ke QR Code siswa"
                        binding.tvStatus.setBackgroundColor(0)
                    }, 4000)
                }
            } catch (e: Exception) {
                runOnUiThread {
                    binding.tvStatus.text = "Error koneksi: ${e.message}"
                    binding.tvStatus.postDelayed({ isProcessing = false }, 4000)
                }
            }
        }
    }

    private fun showIzinDialog() {
        val nisInput = android.widget.EditText(this).apply { hint = "NIS Siswa" }
        val jenisOptions = arrayOf("Izin", "Sakit")
        var selectedJenis = "Izin"

        AlertDialog.Builder(this)
            .setTitle("Input Izin / Sakit")
            .setView(nisInput)
            .setSingleChoiceItems(jenisOptions, 0) { _, which -> selectedJenis = jenisOptions[which] }
            .setPositiveButton("Simpan") { _, _ ->
                val nis = nisInput.text.toString().trim()
                if (nis.isEmpty()) {
                    Toast.makeText(this, "NIS tidak boleh kosong", Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }
                val today = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())
                lifecycleScope.launch {
                    try {
                        val resp = RetrofitClient.instance.inputIzin(
                            "Bearer " + session.getToken()!!,
                            IzinRequest(nis, selectedJenis, null, today)
                        )
                        runOnUiThread {
                            val msg = resp.body()?.message ?: "Gagal menyimpan"
                            Toast.makeText(this@ScanActivity, msg, Toast.LENGTH_LONG).show()
                        }
                    } catch (e: Exception) {
                        runOnUiThread { Toast.makeText(this@ScanActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
                    }
                }
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    override fun onDestroy() {
        super.onDestroy()
        cameraExecutor.shutdown()
    }
}
