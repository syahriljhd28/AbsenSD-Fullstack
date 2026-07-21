package com.absensd.app.ui.wali

import android.app.DatePickerDialog
import android.net.Uri
import android.os.Bundle
import android.view.View
import android.widget.*
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.absensd.app.R
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody
import java.text.SimpleDateFormat
import java.util.*

class AjukanIzinActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private var siswaId: Int = 0
    private var tanggalDipilih: String = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())
    private var jenisDipilih: String = "Izin"
    private var izinIdTersimpan: Int? = null
    private var uriBukti: Uri? = null

    private lateinit var btnIzin: LinearLayout
    private lateinit var btnSakit: LinearLayout
    private lateinit var tvTanggal: TextView
    private lateinit var etKeterangan: EditText
    private lateinit var btnKirim: Button
    private lateinit var progressBar: ProgressBar
    private lateinit var btnPilihFoto: LinearLayout
    private lateinit var tvNamaFoto: TextView
    private lateinit var tvNamaSiswa: TextView
    private lateinit var tvKelasNis: TextView

    private val pickFile = registerForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        uri?.let {
            uriBukti = it
            val fileName = getFileName(it)
            tvNamaFoto.text = "File siap dikirim: $fileName"
            tvNamaFoto.setTextColor(0xFF16A34A.toInt())
        }
    }

    private fun getFileName(uri: Uri): String {
        var result: String? = null
        if (uri.scheme == "content") {
            val cursor = contentResolver.query(uri, null, null, null, null)
            try {
                if (cursor != null && cursor.moveToFirst()) {
                    val index = cursor.getColumnIndex(android.provider.OpenableColumns.DISPLAY_NAME)
                    if (index != -1) result = cursor.getString(index)
                }
            } finally { cursor?.close() }
        }
        if (result == null) {
            result = uri.path
            val cut = result?.lastIndexOf('/') ?: -1
            if (cut != -1) result = result?.substring(cut + 1)
        }
        return result ?: "file"
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_ajukan_izin)
        session  = SessionManager(this)
        siswaId  = intent.getIntExtra("SISWA_ID", 0)
        val namaSiswa = intent.getStringExtra("SISWA_NAMA") ?: "Siswa"
        title    = "Ajukan Izin / Sakit"

        btnIzin         = findViewById(R.id.btnJenisIzin)
        btnSakit        = findViewById(R.id.btnJenisSakit)
        tvTanggal       = findViewById(R.id.tvTanggal)
        etKeterangan    = findViewById(R.id.etKeterangan)
        btnKirim        = findViewById(R.id.btnKirim)
        progressBar     = findViewById(R.id.progressBar)
        btnPilihFoto    = findViewById(R.id.btnPilihFoto)
        tvNamaFoto      = findViewById(R.id.tvNamaFoto)
        tvNamaSiswa     = findViewById(R.id.tvNamaSiswa)
        tvKelasNis      = findViewById(R.id.tvKelasNis)

        tvNamaSiswa.text = namaSiswa
        tvKelasNis.text  = "Siswa Terpilih"

        tvTanggal.text  = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id","ID")).format(Date())
        setJenis("Izin")

        btnIzin.setOnClickListener  { setJenis("Izin")  }
        btnSakit.setOnClickListener { setJenis("Sakit") }

        tvTanggal.setOnClickListener {
            val cal = Calendar.getInstance()
            DatePickerDialog(this, { _, y, m, d ->
                val calendar = Calendar.getInstance()
                calendar.set(y, m, d)
                tanggalDipilih = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(calendar.time)
                tvTanggal.text = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id","ID")).format(calendar.time)
            }, cal.get(Calendar.YEAR), cal.get(Calendar.MONTH), cal.get(Calendar.DAY_OF_MONTH)).show()
        }

        btnPilihFoto.setOnClickListener {
            pickFile.launch("*/*")
        }

        btnKirim.setOnClickListener {
            val ket = etKeterangan.text.toString().trim()
            if (ket.isEmpty()) { 
                Toast.makeText(this, "Keterangan wajib diisi", Toast.LENGTH_SHORT).show()
                return@setOnClickListener 
            }
            
            if (jenisDipilih == "Sakit" && uriBukti == null) {
                AlertDialog.Builder(this)
                    .setTitle("Konfirmasi")
                    .setMessage("Anda mengajukan Sakit tanpa lampiran bukti. Lanjutkan?")
                    .setPositiveButton("Kirim") { _, _ -> kirimPengajuan(ket) }
                    .setNegativeButton("Pilih File", { _,_ -> pickFile.launch("*/*") })
                    .show()
            } else {
                kirimPengajuan(ket)
            }
        }
    }

    private fun setJenis(jenis: String) {
        jenisDipilih = jenis
        
        if (jenis == "Izin") {
            btnIzin.setBackgroundResource(R.drawable.bg_card_selected)
            btnSakit.setBackgroundResource(R.drawable.bg_summary_card)
        } else {
            btnIzin.setBackgroundResource(R.drawable.bg_summary_card)
            btnSakit.setBackgroundResource(R.drawable.bg_card_selected)
        }
    }

    private fun kirimPengajuan(keterangan: String) {
        progressBar.visibility = View.VISIBLE
        btnKirim.isEnabled = false
        lifecycleScope.launch {
            try {
                val body: Map<String, Any> = mapOf(
                    "siswa_id"   to siswaId,
                    "jenis"      to jenisDipilih,
                    "tanggal"    to tanggalDipilih,
                    "keterangan" to keterangan
                )
                val resp = RetrofitClient.instance.ajukanIzinWali("Bearer " + session.getToken(), body)
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val idIzin = resp.body()!!.id!!
                    if (uriBukti != null) {
                        uploadBukti(idIzin)
                    } else {
                        runOnUiThread {
                            AlertDialog.Builder(this@AjukanIzinActivity)
                                .setTitle("Berhasil")
                                .setMessage("Pengajuan $jenisDipilih berhasil dikirim.")
                                .setPositiveButton("OK") { _, _ -> finish() }
                                .setCancelable(false).show()
                        }
                    }
                } else {
                    val errorBody = resp.errorBody()?.string()
                    val msg = try {
                        org.json.JSONObject(errorBody ?: "{}").optString("message", "Gagal mengirim pengajuan")
                    } catch (_: Exception) { "Gagal mengirim (Error ${resp.code()})" }
                    
                    runOnUiThread {
                        Toast.makeText(this@AjukanIzinActivity, msg, Toast.LENGTH_LONG).show()
                        btnKirim.isEnabled = true
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { 
                    Toast.makeText(this@AjukanIzinActivity, "Error Koneksi: ${e.message}", Toast.LENGTH_SHORT).show()
                    btnKirim.isEnabled = true 
                }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    private fun uploadBukti(izinId: Int) {
        val uri = uriBukti ?: return
        lifecycleScope.launch {
            try {
                val inputStream = contentResolver.openInputStream(uri) ?: throw Exception("Gagal membuka file")
                val bytes       = inputStream.readBytes()
                inputStream.close()
                
                val mimeType    = contentResolver.getType(uri) ?: "image/jpeg"
                // Tentukan ekstensi berdasarkan mime type
                val extension = when {
                    mimeType.contains("png") -> "png"
                    mimeType.contains("pdf") -> "pdf"
                    else -> "jpg"
                }
                
                val requestBody = bytes.toRequestBody(mimeType.toMediaTypeOrNull())
                val fileName    = "bukti_${izinId}.${extension}"
                val part        = MultipartBody.Part.createFormData("bukti", fileName, requestBody)
                
                val resp = RetrofitClient.instance.uploadBuktiIzin("Bearer " + session.getToken(), izinId, part)
                
                runOnUiThread {
                    if (resp.isSuccessful) {
                        AlertDialog.Builder(this@AjukanIzinActivity)
                            .setTitle("Berhasil")
                            .setMessage("Pengajuan dan bukti berhasil dikirim.")
                            .setPositiveButton("OK") { _, _ -> finish() }
                            .setCancelable(false).show()
                    } else {
                        val errorBody = resp.errorBody()?.string()
                        val msg = try {
                            org.json.JSONObject(errorBody ?: "{}").optString("message", "Gagal upload bukti")
                        } catch (_: Exception) { "Gagal upload bukti (Error ${resp.code()})" }
                        
                        Toast.makeText(this@AjukanIzinActivity, msg, Toast.LENGTH_LONG).show()
                        btnKirim.isEnabled = true
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { 
                    Toast.makeText(this@AjukanIzinActivity, "Gagal upload bukti: ${e.message}", Toast.LENGTH_SHORT).show()
                    btnKirim.isEnabled = true 
                }
            }
        }
    }
}
