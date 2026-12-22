<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VpsProductSeeder extends Seeder
{
    public function run(): void
    {
        $vpsProducts = [
            [
                'code' => 'VPS-01',
                'name' => 'VPS Cloud Starter 2GB',
                'category' => 'Layanan VPS',
                'badge' => 'TERBARU',
                'thumbnail' => 'https://images.pexels.com/photos/325229/pexels-photo-325229.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/325229/pexels-photo-325229.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/1148820/pexels-photo-1148820.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => '2 vCPU, 2 GB RAM NVMe, 40 GB SSD untuk website dan aplikasi awal.',
                'description' => '<p>Paket <strong>VPS Cloud Starter 2GB</strong> cocok untuk website bisnis, landing page, maupun aplikasi web skala kecil dengan performa stabil. Sudah dilengkapi penyimpanan NVMe berkecepatan tinggi, proteksi DDoS dasar, serta akses root penuh.</p><ul><li>2 vCPU High Frequency &amp; 2 GB RAM</li><li>40 GB NVMe SSD Storage</li><li>Bandwidth Unmetered &amp; 1 IPv4 Publik</li><li>Gratis instalasi awal Nginx / Apache &amp; SSL Let\'s Encrypt</li></ul>',
                'devices' => 'Linux Ubuntu / Debian / AlmaLinux (SSH Root)',
                'scope' => 'Setup Awal Server, Firewall & SSL Gratis',
                'support' => 'Bantuan teknis via WhatsApp & Tiket',
                'price' => 'Rp 150.000',
                'original_price' => 'Rp 195.000',
                'duration_label' => '1 Bulan',
                'duration_days' => 30,
                'sort_order' => 7,
            ],
            [
                'code' => 'VPS-02',
                'name' => 'VPS Cloud Bisnis 4GB',
                'category' => 'Layanan VPS',
                'badge' => 'TERBARU',
                'thumbnail' => 'https://images.pexels.com/photos/1148820/pexels-photo-1148820.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/1148820/pexels-photo-1148820.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/2881229/pexels-photo-2881229.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => '4 vCPU, 4 GB RAM NVMe, 80 GB SSD untuk toko online dan sistem ERP.',
                'description' => '<p><strong>VPS Cloud Bisnis 4GB</strong> dirancang untuk aplikasi Laravel, toko online, API backend, dan sistem kasir multi-cabang dengan trafik menengah hingga tinggi. Performa CPU dan I/O NVMe menjaga respons aplikasi tetap cepat.</p><ul><li>4 vCPU High Frequency &amp; 4 GB RAM</li><li>80 GB NVMe SSD + Snapshot Mingguan</li><li>Dukungan Docker, PHP-FPM, Node.js, dan MySQL/PostgreSQL</li><li>Gratis konfigurasi domain, SSL, dan firewall UFW</li></ul>',
                'devices' => 'Web Panel (aaPanel / CyberPanel / SSH Root)',
                'scope' => 'Deploy Aplikasi, Database & Backup Mingguan',
                'support' => 'Prioritas WhatsApp 24/7',
                'price' => 'Rp 280.000',
                'original_price' => 'Rp 350.000',
                'duration_label' => '1 Tahun',
                'duration_days' => 365,
                'sort_order' => 8,
            ],
            [
                'code' => 'VPS-03',
                'name' => 'VPS Cloud Pro 8GB',
                'category' => 'Layanan VPS',
                'badge' => null,
                'thumbnail' => 'https://images.pexels.com/photos/2881229/pexels-photo-2881229.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/2881229/pexels-photo-2881229.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/325229/pexels-photo-325229.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => '6 vCPU, 8 GB RAM NVMe, 160 GB SSD untuk beban kerja tinggi dan database besar.',
                'description' => '<p>Paket <strong>VPS Cloud Pro 8GB</strong> ditujukan untuk perusahaan, aplikasi SaaS, maupun portal pendidikan dengan ribuan pengguna aktif harian. Dilengkapi resource dedicated yang lega serta monitoring uptime otomatis.</p><ul><li>6 vCPU &amp; 8 GB RAM Dedicated</li><li>160 GB Enterprise NVMe Storage</li><li>Backup Otomatis Harian &amp; Monitoring Resource</li><li>Optimasi Redis, Queue Worker, dan Tuning Database</li></ul>',
                'devices' => 'Full Root SSH, Docker & Panel Manajemen',
                'scope' => 'Managed Server, Tuning & Monitoring Uptime',
                'support' => 'Dedicated Engineer via WhatsApp',
                'price' => 'Rp 520.000',
                'original_price' => 'Rp 650.000',
                'duration_label' => '1 Tahun',
                'duration_days' => 365,
                'sort_order' => 9,
            ],
            [
                'code' => 'VPS-04',
                'name' => 'Jasa Setup & Optimasi VPS',
                'category' => 'Layanan VPS',
                'badge' => 'PRE-ORDER',
                'thumbnail' => 'https://images.pexels.com/photos/1181354/pexels-photo-1181354.jpeg?auto=compress&cs=tinysrgb&w=600',
                'preview' => [
                    'https://images.pexels.com/photos/1181354/pexels-photo-1181354.jpeg?auto=compress&cs=tinysrgb&w=1200',
                    'https://images.pexels.com/photos/325229/pexels-photo-325229.jpeg?auto=compress&cs=tinysrgb&w=1200',
                ],
                'tagline' => 'Instalasi server, hardening keamanan, SSL, dan deploy aplikasi siap pakai.',
                'description' => '<p>Sudah punya VPS sendiri tetapi belum sempat mengaturnya? <strong>Jasa Setup &amp; Optimasi VPS</strong> membantu menyiapkan server dari nol hingga aplikasi Laravel, WordPress, atau Node.js Anda berjalan aman dan kencang.</p><ul><li>Instalasi Web Server (Nginx/Apache), PHP, Node.js, dan MySQL</li><li>Keamanan SSH Key, Fail2Ban, dan Firewall</li><li>Konfigurasi SSL HTTPS otomatis &amp; Cronjob/Supervisor</li><li>Laporan konfigurasi lengkap setelah selesai</li></ul>',
                'devices' => 'Semua Provider VPS (AWS, DigitalOcean, Vultr, Biznet, dll)',
                'scope' => 'Instalasi, Hardening Keamanan & Deploy',
                'support' => 'Garansi Revisi & Panduan Pengelolaan 14 Hari',
                'price' => 'Rp 350.000',
                'original_price' => 'Rp 450.000',
                'sort_order' => 10,
            ],
        ];

        foreach ($vpsProducts as $item) {
            $item['slug'] = Str::slug($item['name']);
            Product::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
