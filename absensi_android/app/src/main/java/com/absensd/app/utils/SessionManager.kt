package com.absensd.app.utils

import android.content.Context
import android.content.SharedPreferences

class SessionManager(context: Context) {
    private val prefs: SharedPreferences =
        context.getSharedPreferences("AbsensiPrefs", Context.MODE_PRIVATE)

    companion object {
        const val KEY_TOKEN   = "auth_token"
        const val KEY_NAME    = "user_name"
        const val KEY_EMAIL   = "user_email"
        const val KEY_ROLE    = "user_role"
        const val KEY_USER_ID = "user_id"
        const val KEY_KELAS   = "selected_kelas"
    }

    fun saveSession(token: String, name: String, email: String, role: String, id: Int) {
        prefs.edit().apply {
            putString(KEY_TOKEN, token)
            putString(KEY_NAME, name)
            putString(KEY_EMAIL, email)
            putString(KEY_ROLE, role)
            putInt(KEY_USER_ID, id)
        }.apply()
    }

    fun getToken(): String? = prefs.getString(KEY_TOKEN, null)
    fun getUserName(): String? = prefs.getString(KEY_NAME, null)
    fun getEmail(): String? = prefs.getString(KEY_EMAIL, null)
    fun getRole(): String? = prefs.getString(KEY_ROLE, null)
    fun isLoggedIn(): Boolean = getToken() != null

    fun saveUserName(name: String) = prefs.edit().putString(KEY_NAME, name).apply()
    fun saveEmail(email: String) = prefs.edit().putString(KEY_EMAIL, email).apply()

    fun saveKelas(kelas: Int) = prefs.edit().putInt(KEY_KELAS, kelas).apply()
    fun getKelas(): Int = prefs.getInt(KEY_KELAS, -1)

    fun clearSession() = prefs.edit().clear().apply()
}
