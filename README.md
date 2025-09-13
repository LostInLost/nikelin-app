# Nikelin App - Sistem Manajemen Kendaraan

Aplikasi manajemen kendaraan berbasis web yang dibangun dengan Laravel dan Filament untuk mengelola peminjaman kendaraan perusahaan.

## 📋 Informasi Sistem

### Versi Framework & Dependencies
- **PHP**: ^8.2
- **Laravel Framework**: ^12.0
- **Filament**: ~4.0
- **Livewire Volt**: ^1.7.0
- **Maatwebsite Excel**: ^3.1

### Database
- **Default**: SQLite
- **Alternatif**: MySQL/PostgreSQL (dapat dikonfigurasi di .env)

## 👥 Akun Default

Setelah menjalankan seeder, berikut adalah akun yang tersedia:

### Administrator
- **Email**: admin@sekawan.com
- **Password**: google
- **Role**: Admin
- **Posisi**: Administrator
- **Hak Akses**: Full access ke semua fitur

### Driver
1. **Email**: driver@sekawan.com
   - **Password**: google
   - **Nama**: Budi Santoso
   - **Role**: User (Driver)
   - **Posisi**: Driver

2. **Email**: driver2@sekawan.com
   - **Password**: google
   - **Nama**: Losiento palamos
   - **Role**: User (Driver)
   - **Posisi**: Driver

3. **Email**: driver3@sekawan.com
   - **Password**: google
   - **Nama**: Escofador
   - **Role**: User (Driver)
   - **Posisi**: Driver

### Approver
1. **Email**: approver@sekawan.com
   - **Password**: google
   - **Nama**: Anton Wijaya
   - **Role**: Approver
   - **Posisi**: Manager Operasional

2. **Email**: approver2@sekawan.com
   - **Password**: google
   - **Nama**: Affansyah Hanan Windharto
   - **Role**: Approver
   - **Posisi**: Direktur Operasional

## 🚀 Instalasi

### Prasyarat
- PHP >= 8.2
- Composer
- Node.js & NPM
- SQLite (default) atau MySQL/PostgreSQL

### Langkah Instalasi

1. **Clone repository**
   ```bash
   git clone <repository-url>
   cd nikelin-app
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Setup environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Setup database**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. **Build assets**
   ```bash
   npm run build
   ```

6. **Jalankan aplikasi**
   ```bash
   composer run dev
   ```

   Aplikasi akan berjalan di `http://localhost:8000` dan `http://localhost:8000/admin`

## 🔄 Alur Sistem Pemesanan Kendaraan

### Komponen Utama Sistem

#### 1. **Model & Database**
- **User**: Menyimpan data pengguna (Admin, Driver, Approver)
- **Vehicle**: Data kendaraan dengan status ketersediaan
- **Booking**: Data pemesanan kendaraan
- **ApprovalFlow**: Alur persetujuan bertingkat
- **BookingStatus**: Status pemesanan (Pending, Approved, Rejected)

#### 2. **Service Layer**
- **ApprovalWorkflowService**: Mengelola alur persetujuan
  - Inisialisasi workflow approval
  - Proses persetujuan/penolakan
  - Notifikasi otomatis
  - Reset workflow untuk editing

#### 3. **Notification System**
- **BookingApprovalNotification**: Notifikasi email & database
  - Notifikasi pemesanan baru ke approver
  - Notifikasi persetujuan/penolakan ke driver
  - Real-time updates

#### 4. **User Interface (Filament)**
- **Admin Panel**: Manajemen lengkap sistem
- **Booking Management**: CRUD pemesanan kendaraan
- **Approval Dashboard**: Interface untuk approver
- **Reporting**: Laporan penggunaan kendaraan

### Alur Kerja Detail

#### **Fase 1: Pembuatan Pemesanan**
1. Administrator login ke sistem
2. Mengakses form pemesanan kendaraan
3. Memilih kendaraan yang tersedia
4. Mengisi detail: tanggal mulai, selesai, tujuan
5. Sistem validasi konflik jadwal
6. Jika valid, pemesanan dibuat dengan status "Pending"

#### **Fase 2: Approval Workflow**
1. Sistem membuat ApprovalFlow untuk setiap level
2. Notifikasi dikirim ke approver level 1
3. Approver menerima email & notifikasi database
4. Approver dapat menyetujui atau menolak dengan catatan
5. Jika disetujui dan ada level 2, proses berlanjut
6. Jika ditolak, workflow berhenti dan driver dinotifikasi

#### **Fase 3: Finalisasi**
1. Setelah semua level menyetujui, status menjadi "Approved"
2. Driver menerima notifikasi persetujuan
3. Kendaraan dapat digunakan sesuai jadwal
4. Sistem mencatat riwayat penggunaan

### Fitur Keamanan & Validasi

- **Role-based Access Control**: Setiap user hanya dapat mengakses fitur sesuai role
- **Conflict Detection**: Sistem mencegah double booking kendaraan
- **Audit Trail**: Semua approval tercatat dengan timestamp dan approver
- **Email Notifications**: Notifikasi otomatis untuk setiap perubahan status
- **Real-time Updates**: Dashboard terupdate secara real-time

## 📖 Panduan Penggunaan

### Login (Approver)
1. Buka browser dan akses `http://localhost:8000`
2. Gunakan salah satu akun yang tersedia di atas
3. Masukkan email dan password

### Admin Login
`http://localhost:8000/admin`

### Fitur Utama

#### Untuk Administrator
- Mengelola semua data master (kendaraan, pengguna, kantor, tambang)
- Melihat semua permintaan peminjaman kendaraan
- Menyetujui atau menolak permintaan
- Mengakses laporan dan dashboard

#### Untuk Driver
- Mengajukan permintaan peminjaman kendaraan
- Melihat status permintaan
- Mengupdate status perjalanan

#### Untuk Approver
- Menyetujui atau menolak permintaan peminjaman
- Melihat riwayat persetujuan
- Mengakses dashboard approval

### Navigasi
- **Dashboard**: Halaman utama dengan ringkasan data
- **Vehicles**: Manajemen data kendaraan
- **Bookings**: Manajemen peminjaman kendaraan
- **Users**: Manajemen pengguna (Admin only)
- **Reports**: Laporan dan analitik

## 🔧 Konfigurasi

### Database
Untuk menggunakan MySQL/PostgreSQL, edit file `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=db-nikelin
DB_USERNAME=postgres
DB_PASSWORD=
```

## 🛠️ Development

### Menjalankan dalam mode development
```bash
# Terminal 1 - Laravel server
php artisan serve

# Terminal 2 - Asset watcher
npm run dev
```

### Code Style
```bash
# Format code dengan Laravel Pint
./vendor/bin/pint
```

## 📝 Catatan

- Pastikan semua seeder telah dijalankan untuk mendapatkan data awal
- Default password untuk semua akun adalah "google"
- Untuk production, pastikan mengubah semua password default
- Aplikasi menggunakan Filament sebagai admin panel

## 🤝 Kontribusi

1. Fork repository
2. Buat branch fitur (`git checkout -b feature/AmazingFeature`)
3. Commit perubahan (`git commit -m 'Add some AmazingFeature'`)
4. Push ke branch (`git push origin feature/AmazingFeature`)
5. Buat Pull Request

## 📄 Lisensi

Proyek ini menggunakan lisensi MIT. Lihat file `LICENSE` untuk detail lebih lanjut.
