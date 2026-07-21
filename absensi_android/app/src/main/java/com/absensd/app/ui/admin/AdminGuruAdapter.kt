package com.absensd.app.ui.admin

import android.view.*
import android.widget.*
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.GuruData

class AdminGuruAdapter(
    private val list: List<GuruData>,
    private val onEdit: (GuruData) -> Unit,
    private val onHapus: (GuruData) -> Unit
) : RecyclerView.Adapter<AdminGuruAdapter.VH>() {

    inner class VH(v: View) : RecyclerView.ViewHolder(v) {
        val tvNama:   TextView = v.findViewById(R.id.tvNamaGuru)
        val tvEmail:  TextView = v.findViewById(R.id.tvEmail)
        val btnEdit:  Button   = v.findViewById(R.id.btnEdit)
        val btnHapus: Button   = v.findViewById(R.id.btnHapus)
    }

    override fun onCreateViewHolder(p: ViewGroup, t: Int) =
        VH(LayoutInflater.from(p.context).inflate(R.layout.item_guru_admin, p, false))

    override fun getItemCount() = list.size

    override fun onBindViewHolder(h: VH, pos: Int) {
        val g = list[pos]
        h.tvNama.text  = g.name
        h.tvEmail.text = g.email
        h.btnEdit.setOnClickListener { onEdit(g) }
        h.btnHapus.setOnClickListener { onHapus(g) }
    }
}
