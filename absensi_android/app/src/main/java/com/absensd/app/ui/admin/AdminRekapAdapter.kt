package com.absensd.app.ui.admin

import android.graphics.Color
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.data.IzinData
import com.absensd.app.data.PresensiData
import com.absensd.app.R
import com.absensd.app.utils.TimeUtils

class AdminRekapAdapter(
    private val presensis: List<PresensiData>,
    private val izins: List<IzinData>
) : RecyclerView.Adapter<AdminRekapAdapter.VH>() {

    // Gabungkan presensis dan izins sebagai satu list
    data class RekapItem(val nama: String, val kelas: String?, val status: String, val waktu: String, val keterangan: String?)

    private val items: List<RekapItem> = buildList {
        presensis.forEach { p ->
            add(RekapItem(p.siswa?.nama ?: "—", p.siswa?.kelas, p.status ?: "-", TimeUtils.formatUtcToLocal(p.createdAt), p.keterangan))
        }
        izins.forEach { iz ->
            val displayTime = if (!iz.createdAt.isNullOrEmpty()) {
                TimeUtils.formatUtcToLocal(iz.createdAt)
            } else {
                "Surat"
            }
            add(RekapItem(iz.siswa?.nama ?: "—", iz.siswa?.kelas, iz.status_pengajuan?.uppercase() ?: iz.jenis, displayTime, iz.keterangan))
        }
    }

    inner class VH(v: View) : RecyclerView.ViewHolder(v) {
        val tvNama: TextView     = v.findViewById(R.id.tvNama)
        val tvKelas: TextView    = v.findViewById(R.id.tvKelas)
        val tvStatus: TextView   = v.findViewById(R.id.tvStatus)
        val tvWaktu: TextView    = v.findViewById(R.id.tvWaktu)
    }

    override fun onCreateViewHolder(p: ViewGroup, t: Int) =
        VH(LayoutInflater.from(p.context).inflate(R.layout.item_rekap_admin, p, false))

    override fun getItemCount() = items.size

    override fun onBindViewHolder(h: VH, pos: Int) {
        val item = items[pos]
        h.tvNama.text   = item.nama
        h.tvKelas.text  = item.kelas?.let { "Kelas $it" } ?: "—"
        h.tvStatus.text = item.status
        h.tvWaktu.text  = item.waktu

        val color = when(item.status) {
            "Hadir"      -> "#10B981" // Emerald
            "Terlambat"  -> "#F59E0B" // Amber
            "Sakit"      -> "#EF4444" // Red
            "MENUNGGU"   -> "#800000" // Maroon (Strong wait)
            "DISETUJUI"  -> "#10B981" 
            "DITOLAK"    -> "#6B7280" // Gray
            else         -> "#3B82F6" // Blue for general Izin
        }
        
        h.tvStatus.setTextColor(Color.WHITE)
        val bg = android.graphics.drawable.GradientDrawable().apply {
            cornerRadius = 20f
            setColor(Color.parseColor(color))
        }
        h.tvStatus.background = bg
    }
}
