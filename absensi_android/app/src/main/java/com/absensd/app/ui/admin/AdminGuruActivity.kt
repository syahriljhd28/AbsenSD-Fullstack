package com.absensd.app.ui.admin

import android.os.Bundle
import android.view.*
import android.widget.*
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.absensd.app.R
import com.absensd.app.data.GuruData
import com.absensd.app.network.RetrofitClient
import com.absensd.app.utils.SessionManager
import kotlinx.coroutines.launch

class AdminGuruActivity : AppCompatActivity() {
    private lateinit var session: SessionManager
    private lateinit var rvGuru: RecyclerView
    private lateinit var progressBar: ProgressBar
    private lateinit var btnTambahGuru: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_admin_guru)
        session      = SessionManager(this)
        rvGuru       = findViewById(R.id.rvGuru)
        progressBar  = findViewById(R.id.progressBar)
        btnTambahGuru= findViewById(R.id.btnTambahGuru)
        title        = "Data Guru"

        rvGuru.layoutManager = LinearLayoutManager(this)
        btnTambahGuru.setOnClickListener { showTambahGuruDialog() }
        loadGuru()
    }

    private fun loadGuru() {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.getAdminGuru("Bearer " + session.getToken())
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val gurus = resp.body()!!.data
                    runOnUiThread {
                        rvGuru.adapter = AdminGuruAdapter(
                            gurus,
                            onEdit = { guru -> showEditGuruDialog(guru) },
                            onHapus = { guru -> showHapusDialog(guru) }
                        )
                    }
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminGuruActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    private fun showEditGuruDialog(guru: GuruData) {
        val v = LayoutInflater.from(this).inflate(R.layout.dialog_tambah_guru, null)
        val etNama     = v.findViewById<EditText>(R.id.etNamaGuru)
        val etEmail    = v.findViewById<EditText>(R.id.etEmailGuru)
        val etNip      = v.findViewById<EditText>(R.id.etNipGuru)
        val etPassword = v.findViewById<EditText>(R.id.etPasswordGuru)
        
        etNama.setText(guru.name)
        etEmail.setText(guru.email)
        etNip.setText(guru.nip ?: "")
        etPassword.hint = "Kosongkan jika tidak diubah"

        AlertDialog.Builder(this)
            .setTitle("Edit Profil Guru")
            .setView(v)
            .setPositiveButton("Update") { _, _ ->
                val nama     = etNama.text.toString().trim()
                val email    = etEmail.text.toString().trim()
                val nip      = etNip.text.toString().trim()
                val password = etPassword.text.toString().trim()
                
                if (nama.isEmpty() || email.isEmpty()) {
                    Toast.makeText(this, "Nama dan Email wajib diisi!", Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }
                updateGuru(guru.id, nama, email, nip, password)
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun updateGuru(id: Int, nama: String, email: String, nip: String, pass: String) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val body = mutableMapOf("name" to nama, "email" to email)
                if (nip.isNotEmpty()) body["nip"] = nip
                if (pass.isNotEmpty()) body["password"] = pass
                
                val resp = RetrofitClient.instance.updateGuru(
                    "Bearer " + session.getToken(), id, body
                )
                runOnUiThread {
                    if (resp.isSuccessful) {
                        Toast.makeText(this@AdminGuruActivity, "Berhasil diperbarui!", Toast.LENGTH_SHORT).show()
                        loadGuru()
                    } else Toast.makeText(this@AdminGuruActivity, "Gagal update", Toast.LENGTH_SHORT).show()
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminGuruActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    private fun showTambahGuruDialog() {
        val v = LayoutInflater.from(this).inflate(R.layout.dialog_tambah_guru, null)
        AlertDialog.Builder(this)
            .setTitle("Tambah Guru Baru")
            .setView(v)
            .setPositiveButton("Simpan") { _, _ ->
                val nama     = v.findViewById<EditText>(R.id.etNamaGuru).text.toString().trim()
                val email    = v.findViewById<EditText>(R.id.etEmailGuru).text.toString().trim()
                val nip      = v.findViewById<EditText>(R.id.etNipGuru).text.toString().trim()
                val password = v.findViewById<EditText>(R.id.etPasswordGuru).text.toString().trim()
                if (nama.isEmpty() || email.isEmpty() || password.isEmpty()) {
                    Toast.makeText(this, "Semua field wajib diisi!", Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }
                simpanGuru(nama, email, nip, password)
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun simpanGuru(nama: String, email: String, nip: String, password: String) {
        progressBar.visibility = View.VISIBLE
        lifecycleScope.launch {
            try {
                val body = mutableMapOf("name" to nama, "email" to email, "password" to password, "role" to "guru")
                if (nip.isNotEmpty()) body["nip"] = nip

                val resp = RetrofitClient.instance.tambahGuru(
                    "Bearer " + session.getToken(),
                    body
                )
                runOnUiThread {
                    if (resp.isSuccessful) {
                        Toast.makeText(this@AdminGuruActivity, "Guru berhasil ditambahkan!", Toast.LENGTH_SHORT).show()
                        loadGuru()
                    } else Toast.makeText(this@AdminGuruActivity, "Gagal: ${resp.message()}", Toast.LENGTH_SHORT).show()
                }
            } catch (e: Exception) {
                runOnUiThread { Toast.makeText(this@AdminGuruActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
            } finally { runOnUiThread { progressBar.visibility = View.GONE } }
        }
    }

    private fun showHapusDialog(guru: GuruData) {
        AlertDialog.Builder(this)
            .setTitle("Hapus Guru")
            .setMessage("Yakin hapus akun guru ${guru.name}?\n\nAksi ini tidak bisa dibatalkan.")
            .setPositiveButton("Hapus") { _, _ ->
                progressBar.visibility = View.VISIBLE
                lifecycleScope.launch {
                    try {
                        val resp = RetrofitClient.instance.hapusGuru("Bearer " + session.getToken(), guru.id)
                        runOnUiThread {
                            if (resp.isSuccessful) {
                                Toast.makeText(this@AdminGuruActivity, "Guru dihapus", Toast.LENGTH_SHORT).show()
                                loadGuru()
                            } else Toast.makeText(this@AdminGuruActivity, "Gagal hapus guru", Toast.LENGTH_SHORT).show()
                        }
                    } catch (e: Exception) {
                        runOnUiThread { Toast.makeText(this@AdminGuruActivity, "Error: ${e.message}", Toast.LENGTH_SHORT).show() }
                    } finally { runOnUiThread { progressBar.visibility = View.GONE } }
                }
            }
            .setNegativeButton("Batal", null).show()
    }
}
