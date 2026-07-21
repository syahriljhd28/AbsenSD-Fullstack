package com.absensd.app.ui.wali

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.AnakData
import com.absensd.app.data.IzinData
import com.absensd.app.data.PresensiData
import com.absensd.app.databinding.ActivityDetailAnakBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import com.absensd.app.utils.TimeUtils
import kotlinx.coroutines.launch

class DetailAnakActivity : AppCompatActivity() {

    private lateinit var binding: ActivityDetailAnakBinding
    private lateinit var session: SessionManager

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityDetailAnakBinding.inflate(layoutInflater)
        setContentView(binding.root)

        session = SessionManager(this)
        val namaAnak = intent.getStringExtra("SISWA_NAMA") ?: "Detail Absen"
        binding.tvJudulAnak.text = namaAnak
        binding.btnBack.setOnClickListener { finish() }

        loadRiwayat()
    }

    private fun loadRiwayat() {
        binding.progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getRiwayatAnak("Bearer " + session.getToken()!!)
                if (resp.isSuccessful) {
                    val body = resp.body()
                    val siswaId = intent.getIntExtra("SISWA_ID", -1)
                    val namaSiswaParam = intent.getStringExtra("SISWA_NAMA")

                    // Cari data anak dari list yang dikirim server
                    val anakData = body?.data?.find { 
                        (it.id == siswaId && it.id != 0) || 
                        (it.siswa?.id == siswaId) ||
                        (it.nama != null && it.nama == namaSiswaParam) ||
                        (it.siswa?.nama != null && it.siswa.nama == namaSiswaParam)
                    }

                    runOnUiThread {
                        if (anakData != null) {
                            setupUI(anakData)
                        } else if (body?.data?.isNotEmpty() == true) {
                            // Jika ID tidak cocok tapi ada data, tampilkan yang pertama saja (safety fallback)
                            setupUI(body.data[0])
                        } else {
                            Toast.makeText(this@DetailAnakActivity, "Belum ada riwayat absensi", Toast.LENGTH_SHORT).show()
                        }
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@DetailAnakActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { binding.progressBar.visibility = View.GONE }
            }
        }
    }

    private fun setupUI(data: AnakData) {
        binding.rvPresensi.layoutManager = LinearLayoutManager(this)
        binding.rvPresensi.adapter = PresensiDetailAdapter(data.presensis)
        binding.rvIzin.layoutManager = LinearLayoutManager(this)
        binding.rvIzin.adapter = IzinDetailAdapter(data.izins)
    }
}

class PresensiDetailAdapter(private val items: List<PresensiData>) :
    RecyclerView.Adapter<PresensiDetailAdapter.VH>() {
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
        tvStatus.setTextColor(android.graphics.Color.WHITE)
        tvStatus.background = android.graphics.drawable.GradientDrawable().apply {
            cornerRadius = 20f
            setColor(android.graphics.Color.parseColor(color))
        }
    }
}

class IzinDetailAdapter(private val items: List<IzinData>) :
    RecyclerView.Adapter<IzinDetailAdapter.VH>() {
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
        val statusText = if (item.status_pengajuan == "menunggu") "${item.jenis} (Pending)" 
                        else if (item.status_pengajuan == "ditolak") "${item.jenis} (Ditolak)"
                        else item.jenis
        tvJenis.text = statusText
        
        val color = when {
            item.status_pengajuan == "menunggu" -> "#F59E0B" // Orange
            item.status_pengajuan == "ditolak" -> "#6B7280" // Gray
            item.jenis == "Sakit" -> "#EF4444" // Red
            else -> "#3B82F6" // Blue
        }

        tvJenis.setTextColor(android.graphics.Color.WHITE)
        tvJenis.background = android.graphics.drawable.GradientDrawable().apply {
            cornerRadius = 20f
            setColor(android.graphics.Color.parseColor(color))
        }
        h.itemView.findViewById<TextView>(R.id.tvKetIzin).text = item.keterangan ?: "-"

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
