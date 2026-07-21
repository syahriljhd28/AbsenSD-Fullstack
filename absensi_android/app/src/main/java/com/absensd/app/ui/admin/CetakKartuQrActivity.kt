package com.absensd.app.ui.admin

import android.content.ContentValues
import android.graphics.*
import android.graphics.pdf.PdfDocument
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.provider.MediaStore
import android.view.View
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.absensd.app.R
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import com.caverock.androidsvg.SVG
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.io.FileOutputStream

class CetakKartuQrActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var progressBar: ProgressBar
    private lateinit var btnCetak: Button
    private lateinit var btnKembali: Button
    private lateinit var tvNama: TextView
    private lateinit var tvNis: TextView
    private lateinit var tvKelas: TextView
    private lateinit var ivQr: ImageView
    private lateinit var tvNamaSekolah: TextView

    private var siswaId   = 0
    private var siswaNama = ""
    private var siswaNis  = ""
    private var siswaKelas= ""
    private var qrBitmap: Bitmap? = null
    private var qrPathFallback: String? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_cetak_kartu_qr)
        session     = SessionManager(this)
        siswaId     = intent.getIntExtra("SISWA_ID", 0)
        siswaNama   = intent.getStringExtra("SISWA_NAMA") ?: ""
        siswaNis    = intent.getStringExtra("SISWA_NIS") ?: ""
        siswaKelas  = intent.getStringExtra("SISWA_KELAS") ?: ""
        qrPathFallback = intent.getStringExtra("SISWA_QR")
        title       = "Kartu QR Siswa"

        progressBar  = findViewById(R.id.progressBar)
        btnCetak     = findViewById(R.id.btnCetak)
        btnKembali   = findViewById(R.id.btnKembali)
        tvNama       = findViewById(R.id.tvNama)
        tvNis        = findViewById(R.id.tvNis)
        tvKelas      = findViewById(R.id.tvKelas)
        ivQr         = findViewById(R.id.ivQr)
        tvNamaSekolah= findViewById(R.id.tvNamaSekolah)

        tvNama.text       = siswaNama.uppercase()
        tvNis.text        = "NIS: $siswaNis"
        tvKelas.text      = "KELAS: $siswaKelas"
        tvNamaSekolah.text= "SDN TEGAL PAGEDANGAN"

        btnKembali.setOnClickListener { finish() }
        btnCetak.setOnClickListener   { generatePdf() }

        loadQrCode()
    }

    private fun loadQrCode() {
        progressBar.visibility = View.VISIBLE
        btnCetak.isEnabled = false
        lifecycleScope.launch {
            try {
                val role = session.getRole() ?: ""
                val resp = withContext(Dispatchers.IO) {
                    if (role.equals("ortu", ignoreCase = true)) {
                        // Gunakan API khusus Wali
                        RetrofitClient.instance.downloadQrWali("Bearer " + session.getToken(), siswaId)
                    } else {
                        // Gunakan API Admin (default)
                        RetrofitClient.instance.downloadQrSiswa("Bearer " + session.getToken(), siswaId)
                    }
                }

                if (resp.isSuccessful && resp.body() != null) {
                    val bytes = withContext(Dispatchers.IO) { resp.body()!!.bytes() }
                    try {
                        // Coba render sebagai SVG
                        val svgString = String(bytes)
                        if (svgString.contains("<svg", true)) {
                            val bitmap = svgToBitmap(svgString, 400, 400)
                            runOnUiThread { updateQrImage(bitmap) }
                        } else {
                            // Jika bukan SVG, coba decode sebagai gambar biasa (PNG/JPG)
                            val bitmap = BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
                            runOnUiThread { updateQrImage(bitmap) }
                        }
                    } catch (e: Exception) {
                        val bitmap = BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
                        runOnUiThread { updateQrImage(bitmap) }
                    }
                } else {
                    // Jika gagal akses endpoint admin (misal dipanggil oleh Wali), coba gunakan URL langsung dari qrPath
                    runOnUiThread { 
                        loadQrFromFallback()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { loadQrFromFallback() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    private fun loadQrFromFallback() {
        if (qrPathFallback.isNullOrEmpty()) {
            runOnUiThread { Toast.makeText(this, "Data QR tidak ditemukan", Toast.LENGTH_SHORT).show() }
            return
        }
        
        val fullUrl = RetrofitClient.getFileUrl(qrPathFallback)
        lifecycleScope.launch(Dispatchers.IO) {
            try {
                val url = java.net.URL(fullUrl)
                val connection = url.openConnection() as java.net.HttpURLConnection
                connection.doInput = true
                connection.connect()
                val input = connection.inputStream
                val bytes = input.readBytes()
                
                try {
                    val svgString = String(bytes)
                    if (svgString.contains("<svg", true)) {
                        val bitmap = svgToBitmap(svgString, 500, 500)
                        runOnUiThread { updateQrImage(bitmap) }
                    } else {
                        val bitmap = BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
                        runOnUiThread { updateQrImage(bitmap) }
                    }
                } catch (e: Exception) {
                    val bitmap = BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
                    runOnUiThread { updateQrImage(bitmap) }
                }
            } catch (e: Exception) {
                e.printStackTrace()
                runOnUiThread { Toast.makeText(this@CetakKartuQrActivity, "Gagal memuat alternatif QR", Toast.LENGTH_SHORT).show() }
            }
        }
    }

    private fun updateQrImage(bitmap: Bitmap?) {
        if (bitmap != null) {
            qrBitmap = bitmap
            ivQr.setImageBitmap(bitmap)
            btnCetak.isEnabled = true
        } else {
            Toast.makeText(this, "Format QR tidak didukung", Toast.LENGTH_SHORT).show()
        }
    }

    private fun svgToBitmap(svgContent: String, width: Int, height: Int): Bitmap {
        return try {
            val svg = SVG.getFromString(svgContent)
            // Paksa ukuran dokumen SVG sesuai dengan target Bitmap agar tidak miring/geser
            svg.documentWidth = width.toFloat()
            svg.documentHeight = height.toFloat()

            val bmp = Bitmap.createBitmap(width, height, Bitmap.Config.ARGB_8888)
            val canvas = Canvas(bmp)
            canvas.drawColor(Color.WHITE)
            svg.renderToCanvas(canvas)
            bmp
        } catch (e: Exception) {
            val bmp = Bitmap.createBitmap(width, height, Bitmap.Config.ARGB_8888)
            val canvas = Canvas(bmp)
            canvas.drawColor(Color.WHITE)
            val paint = Paint().apply {
                color = Color.BLACK
                textSize = 20f
                textAlign = Paint.Align.CENTER
            }
            canvas.drawText("Error QR", width / 2f, height / 2f, paint)
            bmp
        }
    }

    private fun generatePdf() {
        btnCetak.isEnabled = false
        btnCetak.text = "Membuat PDF..."
        progressBar.visibility = View.VISIBLE

        lifecycleScope.launch(Dispatchers.IO) {
            try {
                // Buat PDF dengan PdfDocument Android
                val pageWidth  = 595  // A4 width dalam points (72dpi)
                val pageHeight = 842  // A4 height dalam points

                val pdfDoc = PdfDocument()
                val pageInfo = PdfDocument.PageInfo.Builder(pageWidth, pageHeight, 1).create()
                val page = pdfDoc.startPage(pageInfo)
                val canvas = page.canvas

                drawKartu(canvas, pageWidth, pageHeight)

                pdfDoc.finishPage(page)

                // Simpan ke Downloads
                val cleanedNama = siswaNama.replace("[^a-zA-Z0-9]".toRegex(), "_")
                val namaFile = "Kartu_QR_${cleanedNama}_${siswaNis}.pdf"
                
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                    val values = ContentValues().apply {
                        put(MediaStore.Downloads.DISPLAY_NAME, namaFile)
                        put(MediaStore.Downloads.MIME_TYPE, "application/pdf")
                        put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
                    }
                    val uri = contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
                    uri?.let { contentResolver.openOutputStream(it)?.use { out -> pdfDoc.writeTo(out) } }
                } else {
                    val dir = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS)
                    if (!dir.exists()) dir.mkdirs()
                    FileOutputStream(File(dir, namaFile)).use { pdfDoc.writeTo(it) }
                }
                pdfDoc.close()

                runOnUiThread {
                    Toast.makeText(this@CetakKartuQrActivity,
                        "PDF tersimpan di folder Downloads", Toast.LENGTH_LONG).show()
                }
            } catch (e: Exception) {
                runOnUiThread {
                    Toast.makeText(this@CetakKartuQrActivity, "Gagal buat PDF: ${e.message}", Toast.LENGTH_LONG).show()
                }
            } finally {
                runOnUiThread {
                    btnCetak.isEnabled = true
                    btnCetak.text = "Cetak PDF"
                    progressBar.visibility = View.GONE
                }
            }
        }
    }

    private fun drawKartu(canvas: Canvas, pageWidth: Int, pageHeight: Int) {
        // Ukuran kartu diperbesar agar mantap dan center
        val cardW = 420f
        val cardH = 650f
        val left  = (pageWidth - cardW) / 2f
        val top   = (pageHeight - cardH) / 2f

        val centerX = left + (cardW / 2f)

        // Background kartu putih dengan border tebal
        val paintBg = Paint().apply { color = Color.WHITE; style = Paint.Style.FILL; isAntiAlias = true }
        val paintBorder = Paint().apply { 
            color = Color.parseColor("#803A40")
            style = Paint.Style.STROKE
            strokeWidth = 6f 
            isAntiAlias = true
        }
        val rect = RectF(left, top, left + cardW, top + cardH)
        canvas.drawRoundRect(rect, 40f, 40f, paintBg)
        canvas.drawRoundRect(rect, 40f, 40f, paintBorder)

        // Header (SDN Tegal Pagedangan)
        val paintHeader = Paint().apply { color = Color.parseColor("#803A40"); style = Paint.Style.FILL; isAntiAlias = true }
        val headerH = 110f
        val headerRect = RectF(left, top, left + cardW, top + headerH)
        canvas.drawRoundRect(headerRect, 40f, 40f, paintHeader)
        canvas.drawRect(left, top + 70f, left + cardW, top + headerH, paintHeader)

        val paintHeaderText = Paint().apply {
            color = Color.WHITE; textSize = 22f; textAlign = Paint.Align.CENTER
            isFakeBoldText = true; isAntiAlias = true
        }
        canvas.drawText("SDN TEGAL PAGEDANGAN", centerX, top + 65f, paintHeaderText)

        // Nama siswa (CENTER & BIGGER)
        val paintNama = Paint().apply {
            color = Color.parseColor("#0F172A"); textSize = 28f
            textAlign = Paint.Align.CENTER; isFakeBoldText = true; isAntiAlias = true
        }
        canvas.drawText(siswaNama.uppercase(), centerX, top + headerH + 70f, paintNama)

        // QR code (CENTER & LARGE)
        val qr = qrBitmap
        if (qr != null) {
            val qrSize = 320f // Ukuran QR sedikit diperbesar agar seimbang
            val qrLeft = centerX - (qrSize / 2f)
            val qrTop  = top + headerH + 110f
            val dstRect = RectF(qrLeft, qrTop, qrLeft + qrSize, qrTop + qrSize)
            
            // Gunakan Filter Bitmap untuk hasil cetak yang tajam
            val paintQr = Paint(Paint.FILTER_BITMAP_FLAG).apply {
                isAntiAlias = true
                isDither = true
            }
            canvas.drawBitmap(qr, null, dstRect, paintQr)
        }

        // Garis pemisah estetik
        val paintLine = Paint().apply { color = Color.parseColor("#E2E8F0"); strokeWidth = 2f; isAntiAlias = true }
        val lineY = top + cardH - 170f
        canvas.drawLine(left + 50f, lineY, left + cardW - 50f, lineY, paintLine)

        // NIS dan Kelas (CENTER)
        val paintDetail = Paint().apply {
            color = Color.parseColor("#334155"); textSize = 20f
            textAlign = Paint.Align.CENTER; isAntiAlias = true
        }
        canvas.drawText("NIS: $siswaNis", centerX, lineY + 50f, paintDetail)
        canvas.drawText("KELAS: $siswaKelas", centerX, lineY + 90f, paintDetail)

        // Footer small (CENTER)
        val paintFooter = Paint().apply {
            color = Color.parseColor("#94A3B8"); textSize = 16f
            textAlign = Paint.Align.CENTER; isAntiAlias = true
        }
        canvas.drawText("Scan QR untuk presensi harian", centerX, top + cardH - 40f, paintFooter)
    }
}
