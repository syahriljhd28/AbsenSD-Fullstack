package com.absensd.app.ui.login

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.absensd.app.data.LoginRequest
import com.absensd.app.databinding.ActivityLoginBinding
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.admin.AdminHomeActivity
import com.absensd.app.ui.kelas.HomeGuruActivity
import com.absensd.app.ui.register.RegisterWaliActivity
import com.absensd.app.ui.wali.HomeWaliActivity
import com.absensd.app.utils.SessionManager
import com.google.firebase.messaging.FirebaseMessaging
import com.absensd.app.data.FcmTokenRequest
import kotlinx.coroutines.launch

class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding
    private lateinit var session: SessionManager

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)
        session = SessionManager(this)

        // Sudah login → langsung masuk sesuai role
        if (session.isLoggedIn()) {
            routeByRole(session.getRole()); return
        }

        binding.btnLogin.setOnClickListener { doLogin() }
        binding.btnLupaPassword.setOnClickListener {
            startActivity(Intent(this, ForgotPasswordActivity::class.java))
        }

        binding.btnDaftarWali.setOnClickListener {
            startActivity(Intent(this, RegisterWaliActivity::class.java))
        }
    }

    private fun doLogin() {
        val email    = binding.etEmail.text.toString().trim()
        val password = binding.etPassword.text.toString().trim()

        if (email.isEmpty() || password.isEmpty()) {
            Toast.makeText(this, "Email dan password wajib diisi", Toast.LENGTH_SHORT).show()
            return
        }

        binding.btnLogin.isEnabled     = false
        binding.progressBar.visibility = View.VISIBLE

        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.login(LoginRequest(email, password))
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

                    routeByRole(data.user.role)
                } else {
                    // Ambil pesan error dari server (401, 403, dsb)
                    val msg = try {
                        resp.body()?.message
                            ?: org.json.JSONObject(resp.errorBody()?.string() ?: "{}").optString("message", "Login gagal.")
                    } catch (_: Exception) { "Login gagal. Cek email & password." }
                    Toast.makeText(this@LoginActivity, msg, Toast.LENGTH_LONG).show()
                }
            } catch (e: Exception) {
                Toast.makeText(this@LoginActivity, "Koneksi gagal: ${e.message}", Toast.LENGTH_LONG).show()
            } finally {
                binding.btnLogin.isEnabled     = true
                binding.progressBar.visibility = View.GONE
            }
        }
    }

    private fun routeByRole(role: String?) {
        val intent = when (role) {
            "ortu"  -> Intent(this, HomeWaliActivity::class.java)
            "guru"  -> Intent(this, HomeGuruActivity::class.java)
            "admin" -> Intent(this, AdminHomeActivity::class.java)
            else    -> Intent(this, HomeGuruActivity::class.java)
        }
        startActivity(intent)
        finish()
    }
}
