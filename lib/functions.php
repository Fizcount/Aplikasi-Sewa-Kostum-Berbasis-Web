<?php

function backupDatabase($host, $user, $pass, $dbname)
{
    // 1. Tentukan folder tujuan
    $backupDir = __DIR__ . '/../backup/';

    // Buat folder jika belum ada
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0777, true);
    }

    // 2. Nama file output
    $date = date("Y-m-d_H-i-s");
    $filename = "backup_" . $dbname . "_" . $date . ".sql";
    $filepath = $backupDir . $filename;

    // 3. Tentukan path mysqldump (KHUSUS XAMPP WINDOWS)
    // Cek lokasi umum XAMPP
    $mysqldumpPath = "C:\\xampp\\mysql\\bin\\mysqldump.exe"; 

    // Jika file exe tidak ditemukan di path default XAMPP, coba panggil langsung (siapa tahu sudah ada di Environment Variable)
    if (!file_exists($mysqldumpPath)) {
        $mysqldumpPath = "mysqldump";
    } else {
        // Jika ada spasi di folder instalasi (misal: C:\Program Files\...), tambahkan kutip
        $mysqldumpPath = "\"$mysqldumpPath\"";
    }

    // 4. Susun Perintah CMD
    // Format: mysqldump --user=root --password= --host=localhost nama_db > tujuan.sql
    // Catatan: Jika password kosong, parameter password tetap ditulis tapi kosong
    
    $passwordCmd = ($pass == '') ? '' : "--password=\"{$pass}\"";
    
    $command = "$mysqldumpPath --user=\"{$user}\" $passwordCmd --host=\"{$host}\" \"{$dbname}\" > \"{$filepath}\"";

    // 5. Eksekusi Perintah
    exec($command, $output, $result);

    // 6. Cek Hasil (0 = Sukses)
    // Kita juga cek apakah filenya benar-benar terbentuk dan ukurannya > 0
    if ($result === 0 && file_exists($filepath) && filesize($filepath) > 0) {
        return $filename; // Berhasil
    } else {
        // Debugging: Jika gagal, boleh nyalakan baris di bawah ini untuk melihat error di layar
        // echo "Command: $command <br> Result Code: $result"; 
        return false; // Gagal
    }
}