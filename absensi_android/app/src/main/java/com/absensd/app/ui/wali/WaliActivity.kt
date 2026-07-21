package com.absensd.app.ui.wali

import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.absensd.app.data.AnakData
import com.absensd.app.databinding.ActivityWaliBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch

class WaliActivity : AppCompatActivity() {

    private lateinit var binding: ActivityWaliBinding
    private lateinit var session: SessionManager

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityWaliBinding.inflate(layoutInflater)
        setContentView(binding.root)

        session = SessionManager(this)
        binding.tvNamaWali.text = "Selamat datang, ${session.getUserName()}"
        binding.btnLogout.setOnClickListener {
            session.clearSession()
            finish()
        }

        loadRiwayat()
    }

    private fun loadRiwayat() {
        binding.progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getRiwayatAnak("Bearer " + session.getToken()!!)
                if (resp.isSuccessful && resp.body()?.success == true) {
                    runOnUiThread { setupRecycler(resp.body()!!.data) }
                } else {
                    runOnUiThread {
                        Toast.makeText(this@WaliActivity,
                            "Belum ada data anak terhubung. Hubungi admin sekolah.",
                            Toast.LENGTH_LONG).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@WaliActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally {
                runOnUiThread { binding.progressBar.visibility = View.GONE }
            }
        }
    }

    private fun setupRecycler(data: List<AnakData>) {
        binding.rvAnak.layoutManager = LinearLayoutManager(this)
        binding.rvAnak.adapter = WaliAdapter(data)
    }
}
