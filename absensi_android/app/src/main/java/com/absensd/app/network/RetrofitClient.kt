package com.absensd.app.network

import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object RetrofitClient {
    // Ganti dengan URL server Laravel kamu
    const val BASE_URL = "https://www.sdtegalabsensi.my.id/api/"

    private val loggingInterceptor = HttpLoggingInterceptor().apply {
        level = HttpLoggingInterceptor.Level.BODY
    }

    private val client = OkHttpClient.Builder()
        .addInterceptor(loggingInterceptor)
        .connectTimeout(30, TimeUnit.SECONDS)
        .readTimeout(30, TimeUnit.SECONDS)
        .build()

    val instance: ApiService by lazy {
        Retrofit.Builder()
            .baseUrl(BASE_URL)
            .client(client)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(ApiService::class.java)
    }

    /**
     * Mengubah path file relatif menjadi URL lengkap.
     * Menggunakan endpoint /api/lampiran/ untuk keamanan dan kemudahan akses.
     */
    fun getFileUrl(path: String?): String {
        if (path.isNullOrEmpty()) return ""
        if (path.startsWith("http://") || path.startsWith("https://")) return path
        val clean = path.trimStart('/')
        // Jika path diawali 'storage/', hapus agar bisa masuk ke endpoint lampiran
        val finalPath = clean.removePrefix("storage/")
        return "${BASE_URL}lampiran/$finalPath"
    }
}
