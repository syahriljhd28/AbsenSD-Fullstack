package com.absensd.app.data

import com.google.gson.annotations.SerializedName

// ===== REQUEST =====
data class LoginRequest(val email: String, val password: String)
data class RegisterWaliRequest(
    val name: String,
    val email: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    @SerializedName("nis_anak") val nisAnak: String? = null
)
data class FcmTokenRequest(@SerializedName("fcm_token") val fcmToken: String)
data class PresensiRequest(val nis: String)
data class AbsenMassalRequest(
    @SerializedName("nis_list") val nisList: List<String>,
    @SerializedName("izin_list") val izinList: Map<String, String>? = null
)
data class ImportSiswaRequest(val siswas: List<SiswaImportData>)
data class SiswaImportData(val nis: String, val nama: String, val kelas: String)
data class IzinRequest(
    val nis: String,
    val jenis: String,
    val keterangan: String?,
    val tanggal: String
)

// ===== RESPONSE =====
data class LoginResponse(
    val success: Boolean,
    val token: String?,
    val user: UserData?,
    val message: String?
)

data class UserData(val id: Int, val name: String, val email: String, val role: String)
data class MessageResponse(val message: String, val success: Boolean = true, val id: Int? = null)
data class KelasResponse(val success: Boolean, val kelas: List<String>)
data class SiswaResponse(val success: Boolean, val siswas: List<SiswaData>)

data class SiswaData(
    val id: Int,
    val nis: String,
    val nama: String,
    val kelas: String?,
    @SerializedName("qr_path") val qrPath: String?
)

data class PresensiResponse(
    val success: Boolean,
    val message: String,
    @SerializedName("nama_siswa") val namaSiswa: String?,
    val kelas: String?,
    val status: String?,
    val waktu: String?
)

data class RekapResponse(
    val success: Boolean,
    val presensis: List<PresensiData>,
    val izins: List<IzinData> = emptyList(),
    val total: Int
)

data class PresensiData(
    val id: Int = 0,
    @SerializedName("siswa_id") val siswaId: Int = 0,
    val status: String? = null,
    val keterangan: String? = null,
    val siswa: SiswaData? = null,
    @SerializedName("created_at") val createdAt: String? = null
)

// Wali Home - landing page
data class WaliHomeResponse(
    val success: Boolean,
    val data: List<AnakHomeData>?,
    val message: String?
)

data class AnakHomeData(
    val id: Int = 0,
    @SerializedName("siswa_id") val siswaId: Int = 0,
    val nis: String? = null,
    val nama: String? = null,
    val name: String? = null,
    val kelas: String? = null,
    val siswa: SiswaData? = null,
    @SerializedName("status_hari_ini") val statusHariIni: String? = null,
    @SerializedName("jam_masuk") val jamMasuk: String? = null,
    val bulan: BulanStats? = null
)

data class BulanStats(
    val hadir: Int = 0,
    val terlambat: Int = 0,
    val izin: Int = 0,
    val sakit: Int = 0,
    val alpa: Int = 0,
    @SerializedName("hari_sekolah") val hariSekolah: Int = 0
)

// Wali Detail - riwayat lengkap
data class RiwayatAnakResponse(val success: Boolean, val data: List<AnakData>)

data class AnakData(
    val id: Int = 0,
    val nama: String? = null,
    val kelas: String? = null,
    val siswa: SiswaData? = null,
    val presensis: List<PresensiData> = emptyList(),
    val izins: List<IzinData> = emptyList()
)

data class IzinData(
    val id: Int,
    @SerializedName("siswa_id") val siswaId: Int,
    val jenis: String,
    val keterangan: String?,
    val tanggal: String,
    @SerializedName("bukti_path") val buktiPath: String? = null,
    val siswa: SiswaData? = null,
    @SerializedName("status_pengajuan") val status_pengajuan: String? = null,
    @SerializedName("diajukan_oleh") val diajukanOleh: String? = null,
    @SerializedName("created_at") val createdAt: String? = null
)

// Admin Dashboard
data class RekapKelasData(
    val kelas: String?,
    val total: Int,
    val hadir: Int,
    val izin: Int = 0,
    val persen: Int
)

data class AdminDashboardResponse(
    val totalSiswa: Int = 0,
    val hadirHariIni: Int = 0,
    val izinHariIni: Int = 0,
    val totalGuru: Int = 0,
    val alphaHariIni: Int = 0,
    val rekapPerKelas: List<RekapKelasData>? = emptyList()
)

// Absen Massal Response
data class AbsenMassalResponse(
    val success: Boolean,
    val berhasil: List<String>?,
    val gagal: List<String>?
)

// Admin - Siswa list
data class AdminSiswaResponse(val success: Boolean, val data: List<SiswaAdminData>)
data class SiswaAdminData(
    val id: Int,
    val nis: String,
    val nama: String,
    val kelas: String?,
    val status: String,
    val parent: ParentData?
)
data class ParentData(val id: Int, val name: String, val email: String)

// Admin - Guru list
data class AdminGuruResponse(val success: Boolean, val data: List<GuruData>)
data class GuruData(
    val id: Int,
    val name: String,
    val email: String,
    val nip: String? = null,
    val created_at: String
)

// Admin - Wali list
data class AdminWaliResponse(val success: Boolean, val data: List<ParentData>)

// Admin - Rekap
data class AdminRekapResponse(
    val success: Boolean,
    val presensis: List<PresensiData>,
    val izins: List<IzinData>,
    val tanggal: String,
    @SerializedName("rekapPerKelas") val rekapPerKelas: List<RekapKelasData> = emptyList()
)

// Pengajuan izin dari wali
data class PengajuanIzinResponse(val success: Boolean, val data: List<IzinData>)

// Import Excel response
data class ImportSiswaResponse(
    val success: Boolean,
    val berhasil: Int,
    val gagal: Int,
    val errors: List<String>?
)

// Riwayat siswa (admin)
data class RiwayatSiswaResponse(
    val success: Boolean,
    val siswa: SiswaAdminData?,
    val presensis: List<PresensiData>,
    val izins: List<IzinData>
)
