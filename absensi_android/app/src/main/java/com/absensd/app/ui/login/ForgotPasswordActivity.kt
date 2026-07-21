package com.absensd.app.ui.login

import android.os.Bundle
import android.view.View
import android.widget.*
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.absensd.app.R
import com.absensd.app.network.RetrofitClient
import kotlinx.coroutines.launch

class ForgotPasswordActivity : AppCompatActivity() {

    private lateinit var etEmail: EditText
    private lateinit var btnKirim: Button
    private lateinit var progressBar: ProgressBar
    private lateinit var tvInfo: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_forgot_password)
        title = "Lupa Password"

        etEmail     = findViewById(R.id.etEmail)
        btnKirim    = findViewById(R.id.btnKirim)
        progressBar = findViewById(R.id.progressBar)
        tvInfo      = findViewById(R.id.tvInfo)

        findViewById<Button>(R.id.btnKembali).setOnClickListener { finish() }

        btnKirim.setOnClickListener {
            val email = etEmail.text.toString().trim()
            if (email.isEmpty() || !android.util.Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
                etEmail.error = "Masukkan email yang valid"
                return@setOnClickListener
            }
            kirimResetPassword(email)
        }
    }

    private fun kirimResetPassword(email: String) {
        progressBar.visibility = View.VISIBLE
        btnKirim.isEnabled = false

        lifecycleScope.launch {
            try {
                val resp = RetrofitClient.instance.forgotPassword(mapOf("email" to email))
                runOnUiThread {
                    if (resp.isSuccessful && resp.body()?.success == true) {
                        AlertDialog.Builder(this@ForgotPasswordActivity)
                            .setTitle("✅ Email Terkirim")
                            .setMessage("Link reset password sudah dikirim ke:\n$email\n\nCek folder inbox atau spam Anda.")
                            .setPositiveButton("OK") { _, _ -> finish() }
                            .setCancelable(false)
                            .show()
                    } else {
                        val msg = resp.body()?.message ?: "Email tidak ditemukan di sistem."
                        Toast.makeText(this@ForgotPasswordActivity, msg, Toast.LENGTH_LONG).show()
                    }
                }
            } catch (e: Exception) {
                runOnUiThread {
                    Toast.makeText(this@ForgotPasswordActivity, "Error: ${e.message}", Toast.LENGTH_LONG).show()
                }
            } finally {
                runOnUiThread {
                    progressBar.visibility = View.GONE
                    btnKirim.isEnabled = true
                }
            }
        }
    }
}
