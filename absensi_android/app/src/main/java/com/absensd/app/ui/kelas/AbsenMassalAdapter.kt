package com.absensd.app.ui.kelas

import android.content.Intent
import android.graphics.Color
import android.net.Uri
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.CheckBox
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.IzinData
import com.absensd.app.data.SiswaData
import com.absensd.app.network.RetrofitClient

class AbsenMassalAdapter(
    private val siswas: List<SiswaData>,
    private val selectedNis: MutableSet<String>,
    private val selectedIzin: MutableMap<String, String>,
    private val mapIzinWali: Map<Int, IzinData>,
    private val sudahAbsenMap: Map<Int, String>,
    private val onChanged: () -> Unit
) : RecyclerView.Adapter<AbsenMassalAdapter.VH>() {

    inner class VH(v: View) : RecyclerView.ViewHolder(v) {
        val cbHadir: CheckBox        = v.findViewById(R.id.cbHadir)
        val tvNama: TextView         = v.findViewById(R.id.tvNama)
        val tvNis: TextView          = v.findViewById(R.id.tvNis)
        val tvKelas: TextView        = v.findViewById(R.id.tvKelas)
        val tvStatus: TextView       = v.findViewById(R.id.tvStatus)
        val btnLihatBerkas: TextView = v.findViewById(R.id.btnLihatBerkas)
        val btnIzin: TextView        = v.findViewById(R.id.btnStatusIzin)
        val btnSakit: TextView       = v.findViewById(R.id.btnStatusSakit)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): VH {
        val v = LayoutInflater.from(parent.context).inflate(R.layout.item_absen_massal, parent, false)
        return VH(v)
    }

    override fun getItemCount() = siswas.size

    override fun onBindViewHolder(h: VH, pos: Int) {
        val s = siswas[pos]
        val statusSudah = sudahAbsenMap[s.id]
        val sudah = statusSudah != null

        h.tvNama.text  = s.nama
        h.tvNis.text   = "NIS: ${s.nis}"
        h.tvKelas.text = s.kelas.toString()

        // Reset listener sebelum bind ulang
        h.cbHadir.setOnCheckedChangeListener(null)
        h.btnIzin.setOnClickListener(null)
        h.btnSakit.setOnClickListener(null)
        h.btnLihatBerkas.setOnClickListener(null)

        val izinWali = mapIzinWali[s.id]
        h.btnLihatBerkas.visibility = if (izinWali != null && !sudah) View.VISIBLE else View.GONE

        if (izinWali != null && !sudah) {
            h.btnLihatBerkas.setOnClickListener {
                // Otomatis tandai sesuai pengajuan wali jika belum dipilih
                if (selectedIzin[s.nis] == null && s.nis !in selectedNis) {
                    selectedIzin[s.nis] = izinWali.jenis
                    onChanged()
                    notifyItemChanged(pos)
                }

                if (!izinWali.buktiPath.isNullOrEmpty()) {
                    val fullUrl = RetrofitClient.getFileUrl(izinWali.buktiPath)
                    try {
                        val intent = Intent(Intent.ACTION_VIEW, Uri.parse(fullUrl))
                        h.itemView.context.startActivity(intent)
                    } catch (e: Exception) {
                        Toast.makeText(h.itemView.context, "Gagal membuka berkas", Toast.LENGTH_SHORT).show()
                    }
                } else {
                    Toast.makeText(h.itemView.context, "Tidak ada lampiran foto", Toast.LENGTH_SHORT).show()
                }
            }
        }

        if (sudah) {
            h.cbHadir.isEnabled   = false
            h.cbHadir.isChecked   = false
            h.tvStatus.text       = statusSudah?.uppercase()
            h.tvStatus.setTextColor(
                if (statusSudah?.contains("HADIR", true) == true) Color.parseColor("#10B981")
                else if (statusSudah?.contains("IZIN", true) == true) Color.parseColor("#10B981")
                else if (statusSudah?.contains("SAKIT", true) == true) Color.parseColor("#EF4444")
                else Color.parseColor("#10B981")
            )
            h.tvStatus.setOnClickListener(null)
            h.btnIzin.visibility  = View.GONE
            h.btnSakit.visibility = View.GONE
            h.itemView.alpha      = 0.6f
            return
        }

        h.itemView.alpha      = 1.0f
        h.btnIzin.visibility  = View.VISIBLE
        h.btnSakit.visibility = View.VISIBLE

        val jenisIzin = selectedIzin[s.nis]
        when {
            s.nis in selectedNis -> {
                h.cbHadir.isChecked = true
                h.tvStatus.text = "HADIR"
                h.tvStatus.setTextColor(Color.parseColor("#10B981"))
                h.tvStatus.setOnClickListener(null)
            }
            jenisIzin != null -> {
                h.cbHadir.isChecked = false
                h.tvStatus.text = jenisIzin.uppercase()
                h.tvStatus.setTextColor(
                    if (jenisIzin == "Izin") Color.parseColor("#10B981")
                    else Color.parseColor("#EF4444")
                )
                h.tvStatus.setOnClickListener(null)
            }
            izinWali != null -> {
                h.cbHadir.isChecked = false
                h.tvStatus.text = "DIAJUKAN ${izinWali.jenis.uppercase()}"
                h.tvStatus.setTextColor(Color.parseColor("#8B5CF6"))
                h.tvStatus.setOnClickListener(null)
            }
            else -> {
                h.cbHadir.isChecked = false
                h.tvStatus.text = "BELUM DIPILIH"
                h.tvStatus.setTextColor(Color.parseColor("#94A3B8"))
                h.tvStatus.setOnClickListener(null)
            }
        }

        h.cbHadir.setOnCheckedChangeListener { _, checked ->
            if (checked) {
                selectedNis.add(s.nis)
                selectedIzin.remove(s.nis)
            } else {
                selectedNis.remove(s.nis)
            }
            onChanged()
            notifyItemChanged(pos)
        }

        h.btnIzin.setOnClickListener {
            if (selectedIzin[s.nis] == "Izin") {
                selectedIzin.remove(s.nis)
            } else {
                selectedIzin[s.nis] = "Izin"
                selectedNis.remove(s.nis)
            }
            onChanged()
            notifyItemChanged(pos)
        }

        h.btnSakit.setOnClickListener {
            if (selectedIzin[s.nis] == "Sakit") {
                selectedIzin.remove(s.nis)
            } else {
                selectedIzin[s.nis] = "Sakit"
                selectedNis.remove(s.nis)
            }
            onChanged()
            notifyItemChanged(pos)
        }
    }
}
