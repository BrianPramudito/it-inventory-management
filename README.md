
# IT Inventory Management System

Aplikasi berbasis web untuk mengelola inventaris perangkat teknologi informasi (IT) pada perusahaan.

## Deskripsi

IT Inventory Management System merupakan aplikasi yang dibuat untuk membantu proses pencatatan, pengelolaan, dan pemantauan inventaris perangkat IT.

Aplikasi ini memungkinkan pengguna mengelola data perangkat seperti laptop, komputer, printer, monitor, dan perangkat jaringan melalui dashboard.

## Fitur

- Dashboard ringkasan inventaris
- Menambahkan data perangkat
- Menampilkan data inventaris
- Mengedit informasi perangkat
- Menghapus data perangkat
- Pencarian perangkat
- Filter berdasarkan kategori
- Informasi kondisi dan status perangkat
- Notifikasi operasi data
- Validasi formulir
- Proteksi CSRF pada formulir perubahan data
- Tampilan responsif untuk laptop dan HP

## Teknologi

- HTML
- CSS
- JavaScript
- PHP
- MySQL / MariaDB
- XAMPP
- phpMyAdmin
- PDO

## Struktur Project

```text
it-inventory-management/
├── index.php
├── config/
│   ├── database.php
│   └── database.example.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── script.js
├── inventory/
│   ├── create.php
│   ├── edit.php
│   └── delete.php
├── .gitignore
└── README.md
```

## Persyaratan

- Windows
- XAMPP
- PHP dengan ekstensi PDO MySQL
- MySQL atau MariaDB
- Web Browser
- Visual Studio Code

## Cara Instalasi

1. Instal dan jalankan XAMPP.
2. Aktifkan Apache dan MySQL.
3. Letakkan folder project di dalam htdocs.
4. Buat database bernama it_inventory melalui phpMyAdmin.
5. Buat tabel inventory_items sesuai struktur database project.
6. Salin config/database.example.php menjadi config/database.php.
7. Sesuaikan konfigurasi database.
8. Buka aplikasi melalui browser.

## Alamat Lokal

http://localhost/it-inventory-management/

## Database

Nama database: it_inventory

Nama tabel: inventory_items

Database digunakan untuk menyimpan kode barang, nama perangkat, kategori, merek, jumlah, kondisi, status, lokasi, dan catatan.

## Pengembang

Bernardin​us Brian Pramudito

Information Systems Graduate | Junior Web Developer

Portfolio:
https://brianpramudito.github.io/portfolio-website/

GitHub:
https://github.com/BrianPramudito

## Status

Project Completed - Local Development
