package com.absensd.app.ui.kelas

import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Button
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.IzinData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch

class KonfirmasiIzinActivity : AppCompatActivity() {

    private lateinit var rvKonfirmasi: RecyclerView
    private lateinit var progressBar: ProgressBar
    private lateinit var tvEmpty: TextView
    private lateinit var session: SessionManager

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_konfirmasi_izin)

        session = SessionManager(this)
        rvKonfirmasi = findViewById(R.id.rvKonfirmasi)
        progressBar = findViewById<ProgressBar>(R.id.progressBar)
        tvEmpty = findViewById(R.id.tvEmpty)
        findViewById<Button>(R.id.btnBack).setOnClickListener { finish() }

        rvKonfirmasi.layoutManager = LinearLayoutManager(this)
        loadData()
    }

    private fun loadData() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getPengajuanIzin("Bearer " + session.getToken())
                runOnUiThread {
                    if (resp.isSuccessful) {
                        val list = resp.body()?.data ?: emptyList()
                        if (list.isEmpty()) {
                            tvEmpty.visibility = View.VISIBLE
                        } else {
                            tvEmpty.visibility = View.GONE
                        }
                        rvKonfirmasi.adapter = KonfirmasiIzinAdapter(list) { id, status ->
                            updateStatus(id, status)
                        }
                    } else {
                        Toast.makeText(this@KonfirmasiIzinActivity, "Gagal memuat data (${resp.code()})", Toast.LENGTH_SHORT).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@KonfirmasiIzinActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    private fun updateStatus(id: Int, status: String) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val body = mapOf("status" to status)
                val resp = RetrofitClient.instance.konfirmasiIzin("Bearer " + session.getToken(), id, body)
                runOnUiThread {
                    if (resp.isSuccessful) {
                        Toast.makeText(this@KonfirmasiIzinActivity, "Berhasil memperbarui status", Toast.LENGTH_SHORT).show()
                        loadData()
                    } else {
                        val msg = try {
                            org.json.JSONObject(resp.errorBody()?.string() ?: "{}").optString("message", "Gagal memperbarui status")
                        } catch (_: Exception) { "Gagal memperbarui status (${resp.code()})" }
                        Toast.makeText(this@KonfirmasiIzinActivity, msg, Toast.LENGTH_LONG).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@KonfirmasiIzinActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }
}

class KonfirmasiIzinAdapter(
    private val items: List<IzinData>,
    private val onConfirm: (Int, String) -> Unit
) : RecyclerView.Adapter<KonfirmasiIzinAdapter.VH>() {

    class VH(v: View) : RecyclerView.ViewHolder(v) {
        val tvNama: TextView = v.findViewById(R.id.tvNamaSiswa)
        val tvDetail: TextView = v.findViewById(R.id.tvDetail)
        val tvKet: TextView = v.findViewById(R.id.tvKeterangan)
        val btnBukti: Button = v.findViewById(R.id.btnLihatBukti)
        val btnTolak: Button = v.findViewById(R.id.btnTolak)
        val btnSetuju: Button = v.findViewById(R.id.btnSetuju)
    }

    override fun onCreateViewHolder(p: ViewGroup, t: Int) =
        VH(LayoutInflater.from(p.context).inflate(R.layout.item_konfirmasi_izin, p, false))

    override fun getItemCount() = items.size

    override fun onBindViewHolder(h: VH, i: Int) {
        val item = items[i]
        h.tvNama.text = item.siswa?.nama ?: "Siswa"
        h.tvDetail.text = "Jenis: ${item.jenis} | Tanggal: ${item.tanggal}"
        h.tvKet.text = "Keterangan: ${item.keterangan ?: "-"}"

        if (item.buktiPath.isNullOrEmpty()) {
            h.btnBukti.visibility = View.GONE
        } else {
            h.btnBukti.visibility = View.VISIBLE
            h.btnBukti.setOnClickListener {
                val url = RetrofitClient.getFileUrl(item.buktiPath)
                try {
                    val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                    h.itemView.context.startActivity(intent)
                } catch (e: Exception) {
                    Toast.makeText(h.itemView.context, "Tidak dapat membuka bukti", Toast.LENGTH_SHORT).show()
                }
            }
        }

        h.btnTolak.setOnClickListener { onConfirm(item.id, "ditolak") }
        h.btnSetuju.setOnClickListener { onConfirm(item.id, "disetujui") }
    }
}
