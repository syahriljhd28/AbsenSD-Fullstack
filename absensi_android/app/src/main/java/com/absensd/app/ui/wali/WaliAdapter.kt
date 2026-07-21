package com.absensd.app.ui.wali

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.data.AnakData
import com.absensd.app.databinding.ItemAnakBinding

class WaliAdapter(private val items: List<AnakData>) :
    RecyclerView.Adapter<WaliAdapter.ViewHolder>() {

    class ViewHolder(val binding: ItemAnakBinding) : RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
        ViewHolder(ItemAnakBinding.inflate(LayoutInflater.from(parent.context), parent, false))

    override fun getItemCount() = items.size

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val item = items[position]
        holder.binding.tvNamaSiswa.text = item.nama ?: item.siswa?.nama ?: "Siswa tidak dikenal"
        holder.binding.tvKelas.text = "Kelas ${item.kelas ?: item.siswa?.kelas ?: "-"}"
        holder.binding.tvTotalHadir.text = "Total hadir: ${item.presensis.size} hari"

        // Tampilkan 5 data terakhir
        val recent = item.presensis.take(5).joinToString("\n") { p ->
            val jam = p.createdAt?.takeLast(8)?.take(5) ?: "--:--"
            val tgl = p.createdAt?.take(10) ?: "----------"
            "• $tgl  $jam  — ${p.status ?: "-"}"
        }
        holder.binding.tvRiwayat.text = recent.ifEmpty { "Belum ada data kehadiran." }
    }
}
