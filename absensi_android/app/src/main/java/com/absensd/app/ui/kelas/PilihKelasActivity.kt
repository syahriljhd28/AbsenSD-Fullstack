package com.absensd.app.ui.kelas

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.absensd.app.databinding.ActivityPilihKelasBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.scan.ScanActivity
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch

class PilihKelasActivity : AppCompatActivity() {

    private lateinit var binding: ActivityPilihKelasBinding
    private lateinit var session: SessionManager
    private var selectedKelas: String? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityPilihKelasBinding.inflate(layoutInflater)
        setContentView(binding.root)

        session = SessionManager(this)

        loadKelas()

        binding.btnMulaiScan.setOnClickListener {
            if (selectedKelas == null) {
                Toast.makeText(this, "Pilih kelas terlebih dahulu!", Toast.LENGTH_SHORT).show()
                return@setOnClickListener
            }
            if (mode == "massal") {
                startActivity(Intent(this, AbsenMassalActivity::class.java).putExtra("KELAS", selectedKelas))
            } else {
                startActivity(Intent(this, ScanActivity::class.java).putExtra("KELAS", selectedKelas))
            }
        }
    }

    private fun loadKelas() {
        binding.progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getKelas("Bearer " + session.getToken()!!)
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val kelasList = resp.body()!!.kelas
                    setupKelasButtons(kelasList)
                } else {
                    Toast.makeText(this@PilihKelasActivity, "Gagal memuat kelas", Toast.LENGTH_SHORT).show()
                }
            } catch (e: Exception) {
                Toast.makeText(this@PilihKelasActivity, "Error: ${e.message}", Toast.LENGTH_LONG).show()
            } finally {
                binding.progressBar.visibility = View.GONE
            }
        }
    }

    private val mode: String by lazy { intent.getStringExtra("MODE") ?: "scan" }

    private fun setupKelasButtons(kelasList: List<String>) {
        binding.chipGroupKelas.removeAllViews()
        kelasList.forEach { k ->
            val chip = com.google.android.material.chip.Chip(this).apply {
                text = "Kelas $k"
                isCheckable = true
                setOnClickListener {
                    selectedKelas = k
                    binding.tvKelasDipilih.text = "Kelas dipilih: $k"
                }
            }
            binding.chipGroupKelas.addView(chip)
        }
    }
}
