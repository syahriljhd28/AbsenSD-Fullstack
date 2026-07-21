package com.absensd.app.utils

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import android.util.Log
import androidx.core.app.NotificationCompat
import com.absensd.app.data.FcmTokenRequest
import com.absensd.app.network.RetrofitClient
import com.absensd.app.ui.kelas.PilihKelasActivity
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

class AbsensiFirebaseService : FirebaseMessagingService() {

    override fun onMessageReceived(remoteMessage: RemoteMessage) {
        super.onMessageReceived(remoteMessage)
        
        // Cek jika pesan berisi payload notifikasi
        val notificationTitle = remoteMessage.notification?.title
        val notificationBody = remoteMessage.notification?.body

        // Cek jika pesan berisi payload data (sering digunakan Laravel/FCM)
        val dataTitle = remoteMessage.data["title"]
        val dataBody = remoteMessage.data["body"]

        val finalTitle = notificationTitle ?: dataTitle ?: "Absensi SD"
        val finalBody = notificationBody ?: dataBody ?: ""

        if (finalBody.isNotEmpty()) {
            showNotification(finalTitle, finalBody)
        }
    }

    override fun onNewToken(token: String) {
        super.onNewToken(token)
        val session = SessionManager(this)
        if (!session.isLoggedIn()) return

        // Kirim token baru ke server agar FCM tidak kedaluwarsa
        CoroutineScope(Dispatchers.IO).launch {
            try {
                val authToken = "Bearer " + session.getToken()
                RetrofitClient.instance.updateFcmToken(
                    authToken,
                    FcmTokenRequest(fcmToken = token)
                )
                Log.d("FCM", "Token baru berhasil dikirim ke server")
            } catch (e: Exception) {
                Log.e("FCM", "Gagal kirim token baru: ${e.message}")
            }
        }
    }

    private fun showNotification(title: String, body: String) {
        val channelId = "absensi_channel"
        val manager = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                channelId,
                "Notifikasi Absensi",
                NotificationManager.IMPORTANCE_HIGH
            )
            manager.createNotificationChannel(channel)
        }

        val intent = Intent(this, PilihKelasActivity::class.java)
        val pendingIntent = PendingIntent.getActivity(
            this, 0, intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val notification = NotificationCompat.Builder(this, channelId)
            .setSmallIcon(com.absensd.app.R.mipmap.ic_launcher)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setContentIntent(pendingIntent)
            .setAutoCancel(true)
            .build()

        manager.notify(System.currentTimeMillis().toInt(), notification)
    }
}
