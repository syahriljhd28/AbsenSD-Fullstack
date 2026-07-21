package com.absensd.app.utils

import java.time.ZonedDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

object TimeUtils {
    /**
     * Converts any date string from server to local time (HH:mm).
     * Handles ISO 8601 with offset or UTC.
     */
    fun formatUtcToLocal(dateString: String?): String {
        if (dateString.isNullOrEmpty()) return "--:--"
        
        // Handle short time like "14:30"
        if (dateString.length <= 5 && dateString.contains(":")) {
             return dateString
        }

        return try {
            // ZonedDateTime handles both "Z" and "+07:00" offsets automatically
            val zdt = ZonedDateTime.parse(dateString, DateTimeFormatter.ISO_DATE_TIME)
            val local = zdt.withZoneSameInstant(ZoneId.systemDefault())
            local.format(DateTimeFormatter.ofPattern("HH:mm"))
        } catch (e: Exception) {
            try {
                // Fallback for standard SQL: yyyy-MM-dd HH:mm:ss
                val ldt = java.time.LocalDateTime.parse(dateString.substringBefore("."), 
                    if (dateString.contains("T")) DateTimeFormatter.ISO_LOCAL_DATE_TIME else DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"))
                
                // Assume it's UTC if no offset is provided
                val zdt = ldt.atZone(ZoneId.of("UTC"))
                val local = zdt.withZoneSameInstant(ZoneId.systemDefault())
                local.format(DateTimeFormatter.ofPattern("HH:mm"))
            } catch (e2: Exception) {
                // Return original if all else fails
                if (dateString.length >= 8) dateString.takeLast(8).take(5) else dateString
            }
        }
    }
}
