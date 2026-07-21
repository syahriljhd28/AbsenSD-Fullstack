package com.absensd.app.ui.rekap

import android.graphics.Color
import android.graphics.drawable.GradientDrawable
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.IzinData
import com.absensd.app.data.PresensiData
import com.absensd.app.databinding.ItemRekapBinding
import com.absensd.app.utils.TimeUtils

class RekapAdapter(
    private val presensis: List<PresensiData>,
    private val izins: List<IzinData> = emptyList()
) : RecyclerView.Adapter<RekapAdapter.ViewHolder>() {

    data class CombinedItem(
        val nama: String,
        val kelas: String,
        val status: String,
        val waktu: String,
        val color: String,
        val buktiPath: String? = null
    )

    private val items: List<CombinedItem> = buildList {
        presensis.forEach { p ->
            val color = if (p.status == "Hadir") "#10B981" else "#F59E0B"
            add(CombinedItem(
                nama = p.siswa?.nama ?: "—",
                kelas = "Kelas ${p.siswa?.kelas ?: "—"}",
                status = p.status ?: "-",
                waktu = TimeUtils.formatUtcToLocal(p.createdAt),
                color = color
            ))
        }
        izins.forEach { i ->
            // Menampilkan izin yang disetujui, menunggu, atau yang diinput oleh guru (status_pengajuan == null)
            if (i.status_pengajuan == "disetujui" || i.status_pengajuan == "menunggu" || i.status_pengajuan == null) {
                val isPending = i.status_pengajuan == "menunggu"
                val color = when {
                    isPending -> "#F59E0B" // Amber/Orange untuk pending
                    i.jenis == "Sakit" -> "#EF4444" // Merah untuk Sakit
                    else -> "#3B82F6" // Biru untuk Izin
                }
                
                val statusText = if (isPending) "${i.jenis} (Pending)" else i.jenis
                val displayTime = if (!i.createdAt.isNullOrEmpty()) TimeUtils.formatUtcToLocal(i.createdAt) else "Surat"
                
                add(CombinedItem(
                    nama = i.siswa?.nama ?: "—",
                    kelas = "Kelas ${i.siswa?.kelas ?: "—"}",
                    status = statusText,
                    waktu = displayTime,
                    color = color,
                    buktiPath = i.buktiPath
                ))
            }
        }
    }

    class ViewHolder(val binding: ItemRekapBinding) : RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
        ViewHolder(ItemRekapBinding.inflate(LayoutInflater.from(parent.context), parent, false))

    override fun getItemCount() = items.size

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val item = items[position]
        holder.binding.tvNama.text = item.nama
        holder.binding.tvKelas.text = item.kelas
        holder.binding.tvStatus.text = item.status
        holder.binding.tvWaktu.text = item.waktu
        
        holder.binding.tvStatus.setTextColor(Color.WHITE)
        holder.binding.tvStatus.background = GradientDrawable().apply {
            cornerRadius = 20f
            setColor(Color.parseColor(item.color))
        }

        val btnBukti = holder.itemView.findViewById<android.widget.ImageButton>(R.id.btnLihatBukti)
        if (!item.buktiPath.isNullOrEmpty()) {
            btnBukti.visibility = android.view.View.VISIBLE
            btnBukti.setOnClickListener {
                val url = com.absensd.app.network.RetrofitClient.getFileUrl(item.buktiPath)
                try {
                    val intent = android.content.Intent(android.content.Intent.ACTION_VIEW, android.net.Uri.parse(url))
                    holder.itemView.context.startActivity(intent)
                } catch (e: Exception) {
                    android.widget.Toast.makeText(holder.itemView.context, "Gagal membuka bukti", android.widget.Toast.LENGTH_SHORT).show()
                }
            }
        } else {
            btnBukti.visibility = android.view.View.GONE
        }
    }
}
