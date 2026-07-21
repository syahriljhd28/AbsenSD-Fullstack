package com.absensd.app.ui.register

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.absensd.app.data.RegisterWaliRequest
import com.absensd.app.databinding.ActivityRegisterWaliBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.wali.HomeWaliActivity
import com.absensd.app.utils.SessionManager
import com.google.firebase.messaging.FirebaseMessaging
import com.absensd.app.data.FcmTokenRequest
import kotlinx.coroutines.launch

class RegisterWaliActivity : AppCompatActivity() {

    private lateinit var binding: ActivityRegisterWaliBinding
    private lateinit var session: SessionManager

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityRegisterWaliBinding.inflate(layoutInflater)
        setContentView(binding.root)
        session = SessionManager(this)

        binding.btnRegister.setOnClickListener { doRegister() }
        binding.btnLogin.setOnClickListener { finish() } // kembali ke login
    }

    private fun doRegister() {
        val name     = binding.etNama.text.toString().trim()
        val email    = binding.etEmail.text.toString().trim()
        val password = binding.etPassword.text.toString().trim()
        val confirm  = binding.etConfirmPassword.text.toString().trim()
        val nisAnak = binding.etNisAnak.text.toString().trim()

        if (name.isEmpty() || email.isEmpty() || password.isEmpty() || confirm.isEmpty()) {
            Toast.makeText(this, "Semua kolom wajib diisi", Toast.LENGTH_SHORT).show()
            return
        }
        if (password.length < 8) {
            Toast.makeText(this, "Password minimal 8 karakter", Toast.LENGTH_SHORT).show()
            return
        }
        if (password != confirm) {
            binding.etConfirmPassword.error = "Password tidak cocok"
            return
        }

        binding.btnRegister.isEnabled = false
        binding.progressBar.visibility = View.VISIBLE

        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.registerWali(
                    RegisterWaliRequest(name, email, password, confirm, if (nisAnak.isEmpty()) null else nisAnak)
                )
                if (resp.isSuccessful && resp.body()?.success == true) {
                    val data = resp.body()!!
                    session.saveSession(
                        token = data.token!!,
                        name  = data.user!!.name,
                        email = data.user.email,
                        role  = data.user.role,
                        id    = data.user.id
                    )

                    // Kirim FCM Token ke server
                    FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
                        if (task.isSuccessful) {
                            val token = task.result
                            lifecycleScope.launch {
                                try {
                                    RetrofitClient.instance.updateFcmToken("Bearer " + data.token, FcmTokenRequest(token))
                                } catch (_: Exception) {}
                            }
                        }
                    }

                    Toast.makeText(
                        this@RegisterWaliActivity,
                        data.message ?: "Akun berhasil dibuat!",
                        Toast.LENGTH_LONG
                    ).show()
                    startActivity(Intent(this@RegisterWaliActivity, HomeWaliActivity::class.java))
                    finishAffinity()
                } else {
                    val msg = resp.body()?.message ?: "Registrasi gagal. Email mungkin sudah terdaftar."
                    Toast.makeText(this@RegisterWaliActivity, msg, Toast.LENGTH_LONG).show()
                }
            } catch (e: Exception) {
                Toast.makeText(this@RegisterWaliActivity, "Koneksi gagal: ${e.message}", Toast.LENGTH_LONG).show()
            } finally {
                binding.btnRegister.isEnabled = true
                binding.progressBar.visibility = View.GONE
            }
        }
    }
}
