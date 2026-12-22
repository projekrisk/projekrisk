<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Guide;
use App\Models\OnlineService;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@projekrisk.id'],
            [
                'name' => 'Admin Projekrisk',
                'role' => 'admin',
                'password' => Hash::make('admin123'),
            ]
        )->forceFill(['email_verified_at' => now()])->save();

        $products = [
            [
                'code' => 'PR-01',
                'name' => 'RiskPOS Kasir & Stok',
                'badge' => 'PRE-ORDER',
                'thumbnail' => 'https://images.pexels.com/photos/4968630/pexels-photo-4968630.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/4968630/pexels-photo-4968630.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/4482900/pexels-photo-4482900.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Kasir, pencatatan penjualan, dan kendali stok terpadu.',
                'description' => 'RiskPOS Kasir & Stok dirancang untuk membantu pemilik usaha mencatat transaksi penjualan dengan cepat, memantau pergerakan stok secara otomatis, serta menyusun laporan harian maupun bulanan tanpa repot. Cocok untuk toko ritel, kafe, maupun usaha multi-cabang, lengkap dengan panduan penggunaan dan dukungan konsultasi awal melalui WhatsApp.',
                'price' => 'Tanya Harga',
                'original_price' => null,
                'sort_order' => 1,
            ],
            [
                'code' => 'PR-02',
                'name' => 'RiskAbsen Kehadiran',
                'badge' => null,
                'thumbnail' => 'https://images.pexels.com/photos/3184291/pexels-photo-3184291.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/3184291/pexels-photo-3184291.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/3182812/pexels-photo-3182812.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Kehadiran, jadwal shift, dan pengajuan izin karyawan.',
                'description' => 'RiskAbsen Kehadiran memudahkan tim HR dan pimpinan memantau jam masuk, pulang, jadwal shift, serta pengajuan cuti atau izin karyawan secara rapi dan transparan. Data kehadiran langsung terhubung ke rekap bulanan sehingga menghemat waktu administrasi tim Anda.',
                'price' => 'Rp 2.000.000',
                'original_price' => null,
                'sort_order' => 2,
            ],
            [
                'code' => 'PR-03',
                'name' => 'RiskMed Klinik',
                'badge' => 'TERBARU',
                'thumbnail' => 'https://images.pexels.com/photos/40568/medical-appointment-doctor-healthcare-40568.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/40568/medical-appointment-doctor-healthcare-40568.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/4173251/pexels-photo-4173251.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Antrean, rekam medis, dan stok farmasi klinik.',
                'description' => 'RiskMed Klinik adalah sistem informasi terpadu untuk klinik dan praktik dokter yang mencakup pendaftaran pasien, antrean poli, rekam medis elektronik, hingga pengelolaan stok obat farmasi. Tampilannya bersih dan mudah dioperasikan oleh staf administrasi maupun tenaga medis.',
                'price' => 'Rp 3.500.000',
                'original_price' => 'Rp 4.200.000',
                'sort_order' => 3,
            ],
            [
                'code' => 'PR-04',
                'name' => 'RiskStock Gudang',
                'badge' => 'TERBARU',
                'thumbnail' => 'https://images.pexels.com/photos/4481259/pexels-photo-4481259.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/4481259/pexels-photo-4481259.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/4483610/pexels-photo-4483610.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Kontrol inventori gudang, mutasi barang, dan pemasok.',
                'description' => 'RiskStock Gudang membantu tim logistik mengendalikan keluar-masuk barang, mutasi antar gudang, serta pencatatan data pemasok dengan akurat. Dilengkapi peringatan stok menipis agar operasional usaha tidak terhambat.',
                'price' => 'Rp 1.800.000',
                'original_price' => 'Rp 2.300.000',
                'sort_order' => 4,
            ],
            [
                'code' => 'PR-05',
                'name' => 'RiskDelivery Armada',
                'badge' => 'PRE-ORDER',
                'thumbnail' => 'https://images.pexels.com/photos/4391470/pexels-photo-4391470.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/4391470/pexels-photo-4391470.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/4393668/pexels-photo-4393668.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Armada pengantaran, status kiriman, dan setoran kurir.',
                'description' => 'RiskDelivery Armada mempermudah bisnis ekspedisi atau distribusi dalam menjadwalkan kurir, melacak status pengiriman barang, dan merekap setoran harian secara otomatis. Dapat diakses dengan nyaman dari komputer kantor maupun ponsel kurir.',
                'price' => 'Rp 4.000.000',
                'original_price' => 'Rp 4.800.000',
                'sort_order' => 5,
            ],
            [
                'code' => 'PR-06',
                'name' => 'RiskEdu Sekolah',
                'badge' => 'TERBARU',
                'thumbnail' => 'https://images.pexels.com/photos/5212345/pexels-photo-5212345.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/5212345/pexels-photo-5212345.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/5212339/pexels-photo-5212339.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Administrasi terpadu untuk sekolah dan lembaga pendidikan.',
                'description' => 'RiskEdu Sekolah menyatukan pengelolaan data siswa, guru, jadwal pelajaran, presensi, hingga administrasi persuratan sekolah dalam satu sistem yang rapi. Dapat disesuaikan dengan alur kerja dan kebutuhan masing-masing sekolah.',
                'price' => 'Rp 2.500.000',
                'original_price' => 'Rp 3.100.000',
                'sort_order' => 6,
            ],
        ];

        foreach ($products as $p) {
            $p['slug'] = Str::slug($p['name']);
            Product::updateOrCreate(['code' => $p['code']], $p);
        }

        $services = [
            [
                'name' => 'RiskPDF',
                'type' => 'Gratis',
                'tagline' => 'Kumpulan alat pengolahan PDF cepat langsung dari browser.',
                'action_label' => 'Coba Sekarang',
                'url' => '#',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'RiskBK',
                'type' => 'Berlangganan',
                'tagline' => 'Aplikasi Bimbingan Konseling sekolah untuk catatan dan laporan.',
                'action_label' => 'Coba Sekarang',
                'url' => null,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'RiskSmart',
                'type' => 'Berlangganan',
                'tagline' => 'Administrasi sekolah terpadu untuk data siswa dan persuratan.',
                'action_label' => 'Coba Sekarang',
                'url' => null,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'RiskQR',
                'type' => 'Gratis',
                'tagline' => 'Pembuat QR Code praktis untuk tautan, dokumen, dan identitas.',
                'action_label' => 'Coba Sekarang',
                'url' => '#',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($services as $s) {
            OnlineService::updateOrCreate(['name' => $s['name']], $s);
        }

        $orders = [
            [
                'code' => 'ORD-206',
                'client' => 'Kopi Senja',
                'product' => 'RiskPOS Kasir & Stok',
                'price' => 'Rp 1.800.000',
                'price_numeric' => 1800000,
                'status' => 'Baru',
                'ordered_at' => Carbon::create(2026, 12, 21, 10, 0, 0, 'Asia/Jakarta'),
            ],
            [
                'code' => 'ORD-205',
                'client' => 'SMP Harapan',
                'product' => 'RiskBK (Langganan)',
                'price' => 'Rp 1.200.000',
                'price_numeric' => 1200000,
                'status' => 'Baru',
                'ordered_at' => Carbon::create(2026, 12, 20, 14, 30, 0, 'Asia/Jakarta'),
            ],
            [
                'code' => 'ORD-204',
                'client' => 'Klinik Sehat Mandiri',
                'product' => 'RiskMed Klinik',
                'price' => 'Rp 3.500.000',
                'price_numeric' => 3500000,
                'status' => 'Proses',
                'ordered_at' => Carbon::create(2026, 12, 18, 9, 15, 0, 'Asia/Jakarta'),
            ],
            [
                'code' => 'ORD-203',
                'client' => 'CV Nusantara',
                'product' => 'RiskStock Gudang',
                'price' => 'Rp 1.800.000',
                'price_numeric' => 1800000,
                'status' => 'Selesai',
                'ordered_at' => Carbon::create(2026, 12, 16, 16, 0, 0, 'Asia/Jakarta'),
            ],
            [
                'code' => 'ORD-202',
                'client' => 'Logistik Cepat',
                'product' => 'RiskDelivery Armada',
                'price' => 'Rp 4.000.000',
                'price_numeric' => 4000000,
                'status' => 'Proses',
                'ordered_at' => Carbon::create(2026, 12, 14, 11, 45, 0, 'Asia/Jakarta'),
            ],
            [
                'code' => 'ORD-201',
                'client' => 'SMA Cendekia',
                'product' => 'RiskEdu Sekolah',
                'price' => 'Rp 3.500.000',
                'price_numeric' => 3500000,
                'status' => 'Selesai',
                'ordered_at' => Carbon::create(2026, 12, 10, 13, 20, 0, 'Asia/Jakarta'),
            ],
        ];

        foreach ($orders as $o) {
            Order::updateOrCreate(['code' => $o['code']], $o);
        }

        $reviews = [
            [
                'author_name' => 'Rina Kusuma',
                'author_role' => 'Pemilik Kopi Senja',
                'rating' => 5,
                'content' => 'Sejak memakai RiskPOS, laporan penjualan harian di 2 cabang kami selesai otomatis. Kasir baru pun langsung paham dalam hitungan menit.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'author_name' => 'Dedi Pratama',
                'author_role' => 'Koordinator BK, SMP Harapan',
                'rating' => 5,
                'content' => 'RiskBK sangat membantu guru BK mendokumentasikan catatan siswa dengan rapi dan aman. Dukungan timnya juga cepat saat kami butuh penyesuaian.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'author_name' => 'Hendra Wijaya',
                'author_role' => 'Manajer Logistik, CV Nusantara',
                'rating' => 5,
                'content' => 'Selisih stok gudang berkurang drastis setelah pindah ke RiskStock. Tampilannya bersih dan mudah diakses staf dari ponsel maupun komputer.',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($reviews as $r) {
            Review::updateOrCreate(['author_name' => $r['author_name']], $r);
        }

        $faqs = [
            [
                'question' => 'Apakah aplikasi di Katalog Produk bisa disesuaikan?',
                'answer' => 'Bisa. Setiap produk siap pakai seperti RiskPOS, RiskAbsen, atau RiskStock dapat disesuaikan alur kerja, tampilan laporan, hingga hak akses penggunanya sesuai kebutuhan tim Anda.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'question' => 'Apa bedanya Layanan Online Gratis dan Berlangganan?',
                'answer' => 'Layanan gratis seperti RiskPDF dan RiskQR dapat langsung dipakai di browser tanpa biaya. Layanan berlangganan seperti RiskBK dan RiskSmart mencakup penyimpanan data terkelola, pembaruan rutin, dan dukungan teknis.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'question' => 'Bagaimana alur pemesanan produk atau aplikasi kustom?',
                'answer' => 'Anda dapat memasukkan produk ke keranjang lalu menekan pesan, atau mengisi formulir Pesan & Konsultasi di atas. Tim kami akan mendiskusikan kebutuhan, estimasi waktu, dan penawaran harga melalui WhatsApp.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'question' => 'Apakah tersedia panduan dan bantuan setelah serah terima?',
                'answer' => 'Ya, setiap pemesanan dilengkapi panduan penggunaan dan dukungan konsultasi awal agar tim Anda dapat langsung mengoperasikan aplikasi dengan lancar.',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($faqs as $f) {
            Faq::updateOrCreate(['question' => $f['question']], $f);
        }

        $settings = [
            'brand_name' => 'Projekrisk',
            'whatsapp_number' => '6281234567890',
            'official_email' => 'admin@projekrisk.id',
            'accept_custom_orders' => '1',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $guides = [
            [
                'product_code' => 'PR-01',
                'slug' => 'panduan-memulai-riskpos-kasir-stok',
                'title' => 'Panduan Memulai RiskPOS Kasir & Stok',
                'summary' => 'Langkah awal mengatur daftar barang, harga jual, hak akses kasir, dan transaksi harian.',
                'content' => "1. Masuk ke halaman Admin RiskPOS menggunakan akun pemilik usaha.\n2. Tambahkan kategori dan data produk beserta harga jual serta stok awal pada menu Inventori.\n3. Buat akun kasir pada menu Pengguna agar setiap transaksi tercatat berdasarkan shift.\n4. Buka layar Kasir untuk memindai barcode atau memilih produk, lalu cetak struk pembayaran.\n5. Pantau rekap penjualan harian dan pergerakan stok secara otomatis di menu Laporan.",
                'sort_order' => 1,
            ],
            [
                'product_code' => 'PR-02',
                'slug' => 'panduan-shift-dan-izin-riskabsen',
                'title' => 'Panduan Pengaturan Shift & Izin RiskAbsen',
                'summary' => 'Cara mengatur jam kerja, jadwal shift tim, serta alur persetujuan izin dan cuti.',
                'content' => "1. Buka menu Pengaturan Jam Kerja untuk menentukan jam masuk, batas keterlambatan, dan jam pulang.\n2. Buat jadwal shift mingguan atau bulanan lalu tetapkan ke masing-masing karyawan.\n3. Karyawan dapat melakukan presensi masuk dan pulang langsung dari perangkat masing-masing.\n4. Pengajuan izin atau cuti dapat dikirim melalui aplikasi dan disetujui oleh atasan secara langsung.\n5. Ekspor rekap kehadiran bulanan untuk keperluan penggajian.",
                'sort_order' => 2,
            ],
            [
                'product_code' => 'PR-03',
                'slug' => 'panduan-antrean-dan-rekam-medis-riskmed',
                'title' => 'Panduan Antrean & Rekam Medis RiskMed Klinik',
                'summary' => 'Alur pendaftaran pasien, pemanggilan antrean poli, pencatatan rekam medis, dan resep farmasi.',
                'content' => "1. Petugas pendaftaran mencatat data pasien baru atau memilih pasien lama untuk mendapatkan nomor antrean poli.\n2. Dokter melihat daftar antrean aktif dan mengisi catatan pemeriksaan serta diagnosis pada rekam medis.\n3. Resep obat yang dibuat dokter otomatis diteruskan ke bagian farmasi.\n4. Bagian farmasi menyiapkan obat sekaligus mengurangi stok obat secara otomatis.\n5. Kasir menyelesaikan tagihan tindakan dan obat pasien dalam satu struk.",
                'sort_order' => 3,
            ],
            [
                'product_code' => 'PR-04',
                'slug' => 'panduan-mutasi-dan-opname-riskstock',
                'title' => 'Panduan Mutasi & Stok Opname RiskStock Gudang',
                'summary' => 'Cara mencatat barang masuk dari pemasok, mutasi antar gudang, dan stok opname berkala.',
                'content' => "1. Daftarkan gudang dan data pemasok pada menu Master Data.\n2. Catat penerimaan barang masuk beserta nomor referensi surat jalan.\n3. Gunakan fitur Mutasi Barang saat memindahkan stok antar lokasi gudang agar riwayat tetap rapi.\n4. Lakukan stok opname berkala untuk mencocokkan stok fisik dengan catatan sistem.\n5. Aktifkan batas minimum stok agar sistem memberi peringatan sebelum barang habis.",
                'sort_order' => 4,
            ],
        ];

        foreach ($guides as $g) {
            $prod = Product::query()->where('code', $g['product_code'])->first();
            if (!$prod) {
                continue;
            }
            Guide::updateOrCreate(
                ['slug' => $g['slug']],
                [
                    'product_id' => $prod->id,
                    'title' => $g['title'],
                    'summary' => $g['summary'],
                    'content' => $g['content'],
                    'is_active' => true,
                    'sort_order' => $g['sort_order'],
                ]
            );
        }

        $this->call(VpsProductSeeder::class);
    }
}
