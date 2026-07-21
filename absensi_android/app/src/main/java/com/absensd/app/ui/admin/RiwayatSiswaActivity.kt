package com.absensd.app.ui.admin

import android.graphics.Color
import android.os.Bundle
import android.view.*
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.IzinData
import com.absensd.app.data.PresensiData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import com.absensd.app.utils.TimeUtils
import kotlinx.coroutines.launch

class RiwayatSiswaActivity : AppCompatActivity() {
    private lateinit var session: SessionManager
    private lateinit var rvPresensi: RecyclerView
    private lateinit var rvIzin: RecyclerView
    private lateinit var progressBar: ProgressBar
    private lateinit var tvJudul: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_riwayat_siswa)
        session     = SessionManager(this)
        rvPresensi  = findViewById(R.id.rvPresensi)
        rvIzin      = findViewById(R.id.rvIzin)
        progressBar = findViewById(R.id.progressBar)
        tvJudul     = findViewById(R.id.tvJudul)

        val siswaId  = intent.getIntExtra("SISWA_ID", -1)
        val namaSiswa = intent.getStringExtra("SISWA_NAMA") ?: "Siswa"
        tvJudul.text = "Riwayat: $namaSiswa"
        title        = "Riwayat Kehadiran"

        rvPresensi.layoutManager = LinearLayoutManager(this)
        rvIzin.layoutManager     = LinearLayoutManager(this)

        findViewById<Button>(R.id.btnBack).setOnClickListener { finish() }

        loadRiwayat(siswaId)
    }

    private fun loadRiwayat(siswaId: Int) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getRiwayatSiswa("Bearer " + session.getToken(), siswaId)
                if (resp.isSuccessful) {
                    val body = resp.body()
                    runOnUiThread {
                        rvPresensi.adapter = PresensiRiwayatAdapter(body?.presensis ?: emptyList())
                        rvIzin.adapter     = IzinRiwayatAdapter(body?.izins ?: emptyList())
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@RiwayatSiswaActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }
}

class PresensiRiwayatAdapter(private val items: List<PresensiData>) :
    RecyclerView.Adapter<PresensiRiwayatAdapter.VH>() {
    class VH(v: View) : RecyclerView.ViewHolder(v)
    override fun onCreateViewHolder(p: ViewGroup, t: Int) =
        VH(LayoutInflater.from(p.context).inflate(R.layout.item_riwayat_presensi, p, false))
    override fun getItemCount() = items.size
    override fun onBindViewHolder(h: VH, i: Int) {
        val item = items[i]
        val tgl = item.createdAt?.take(10) ?: "-"
        h.itemView.findViewById<TextView>(R.id.tvTglPresensi).text = tgl
        h.itemView.findViewById<TextView>(R.id.tvJamPresensi).text = if (item.createdAt != null) TimeUtils.formatUtcToLocal(item.createdAt) else "-"
        val tvStatus = h.itemView.findViewById<TextView>(R.id.tvStatusPresensi)
        tvStatus.text = item.status ?: "-"
        
        val color = when(item.status) { 
            "Hadir" -> "#10B981" 
            "Terlambat" -> "#F59E0B" 
            else -> "#800000" 
        }
        tvStatus.setTextColor(Color.WHITE)
        tvStatus.background = android.graphics.drawable.GradientDrawable().apply {
            cornerRadius = 20f
            setColor(Color.parseColor(color))
        }
    }
}

class IzinRiwayatAdapter(private val items: List<IzinData>) :
    RecyclerView.Adapter<IzinRiwayatAdapter.VH>() {
    class VH(v: View) : RecyclerView.ViewHolder(v)
    override fun onCreateViewHolder(p: ViewGroup, t: Int) =
        VH(LayoutInflater.from(p.context).inflate(R.layout.item_riwayat_izin, p, false))
    override fun getItemCount() = items.size
    override fun onBindViewHolder(h: VH, i: Int) {
        val item = items[i]
        val timeOnly = if (!item.createdAt.isNullOrEmpty()) {
            " (${TimeUtils.formatUtcToLocal(item.createdAt)})"
        } else ""
        
        // Ambil hanya bagian tanggal YYYY-MM-DD
        val dateOnly = item.tanggal.take(10)
        h.itemView.findViewById<TextView>(R.id.tvTglIzin).text = "$dateOnly$timeOnly"

        val tvJenis = h.itemView.findViewById<TextView>(R.id.tvJenisIzin)
        tvJenis.text = item.jenis
        
        val color = if (item.jenis == "Sakit") "#EF4444" else "#800000"
        tvJenis.setTextColor(Color.WHITE)
        tvJenis.background = android.graphics.drawable.GradientDrawable().apply {
            cornerRadius = 20f
            setColor(Color.parseColor(color))
        }
        h.itemView.findViewById<TextView>(R.id.tvKetIzin).text   = item.keterangan ?: "-"

        val btnLihat = h.itemView.findViewById<TextView>(R.id.btnLihatBukti)
        if (!item.buktiPath.isNullOrEmpty()) {
            btnLihat.visibility = View.VISIBLE
            btnLihat.setOnClickListener {
                val fullUrl = RetrofitClient.getFileUrl(item.buktiPath)
                try {
                    val intent = android.content.Intent(android.content.Intent.ACTION_VIEW, android.net.Uri.parse(fullUrl))
                    h.itemView.context.startActivity(intent)
                } catch (e: Exception) {
                    Toast.makeText(h.itemView.context, "Tidak dapat membuka bukti", Toast.LENGTH_SHORT).show()
                }
            }
        } else {
            btnLihat.visibility = View.GONE
        }
    }
}
