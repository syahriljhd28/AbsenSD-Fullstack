package com.absensd.app.ui.admin

import android.graphics.Color
import android.os.Build
import android.os.Environment
import android.provider.MediaStore
import android.view.*
import android.widget.*
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.SiswaAdminData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import android.content.ContentValues
import androidx.lifecycle.lifecycleScope
import java.io.File
import java.io.FileOutputStream

class AdminSiswaAdapter(
    private val list: List<SiswaAdminData>,
    private val onEditStatus: (SiswaAdminData) -> Unit,
    private val onHubungWali: (SiswaAdminData) -> Unit,
    private val onRiwayat:    (SiswaAdminData) -> Unit,
    private val onCetakKartu: (SiswaAdminData) -> Unit
) : RecyclerView.Adapter<AdminSiswaAdapter.VH>() {

    inner class VH(v: View) : RecyclerView.ViewHolder(v) {
        val tvNama:     TextView = v.findViewById(R.id.tvNama)
        val tvNis:      TextView = v.findViewById(R.id.tvNis)
        val tvKelas:    TextView = v.findViewById(R.id.tvKelas)
        val tvStatus:   TextView = v.findViewById(R.id.tvStatus)
        val tvWali:     TextView = v.findViewById(R.id.tvWali)
        val btnStatus:  Button   = v.findViewById(R.id.btnEditStatus)
        val btnWali:    Button   = v.findViewById(R.id.btnHubungWali)
        val btnRiwayat: Button   = v.findViewById(R.id.btnRiwayat)
        val btnQr:      Button   = v.findViewById(R.id.btnDownloadQr)
    }

    override fun onCreateViewHolder(p: ViewGroup, t: Int) =
        VH(LayoutInflater.from(p.context).inflate(R.layout.item_siswa_admin, p, false))

    override fun getItemCount() = list.size

    override fun onBindViewHolder(h: VH, pos: Int) {
        val s = list[pos]
        h.tvNama.text   = s.nama
        h.tvNis.text    = "NIS: ${s.nis}"
        h.tvKelas.text  = "Kelas ${s.kelas}"
        h.tvStatus.text = s.status
        h.tvStatus.setTextColor(if (s.status == "Aktif") Color.parseColor("#22C55E") else Color.parseColor("#EA580C"))
        h.tvWali.text   = "Wali: ${s.parent?.name ?: "— belum terhubung"}"

        h.btnStatus.setOnClickListener  { onEditStatus(s) }
        h.btnWali.setOnClickListener    { onHubungWali(s) }
        h.btnRiwayat.setOnClickListener { onRiwayat(s) }
        h.btnQr.setOnClickListener      { onCetakKartu(s) }
    }
}
