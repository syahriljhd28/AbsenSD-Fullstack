package com.absensd.app.ui.admin

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.RekapKelasData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.login.LoginActivity
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.*

class AdminHomeActivity : AppCompatActivity() {

    private lateinit var session: SessionManager
    private lateinit var tvTanggal: TextView
    private lateinit var tvTotalSiswa: TextView
    private lateinit var tvHadirHariIni: TextView
    private lateinit var tvIzinHariIni: TextView
    private lateinit var tvAlpha: TextView
    private lateinit var tvTotalGuru: TextView
    
    private lateinit var tvHadirPersen: TextView
    private lateinit var tvIzinPersen: TextView
    private lateinit var tvAlphaPersen: TextView
    private lateinit var rvRekapKelas: RecyclerView
    
    private lateinit var progressBar: ProgressBar
    private lateinit var btnLogout: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_admin_home)
        session = SessionManager(this)
        supportActionBar?.hide()

        tvTanggal           = findViewById(R.id.tvTanggal)
        tvTotalSiswa        = findViewById(R.id.tvTotalSiswa)
        tvHadirHariIni      = findViewById(R.id.tvHadirHariIni)
        tvIzinHariIni       = findViewById(R.id.tvIzinHariIni)
        tvAlpha             = findViewById(R.id.tvAlpha)
        tvTotalGuru         = findViewById(R.id.tvTotalGuru)
        
        tvHadirPersen       = findViewById(R.id.tvHadirPersen)
        tvIzinPersen        = findViewById(R.id.tvIzinPersen)
        tvAlphaPersen       = findViewById(R.id.tvAlphaPersen)
        rvRekapKelas        = findViewById(R.id.rvRekapKelas)
        
        progressBar         = findViewById(R.id.progressBar)
        btnLogout           = findViewById(R.id.btnLogout)

        rvRekapKelas.layoutManager = LinearLayoutManager(this)

        tvTanggal.text   = SimpleDateFormat("EEEE, d MMMM yyyy", Locale("id","ID")).format(Date())

        findViewById<Button>(R.id.btnRekapAbsen).setOnClickListener {
            startActivity(Intent(this, AdminRekapActivity::class.java))
        }
        findViewById<Button>(R.id.btnKelolaSiswa).setOnClickListener {
            startActivity(Intent(this, AdminSiswaActivity::class.java))
        }
        findViewById<Button>(R.id.btnKelolaGuru).setOnClickListener {
            startActivity(Intent(this, AdminGuruActivity::class.java))
        }
        btnLogout.setOnClickListener {
            lifecycleScope.launch {
                try { RetrofitClient.instance.logout("Bearer " + session.getToken()) } catch (_: Exception) {}
                session.clearSession()
                startActivity(Intent(this@AdminHomeActivity, LoginActivity::class.java))
                finishAffinity()
            }
        }

        loadDashboard()
    }

    private fun loadDashboard() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getAdminDashboard("Bearer " + session.getToken())
                if (resp.isSuccessful) {
                    val b = resp.body()
                    if (b != null) {
                        runOnUiThread {
                            tvTotalSiswa.text   = b.totalSiswa.toString()
                            tvHadirHariIni.text = b.hadirHariIni.toString()
                            tvIzinHariIni.text  = b.izinHariIni.toString()
                            tvAlpha.text        = b.alphaHariIni.toString()
                            tvTotalGuru.text    = b.totalGuru.toString()
                            
                            // Update Percentages
                            if (b.totalSiswa > 0) {
                                val hPersen = (b.hadirHariIni.toDouble() / b.totalSiswa * 100).toInt()
                                val iPersen = (b.izinHariIni.toDouble() / b.totalSiswa * 100).toInt()
                                val aPersen = (b.alphaHariIni.toDouble() / b.totalSiswa * 100).toInt()
                                
                                tvHadirPersen.text = "($hPersen%)"
                                tvIzinPersen.text  = "($iPersen%)"
                                tvAlphaPersen.text = "($aPersen%)"
                            } else {
                                tvHadirPersen.text = "(0%)"
                                tvIzinPersen.text  = "(0%)"
                                tvAlphaPersen.text = "(0%)"
                            }

                            // Update Per Class Rekap
                            rvRekapKelas.adapter = RekapKelasAdapter(b.rekapPerKelas ?: emptyList())
                        }
                    } else {
                        runOnUiThread { Toast.makeText(this@AdminHomeActivity, "Data Dashboard Kosong", Toast.LENGTH_SHORT).show() }
                    }
                } else {
                    runOnUiThread { 
                        val errorMsg = when(resp.code()) {
                            401 -> "Sesi berakhir, silakan login ulang"
                            403 -> "Akses ditolak"
                            404 -> "Endpoint tidak ditemukan"
                            500 -> "Server Error (500)"
                            else -> "Gagal memuat: ${resp.code()}"
                        }
                        Toast.makeText(this@AdminHomeActivity, errorMsg, Toast.LENGTH_SHORT).show() 
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminHomeActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { progressBar.visibility = View.GONE }
            }
        }
    }

    inner class RekapKelasAdapter(private val items: List<RekapKelasData>) : RecyclerView.Adapter<RekapKelasAdapter.VH>() {
        inner class VH(v: View) : RecyclerView.ViewHolder(v) {
            val tvKelas: TextView = v.findViewById(R.id.tvKelas)
            val tvTotal: TextView = v.findViewById(R.id.tvTotal)
            val tvHadirIzin: TextView = v.findViewById(R.id.tvHadirIzin)
            val tvPersen: TextView = v.findViewById(R.id.tvPersen)
            val pbPersen: ProgressBar = v.findViewById(R.id.pbPersen)
        }

        override fun onCreateViewHolder(p: ViewGroup, t: Int) = 
            VH(LayoutInflater.from(p.context).inflate(R.layout.item_rekap_kelas_dashboard, p, false))

        override fun getItemCount() = items.size

        override fun onBindViewHolder(h: VH, pos: Int) {
            val item = items[pos]
            h.tvKelas.text = "Kelas ${item.kelas}"
            h.tvTotal.text = item.total.toString()
            h.tvHadirIzin.text = "${item.hadir}/${item.izin}"
            h.tvPersen.text = "${item.persen}%"
            h.pbPersen.progress = item.persen
            
            // Dynamic color based on percentage
            val color = when {
                item.persen < 40 -> "#EF4444" // Red
                item.persen < 80 -> "#F59E0B" // Orange
                else -> "#22C55E"             // Green
            }
            h.pbPersen.progressTintList = android.content.res.ColorStateList.valueOf(android.graphics.Color.parseColor(color))
        }
    }

    override fun onResume() { super.onResume(); loadDashboard() }
}
