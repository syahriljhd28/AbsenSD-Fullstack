package com.absensd.app.network

import com.absensd.app.data.*
import retrofit2.Response
import retrofit2.http.*

interface ApiService {

    // ===== AUTH =====
    @POST("login")
    suspend fun login(@Body request: LoginRequest): Response<LoginResponse>

    @POST("register/wali")
    suspend fun registerWali(@Body request: RegisterWaliRequest): Response<LoginResponse>

    @POST("logout")
    suspend fun logout(@Header("Authorization") token: String): Response<MessageResponse>

    @POST("update-fcm-token")
    suspend fun updateFcmToken(
        @Header("Authorization") token: String,
        @Body request: FcmTokenRequest
    ): Response<MessageResponse>

    @POST("user/update")
    suspend fun updateProfile(
        @Header("Authorization") token: String,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // ===== GURU =====
    @GET("kelas")
    suspend fun getKelas(@Header("Authorization") token: String): Response<KelasResponse>

    @GET("siswa")
    suspend fun getSiswaByKelas(
        @Header("Authorization") token: String,
        @Query("kelas") kelas: String
    ): Response<SiswaResponse>

    @POST("presensi")
    suspend fun scanPresensi(
        @Header("Authorization") token: String,
        @Body request: PresensiRequest
    ): Response<PresensiResponse>

    @GET("presensi/hari-ini")
    suspend fun getRekapHariIni(
        @Header("Authorization") token: String,
        @Query("kelas") kelas: String? = null
    ): Response<RekapResponse>

    @POST("izin")
    suspend fun inputIzin(
        @Header("Authorization") token: String,
        @Body request: IzinRequest
    ): Response<MessageResponse>

    @POST("presensi/massal")
    suspend fun absenMassal(
        @Header("Authorization") token: String,
        @Body request: AbsenMassalRequest
    ): Response<AbsenMassalResponse>

    @Streaming
    @GET("rekap/csv")
    suspend fun exportRekapCsvGuru(
        @Header("Authorization") token: String,
        @Query("tanggal") tanggal: String? = null,
        @Query("kelas") kelas: String? = null,
        @Query("range") range: String? = null
    ): Response<okhttp3.ResponseBody>

    @Streaming
    @GET("rekap/pdf")
    suspend fun exportRekapPdfGuru(
        @Header("Authorization") token: String,
        @Query("tanggal") tanggal: String? = null,
        @Query("kelas") kelas: String? = null,
        @Query("range") range: String? = null
    ): Response<okhttp3.ResponseBody>

    @GET("pengajuan-izin")
    suspend fun getPengajuanIzin(@Header("Authorization") token: String): Response<PengajuanIzinResponse>

    @POST("pengajuan-izin/{id}/konfirmasi")
    suspend fun konfirmasiIzin(
        @Header("Authorization") token: String,
        @Path("id") id: Int,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // ===== WALI =====
    @GET("wali/home")
    suspend fun getWaliHome(@Header("Authorization") token: String): Response<WaliHomeResponse>

    @GET("wali/riwayat")
    suspend fun getRiwayatAnak(@Header("Authorization") token: String): Response<RiwayatAnakResponse>

    @POST("wali/ajukan-izin")
    suspend fun ajukanIzinWali(
        @Header("Authorization") token: String,
        @Body body: Map<String, @JvmSuppressWildcards Any>
    ): Response<MessageResponse>

    // ===== ADMIN =====
    @GET("admin/dashboard")
    suspend fun getAdminDashboard(@Header("Authorization") token: String): Response<AdminDashboardResponse>

    @GET("admin/siswa")
    suspend fun getAdminSiswa(@Header("Authorization") token: String): Response<AdminSiswaResponse>

    @GET("admin/guru")
    suspend fun getAdminGuru(@Header("Authorization") token: String): Response<AdminGuruResponse>

    @GET("admin/wali")
    suspend fun getAdminWali(@Header("Authorization") token: String): Response<AdminWaliResponse>

    @GET("admin/rekap")
    suspend fun getAdminRekap(
        @Header("Authorization") token: String,
        @Query("tanggal") tanggal: String? = null
    ): Response<AdminRekapResponse>

    @Streaming
    @GET("admin/rekap/csv")
    suspend fun exportRekapCsv(
        @Header("Authorization") token: String,
        @Query("tanggal") tanggal: String? = null,
        @Query("kelas") kelas: String? = null,
        @Query("range") range: String? = null
    ): Response<okhttp3.ResponseBody>

    // Admin: Tambah siswa satu per satu
    @POST("admin/siswa")
    suspend fun tambahSiswa(
        @Header("Authorization") token: String,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // Admin: Import siswa dari Excel (JSON array)
    @POST("admin/siswa/import")
    suspend fun importSiswa(
        @Header("Authorization") token: String,
        @Body request: ImportSiswaRequest
    ): Response<ImportSiswaResponse>

    // Admin: Edit status siswa
    @POST("admin/siswa/{id}/status")
    suspend fun editStatusSiswa(
        @Header("Authorization") token: String,
        @Path("id") id: Int,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // Admin: Hubungkan siswa ke wali
    @POST("admin/siswa/{id}/wali")
    suspend fun hubungWali(
        @Header("Authorization") token: String,
        @Path("id") id: Int,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // Admin: Naik kelas massal
    @POST("admin/siswa/naik-kelas")
    suspend fun naikKelas(
        @Header("Authorization") token: String
    ): Response<MessageResponse>

    // Admin: Tambah guru
    @POST("admin/guru")
    suspend fun tambahGuru(
        @Header("Authorization") token: String,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // Admin: Hapus guru
    @DELETE("admin/guru/{id}")
    suspend fun hapusGuru(
        @Header("Authorization") token: String,
        @Path("id") id: Int
    ): Response<MessageResponse>

    // Admin: Edit guru
    @POST("admin/guru/{id}/update")
    suspend fun updateGuru(
        @Header("Authorization") token: String,
        @Path("id") id: Int,
        @Body body: Map<String, String>
    ): Response<MessageResponse>

    // Admin: Riwayat siswa
    @GET("admin/siswa/{id}/riwayat")
    suspend fun getRiwayatSiswa(
        @Header("Authorization") token: String,
        @Path("id") id: Int
    ): Response<RiwayatSiswaResponse>

    // Auth: Forgot password
    @POST("forgot-password")
    suspend fun forgotPassword(@Body body: Map<String, String>): Response<MessageResponse>

    // Admin: Export rekap PDF
    @Streaming
    @GET("admin/rekap/pdf")
    suspend fun exportRekapPdf(
        @Header("Authorization") token: String,
        @Query("tanggal") tanggal: String? = null,
        @Query("kelas") kelas: String? = null,
        @Query("range") range: String? = null
    ): Response<okhttp3.ResponseBody>

    // Admin: Download QR siswa
    @Streaming
    @GET("admin/siswa/{id}/qr")
    suspend fun downloadQrSiswa(
        @Header("Authorization") token: String,
        @Path("id") id: Int
    ): Response<okhttp3.ResponseBody>

    // Wali: Upload bukti izin
    @Multipart
    @POST("wali/upload-bukti/{id}")
    suspend fun uploadBuktiIzin(
        @Header("Authorization") token: String,
        @Path("id") id: Int,
        @Part bukti: okhttp3.MultipartBody.Part
    ): Response<MessageResponse>

    // Wali: Download QR siswa (Anaknya sendiri)
    @Streaming
    @GET("wali/siswa/{id}/qr")
    suspend fun downloadQrWali(
        @Header("Authorization") token: String,
        @Path("id") id: Int
    ): Response<okhttp3.ResponseBody>
}
