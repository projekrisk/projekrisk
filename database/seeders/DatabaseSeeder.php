<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@projekrisk.com'],
            [
                'name' => 'Admin Projekrisk',
                'role' => 'admin',
                'password' => Hash::make('admin123'),
            ]
        )->forceFill(['email_verified_at' => now()])->save();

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
    }
}
