package com.absensd.app.ui.wali

import android.content.Intent
import android.graphics.Color
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Button
import android.widget.LinearLayout
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.AnakHomeData

class WaliAnakAdapter(
    private val items: List<AnakHomeData>,
    private val onAjukanIzin: (Int) -> Unit
) : RecyclerView.Adapter<WaliAnakAdapter.VH>() {

    inner class VH(v: View) : RecyclerView.ViewHolder(v) {
        val tvNamaAnak: TextView     = v.findViewById(R.id.tvNamaAnak)
        val tvKelasAnak: TextView    = v.findViewById(R.id.tvKelasAnak)
        val tvStatusHariIni: TextView = v.findViewById(R.id.tvStatusHariIni)
        val tvJamMasuk: TextView     = v.findViewById(R.id.tvJamMasuk)
        val tvHadir: TextView        = v.findViewById(R.id.tvHadir)
        val tvTerlambat: TextView    = v.findViewById(R.id.tvTerlambat)
        val tvIzin: TextView         = v.findViewById(R.id.tvIzin)
        val tvSakit: TextView        = v.findViewById(R.id.tvSakit)
        val tvAlpa: TextView         = v.findViewById(R.id.tvAlpa)
        val btnLihatDetail: Button   = v.findViewById(R.id.btnLihatDetail)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): VH {
        val v = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_anak_home, parent, false)
        return VH(v)
    }

    override fun getItemCount() = items.size

    override fun onBindViewHolder(h: VH, pos: Int) {
        val item = items[pos]
        val sId    = if (item.id != 0) item.id else item.siswa?.id ?: 0
        val sNama  = item.nama ?: item.siswa?.nama ?: "Siswa tidak dikenal"
        val sKelas = item.kelas ?: item.siswa?.kelas ?: "-"

        h.tvNamaAnak.text  = sNama
        h.tvKelasAnak.text = "Kelas $sKelas"

        // Status hari ini
        val status = item.statusHariIni ?: "Belum Absen"
        h.tvStatusHariIni.text = status
        val statusColor = when (status) {
            "Hadir"     -> Color.parseColor("#10B981") // Emerald Bright
            "Terlambat" -> Color.parseColor("#F59E0B") // Amber Bright
            "Izin"      -> Color.parseColor("#803A40") // Maroon
            "Sakit"     -> Color.parseColor("#EF4444") // Red Bright
            else        -> Color.parseColor("#94A3B8") // Gray
        }
        h.tvStatusHariIni.setBackgroundColor(statusColor)

        // Jam masuk
        if (!item.jamMasuk.isNullOrEmpty()) {
            h.tvJamMasuk.visibility = View.VISIBLE
            h.tvJamMasuk.text = "Jam: ${item.jamMasuk.take(5)}"
        } else {
            h.tvJamMasuk.visibility = View.GONE
        }

        // Statistik bulan ini
        val bulan = item.bulan
        h.tvHadir.text     = (bulan?.hadir ?: 0).toString()
        h.tvTerlambat.text = (bulan?.terlambat ?: 0).toString()
        h.tvIzin.text      = (bulan?.izin ?: 0).toString()
        h.tvSakit.text     = (bulan?.sakit ?: 0).toString()
        h.tvAlpa.text      = (bulan?.alpa ?: 0).toString()

        // Tombol lihat detail → riwayat lengkap
        h.btnLihatDetail.setOnClickListener {
            val ctx = h.itemView.context
            if (sId != 0) {
                ctx.startActivity(
                    Intent(ctx, DetailAnakActivity::class.java)
                        .putExtra("SISWA_ID", sId)
                        .putExtra("SISWA_NAMA", sNama)
                )
            }
        }

        // Klik kartu → ajukan izin/sakit
        h.itemView.setOnLongClickListener {
            if (sId != 0) onAjukanIzin(sId)
            true
        }
    }

}
