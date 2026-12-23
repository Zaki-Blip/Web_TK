<?php

namespace Database\Seeders;

use App\Models\AdmissionSetting;
use App\Models\Facility;
use App\Models\GalleryItem;
use App\Models\News;
use App\Models\Program;
use App\Models\SchoolProfile;
use App\Models\SiteSetting;
use Database\Seeders\Support\DummyImageGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Mengisi seluruh konten situs dengan data dummy yang konsisten.
 *
 * Jalankan setelah migrasi:
 *   php artisan db:seed --class=DummyDataSeeder
 *
 * Seeder ini mengganti isi tabel konten (program, fasilitas, galeri, berita)
 * dan memperbarui pengaturan tunggal. Akun admin yang sudah ada tidak diubah.
 */
class DummyDataSeeder extends Seeder
{
    private DummyImageGenerator $images;

    public function run(): void
    {
        $this->images = new DummyImageGenerator;
        $disk = Storage::disk(config('filesystems.uploads_disk', 'public'));

        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD diperlukan untuk membuat gambar dummy.');
        }

        foreach (['logo', 'programs', 'facilities', 'gallery', 'news'] as $folder) {
            $disk->makeDirectory($folder);
        }

        $this->clearExistingContent($disk);
        $this->seedSiteSettings($disk);
        $this->seedSchoolProfile();
        $this->seedAdmissionSettings();
        $this->seedPrograms($disk);
        $this->seedFacilities($disk);
        $this->seedGallery($disk);
        $this->seedNews($disk);
    }

    private function clearExistingContent($disk): void
    {
        foreach ([Program::class, Facility::class, GalleryItem::class, News::class] as $model) {
            foreach ($model::query()->pluck('image_path') as $path) {
                if (filled($path) && $disk->exists($path)) {
                    $disk->delete($path);
                }
            }
        }

        DB::table('programs')->truncate();
        DB::table('facilities')->truncate();
        DB::table('gallery_items')->truncate();
        DB::table('news')->truncate();
    }

    private function seedSiteSettings($disk): void
    {
        $settings = SiteSetting::current();

        if (filled($settings->logo_path) && $disk->exists($settings->logo_path)) {
            $disk->delete($settings->logo_path);
        }

        $logoPath = 'logo/tk-tunas-ceria.png';
        $disk->put($logoPath, $this->images->logo());

        $settings->update([
            'school_name' => 'TK Tunas Ceria',
            'logo_path' => $logoPath,
            'address' => 'Jl. Melati No. 24, Kelurahan Sukamaju, Kecamatan Cibeunying, Kota Bandung, Jawa Barat 40121',
            'phone' => '(022) 555-0124',
            'email' => 'info@tunascaria.test',
            'opening_hours' => 'Senin-Jumat, 07.30-14.00 WIB',
            'whatsapp_number' => '6281200001024',
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Bandung%2C+Jawa+Barat',
            'meta_title' => 'TK Tunas Ceria | Taman Kanak-Kanak di Bandung',
            'meta_description' => 'Profil, program, fasilitas, galeri, berita, dan informasi PPDB TK Tunas Ceria, taman kanak-kanak di Bandung.',
        ]);
    }

    private function seedSchoolProfile(): void
    {
        SchoolProfile::current()->update([
            'school_name' => 'TK Tunas Ceria',
            'history' => "TK Tunas Ceria berawal dari kegiatan belajar bersama sekelompok orang tua yang ingin menghadirkan ruang bermain dan belajar yang hangat untuk anak usia dini.\n\nDari kegiatan sederhana di lingkungan sekitar, sekolah tumbuh menjadi tempat belajar yang rutin mengadakan kegiatan literasi, seni, dan eksplorasi alam. Semangat yang dirawat sejak awal adalah belajar melalui pengalaman nyata, saling menghargai, dan bekerja sama dengan keluarga.\n\nHingga kini, TK Tunas Ceria terus mengembangkan kegiatan pembelajaran yang dekat dengan keseharian anak. Sekolah terbuka bagi keluarga yang ingin mendampingi anak mengenal dunia sekolah untuk pertama kalinya.",
            'vision' => 'Menjadi tempat belajar anak usia dini yang aman, hangat, dan menyenangkan, sehingga setiap anak berani mencoba, bertanya, dan tumbuh sesuai potensinya.',
            'mission' => "1. Menyediakan kegiatan belajar yang berpusat pada anak dan dekat dengan keseharian.\n2. Mengembangkan kemampuan bahasa, motorik, sosial, dan kemandirian melalui bermain.\n3. Membiasakan perilaku baik, kepedulian, dan cinta lingkungan.\n4. Menjalin komunikasi yang terbuka antara sekolah, anak, dan orang tua.",
            'description' => "TK Tunas Ceria adalah taman kanak-kanak yang mengutamakan pengalaman belajar yang menyenangkan. Kegiatan harian dirancang untuk mengajak anak mengenal huruf, angka, warna, bentuk, serta lingkungan sekitar melalui permainan, cerita, karya seni, dan gerak.\n\nGuru mendampingi anak dengan pendekatan yang lembut dan terarah. Setiap kegiatan memberi ruang bagi anak untuk mencoba, bertanya, dan bekerja sama dengan teman. Orang tua dilibatkan melalui komunikasi rutin dan kegiatan bersama agar perkembangan anak dapat dipantau dengan baik.",
        ]);
    }

    private function seedAdmissionSettings(): void
    {
        AdmissionSetting::current()->update([
            'title' => 'PPDB Tahun Ajaran 2027/2028',
            'description' => "Penerimaan peserta didik baru TK Tunas Ceria untuk tahun ajaran 2027/2028 dibuka dalam dua gelombang. Orang tua dapat mendaftarkan anak melalui formulir di sekolah atau menghubungi panitia melalui WhatsApp.\n\nKegiatan observasi dilakukan dalam suasana bermain agar anak nyaman. Calon peserta didik diharapkan didampingi orang tua selama proses pendaftaran dan daftar ulang.",
            'schedule' => "Gelombang 1: 4 Januari - 26 Februari 2027\nGelombang 2: 1 Maret - 30 April 2027\nPengumuman hasil: 7 Mei 2027\nDaftar ulang: 10 - 28 Mei 2027\nAwal kegiatan belajar: 12 Juli 2027",
            'requirements' => "1. Fotokopi akta kelahiran anak.\n2. Fotokopi kartu keluarga.\n3. Fotokopi kartu identitas orang tua.\n4. Pasfoto anak ukuran 3x4 sebanyak 2 lembar.\n5. Formulir pendaftaran yang sudah diisi lengkap.",
            'registration_steps' => "1. Ambil dan lengkapi formulir pendaftaran di sekolah atau melalui WhatsApp.\n2. Serahkan berkas persyaratan kepada panitia PPDB.\n3. Ikuti sesi observasi dan wawancara singkat bersama orang tua.\n4. Terima pengumuman dan lakukan daftar ulang sesuai jadwal.",
            'fee_information' => "Biaya pendaftaran: Rp150.000\nBiaya kegiatan bulanan: Rp350.000\nSeragam dan perlengkapan belajar: Rp750.000 (dibayar sekali saat daftar ulang)\n\nRincian biaya dapat berubah sesuai kebijakan sekolah pada tahun ajaran berjalan.",
            'whatsapp_number' => '6281200001024',
            'is_active' => true,
        ]);
    }

    private function seedPrograms($disk): void
    {
        $programs = [
            [
                'name' => 'Pembelajaran Dasar',
                'slug' => 'pembelajaran-dasar',
                'short_description' => 'Pengenalan huruf, angka, warna, dan bentuk melalui kegiatan bermain yang terarah.',
                'description' => "Program pembelajaran dasar membantu anak mengenal huruf, angka, warna, bentuk, dan konsep sederhana melalui kegiatan sehari-hari. Materi disampaikan dengan permainan, cerita, dan lembar kerja yang sesuai dengan usia anak.\n\nKegiatan dilakukan secara bertahap agar anak tidak merasa terbebani. Guru mengamati minat dan perkembangan setiap anak, lalu menyesuaikan pendampingan yang diberikan.",
                'image_path' => 'programs/pembelajaran-dasar.png',
                'icon' => 'pencil',
                'theme' => 'sun',
                'sort_order' => 1,
            ],
            [
                'name' => 'Kreativitas dan Seni',
                'slug' => 'kreativitas-dan-seni',
                'short_description' => 'Menggambar, mewarnai, bernyanyi, dan berkarya untuk menumbuhkan imajinasi anak.',
                'description' => "Program kreativitas dan seni memberi kesempatan kepada anak untuk mengekspresikan ide melalui gambar, warna, bentuk, lagu, dan karya sederhana. Anak diajak mencoba berbagai bahan serta alat dengan bimbingan guru.\n\nKegiatan seni juga menjadi sarana untuk melatih ketekunan, kesabaran, dan rasa bangga terhadap karya sendiri maupun karya teman.",
                'image_path' => 'programs/kreativitas-dan-seni.png',
                'icon' => 'palette',
                'theme' => 'sky',
                'sort_order' => 2,
            ],
            [
                'name' => 'Pengembangan Sosial dan Emosional',
                'slug' => 'pengembangan-sosial-dan-emosional',
                'short_description' => 'Belajar berbagi, bekerja sama, dan berkomunikasi dengan teman melalui permainan kelompok.',
                'description' => "Program pengembangan sosial dan emosional membantu anak mengenali perasaan diri, menghargai teman, dan terbiasa bekerja sama. Kegiatan dilakukan dalam kelompok kecil melalui permainan peran, cerita, dan proyek bersama.\n\nGuru mendampingi anak saat belajar bergantian, mendengarkan, dan menyelesaikan perbedaan pendapat dengan cara yang santun.",
                'image_path' => 'programs/sosial-emosional.png',
                'icon' => 'friends',
                'theme' => 'mint',
                'sort_order' => 3,
            ],
            [
                'name' => 'Pembiasaan Karakter dan Kemandirian',
                'slug' => 'pembiasaan-karakter-dan-kemandirian',
                'short_description' => 'Melatih kebiasaan baik, tanggung jawab, dan kemandirian dalam kegiatan sehari-hari.',
                'description' => "Kegiatan pembiasaan karakter mengajak anak menerapkan perilaku baik dalam keseharian, seperti merapikan mainan, mengantre, mengucapkan terima kasih, dan menjaga kebersihan.\n\nKemandirian dilatih melalui tugas sederhana yang sesuai usia, misalnya menyiapkan bekal, memakai sepatu, dan merawat barang pribadi dengan pendampingan guru.",
                'image_path' => 'programs/karakter-kemandirian.png',
                'icon' => 'star',
                'theme' => 'lavender',
                'sort_order' => 4,
            ],
            [
                'name' => 'Pengenalan Sains dan Alam',
                'slug' => 'pengenalan-sains-dan-alam',
                'short_description' => 'Mengamati tanaman, hewan, dan gejala alam sederhana melalui eksplorasi langsung.',
                'description' => "Program pengenalan sains dan alam mengajak anak mengamati lingkungan sekitar dengan rasa ingin tahu. Anak menanam sayur, merawat tanaman, mengamati hewan kecil, dan mencoba percobaan sederhana yang aman.\n\nKegiatan ini melatih kemampuan mengamati, bertanya, dan menceritakan kembali apa yang dilihat anak dengan bahasa sendiri.",
                'image_path' => 'programs/sains-dan-alam.png',
                'icon' => 'magnifier',
                'theme' => 'aqua',
                'sort_order' => 5,
            ],
            [
                'name' => 'Gerak dan Kesehatan',
                'slug' => 'gerak-dan-kesehatan',
                'short_description' => 'Senam, permainan gerak, dan kebiasaan hidup sehat untuk mendukung pertumbuhan anak.',
                'description' => "Program gerak dan kesehatan mendukung perkembangan motorik anak melalui senam pagi, permainan gerak, menari, dan aktivitas luar ruang yang menyenangkan.\n\nAnak juga diajak membiasakan cuci tangan, makan bekal sehat, dan menjaga kebersihan diri. Kegiatan dilakukan dengan memperhatikan keamanan serta kenyamanan setiap anak.",
                'image_path' => 'programs/gerak-dan-kesehatan.png',
                'icon' => 'ball',
                'theme' => 'peach',
                'sort_order' => 6,
            ],
        ];

        foreach ($programs as $index => $program) {
            $disk->put($program['image_path'], $this->images->card($program['icon'], $program['theme']));

            Program::query()->create([
                'name' => $program['name'],
                'slug' => $program['slug'],
                'short_description' => $program['short_description'],
                'description' => $program['description'],
                'image_path' => $program['image_path'],
                'sort_order' => $index + 1,
                'is_published' => true,
            ]);
        }
    }

    private function seedFacilities($disk): void
    {
        $facilities = [
            [
                'name' => 'Ruang Kelas Nyaman',
                'slug' => 'ruang-kelas-nyaman',
                'description' => 'Ruang kelas ditata dengan pencahayaan dan sirkulasi udara yang cukup. Meja, kursi, dan area karpet disiapkan untuk kegiatan belajar kelompok maupun individu.',
                'image_path' => 'facilities/ruang-kelas.png',
                'icon' => 'blocks',
                'theme' => 'sky',
            ],
            [
                'name' => 'Area Bermain Outdoor',
                'slug' => 'area-bermain-outdoor',
                'description' => 'Area bermain luar ruang dilengkapi perosotan dan ruang gerak untuk permainan yang aman. Permukaan area dijaga tetap bersih dan nyaman digunakan anak.',
                'image_path' => 'facilities/area-bermain.png',
                'icon' => 'slide',
                'theme' => 'mint',
            ],
            [
                'name' => 'Pojok Baca dan Perpustakaan',
                'slug' => 'pojok-baca-dan-perpustakaan',
                'description' => 'Pojok baca menyediakan buku cerita bergambar, majalah anak, dan alas duduk yang nyaman. Anak dapat membaca bersama guru atau memilih buku untuk dibaca sendiri.',
                'image_path' => 'facilities/pojok-baca.png',
                'icon' => 'book',
                'theme' => 'sun',
            ],
            [
                'name' => 'Alat Permainan Edukatif',
                'slug' => 'alat-permainan-edukatif',
                'description' => 'Alat permainan edukatif seperti balok, puzzle, kartu huruf, dan kartu angka membantu anak belajar melalui eksplorasi. Alat disimpan rapi dan dipakai secara bergantian.',
                'image_path' => 'facilities/alat-permainan-edukatif.png',
                'icon' => 'star',
                'theme' => 'sun',
            ],
            [
                'name' => 'Ruang Seni dan Kreativitas',
                'slug' => 'ruang-seni-dan-kreativitas',
                'description' => 'Ruang seni menyediakan kertas, krayon, cat air, dan bahan bekas yang aman untuk berkarya. Anak bebas mencoba teknik menggambar, melukis, dan membuat kolase.',
                'image_path' => 'facilities/ruang-seni.png',
                'icon' => 'palette',
                'theme' => 'peach',
            ],
            [
                'name' => 'Sarana Kebersihan',
                'slug' => 'sarana-kebersihan',
                'description' => 'Sarana cuci tangan dan kamar mandi anak tersedia dengan sabun dan air bersih. Anak dibiasakan mencuci tangan sebelum makan, setelah bermain, dan setelah menggunakan toilet.',
                'image_path' => 'facilities/sarana-kebersihan.png',
                'icon' => 'bubbles',
                'theme' => 'aqua',
            ],
        ];

        foreach ($facilities as $index => $facility) {
            $disk->put($facility['image_path'], $this->images->card($facility['icon'], $facility['theme']));

            Facility::query()->create([
                'name' => $facility['name'],
                'slug' => $facility['slug'],
                'description' => $facility['description'],
                'image_path' => $facility['image_path'],
                'sort_order' => $index + 1,
                'is_published' => true,
            ]);
        }
    }

    private function seedGallery($disk): void
    {
        $items = [
            [
                'title' => 'Belajar Sambil Bermain',
                'caption' => 'Anak-anak mengenal huruf dan angka melalui permainan kartu yang dibimbing guru.',
                'category' => 'Kegiatan Kelas',
                'image_path' => 'gallery/belajar-sambil-bermain.png',
                'icon' => 'pencil',
                'theme' => 'peach',
            ],
            [
                'title' => 'Menyusun Balok',
                'caption' => 'Kegiatan menyusun balok melatih ketelitian, imajinasi, dan kerja sama antaranak.',
                'category' => 'Kegiatan Kelas',
                'image_path' => 'gallery/menyusun-balok.png',
                'icon' => 'blocks',
                'theme' => 'peach',
            ],
            [
                'title' => 'Melukis dan Mewarnai',
                'caption' => 'Anak bebas memilih warna dan menuangkan idenya di atas kertas gambar.',
                'category' => 'Kreativitas',
                'image_path' => 'gallery/melukis-dan-mewarnai.png',
                'icon' => 'palette',
                'theme' => 'lavender',
            ],
            [
                'title' => 'Bermain di Area Outdoor',
                'caption' => 'Waktu bermain di luar ruang menjadi kesempatan anak bergerak dan bersenang-senang.',
                'category' => 'Bermain',
                'image_path' => 'gallery/bermain-outdoor.png',
                'icon' => 'slide',
                'theme' => 'sky',
            ],
            [
                'title' => 'Membaca Bersama',
                'caption' => 'Guru mendampingi anak membaca cerita bergambar dan saling bertukar cerita.',
                'category' => 'Literasi',
                'image_path' => 'gallery/membaca-bersama.png',
                'icon' => 'book',
                'theme' => 'mint',
            ],
            [
                'title' => 'Menanam Sayur di Kebun Kecil',
                'caption' => 'Anak belajar merawat tanaman, menyiram, dan mengamati pertumbuhan daun.',
                'category' => 'Lingkungan',
                'image_path' => 'gallery/menanam-sayur.png',
                'icon' => 'sprout',
                'theme' => 'mint',
            ],
            [
                'title' => 'Senam Pagi Ceria',
                'caption' => 'Senam pagi dilakukan bersama untuk menjaga kebugaran dan semangat anak.',
                'category' => 'Kesehatan',
                'image_path' => 'gallery/senam-pagi.png',
                'icon' => 'ball',
                'theme' => 'lavender',
            ],
            [
                'title' => 'Praktik Cuci Tangan',
                'caption' => 'Anak mempraktikkan langkah mencuci tangan dengan sabun dan air mengalir.',
                'category' => 'Kebiasaan Sehat',
                'image_path' => 'gallery/praktik-cuci-tangan.png',
                'icon' => 'bubbles',
                'theme' => 'sky',
            ],
            [
                'title' => 'Bermain Musik Sederhana',
                'caption' => 'Anak mengenal irama dan bunyi melalui alat musik sederhana yang dimainkan bersama.',
                'category' => 'Kreativitas',
                'image_path' => 'gallery/bermain-musik.png',
                'icon' => 'note',
                'theme' => 'lavender',
            ],
            [
                'title' => 'Peringatan Hari Anak',
                'caption' => 'Kegiatan bersama diisi permainan, cerita, dan panggung kecil untuk menampilkan karya anak.',
                'category' => 'Kebersamaan',
                'image_path' => 'gallery/hari-anak.png',
                'icon' => 'friends',
                'theme' => 'peach',
            ],
            [
                'title' => 'Mengenal Hewan di Sekitar',
                'caption' => 'Anak mengamati bentuk, suara, dan kebiasaan hewan kecil yang ada di lingkungan sekolah.',
                'category' => 'Sains',
                'image_path' => 'gallery/mengenal-hewan.png',
                'icon' => 'paw',
                'theme' => 'sun',
            ],
            [
                'title' => 'Makan Bersama Bekal Sehat',
                'caption' => 'Anak membawa bekal sehat dan makan bersama sambil belajar berbagi serta menjaga kebersihan.',
                'category' => 'Kebiasaan Sehat',
                'image_path' => 'gallery/makan-bersama.png',
                'icon' => 'apple',
                'theme' => 'sky',
            ],
        ];

        foreach ($items as $index => $item) {
            $disk->put($item['image_path'], $this->images->card($item['icon'], $item['theme']));

            GalleryItem::query()->create([
                'title' => $item['title'],
                'caption' => $item['caption'],
                'image_path' => $item['image_path'],
                'category' => $item['category'],
                'sort_order' => $index + 1,
                'is_published' => true,
            ]);
        }
    }

    private function seedNews($disk): void
    {
        $items = [
            [
                'title' => 'Pendaftaran PPDB Tahun Ajaran 2027/2028 Dibuka',
                'slug' => 'pendaftaran-ppdb-2027-2028-dibuka',
                'excerpt' => 'Pendaftaran peserta didik baru dibuka dalam dua gelombang. Orang tua dapat memperoleh informasi jadwal dan persyaratan melalui halaman PPDB.',
                'body' => "TK Tunas Ceria membuka pendaftaran peserta didik baru untuk tahun ajaran 2027/2028. Pendaftaran diselenggarakan dalam dua gelombang agar keluarga memiliki cukup waktu menyiapkan berkas dan mengenal lingkungan sekolah.\n\nOrang tua dapat melihat jadwal, persyaratan, alur pendaftaran, dan informasi biaya pada halaman PPDB di situs ini. Panitia juga dapat dihubungi melalui WhatsApp pada jam operasional sekolah untuk pertanyaan seputar pendaftaran.\n\nKegiatan observasi dirancang dalam suasana bermain. Calon peserta didik datang bersama orang tua dan didampingi guru agar merasa nyaman selama proses pengenalan.",
                'image_path' => 'news/ppdb-dibuka.png',
                'icon' => 'megaphone',
                'theme' => 'mint',
                'days_ago' => 3,
            ],
            [
                'title' => 'Pekan Kreativitas Anak di TK Tunas Ceria',
                'slug' => 'pekan-kreativitas-anak',
                'excerpt' => 'Anak-anak menampilkan karya gambar, kolase, dan kerajinan sederhana yang dibuat selama pekan kreativitas.',
                'body' => "Pekan kreativitas menjadi ajang bagi anak untuk mencoba berbagai kegiatan seni bersama teman. Setiap kelas menyiapkan karya gambar, kolase, dan kerajinan sederhana dari bahan yang aman digunakan.\n\nGuru mendampingi anak memilih warna, menyusun bentuk, dan menceritakan gagasan di balik karyanya. Karya yang terkumpul dipajang di area sekolah agar dapat dilihat oleh teman dan orang tua.\n\nKegiatan ini tidak menilai hasil akhir, melainkan menghargai proses anak mencoba, mengamati, dan mengekspresikan ide dengan caranya sendiri.",
                'image_path' => 'news/pekan-kreativitas.png',
                'icon' => 'palette',
                'theme' => 'mint',
                'days_ago' => 10,
            ],
            [
                'title' => 'Membiasakan Cuci Tangan dan Makan Sehat',
                'slug' => 'membiasakan-cuci-tangan-dan-makan-sehat',
                'excerpt' => 'Anak-anak belajar mencuci tangan dengan benar dan membiasakan bekal sehat saat makan bersama.',
                'body' => "Kebiasaan sehat dimulai dari langkah kecil yang dilakukan setiap hari. Di sekolah, anak-anak diajak mempraktikkan cara mencuci tangan dengan sabun dan air mengalir sebelum makan, setelah bermain, dan setelah menggunakan toilet.\n\nPada kegiatan makan bersama, anak membawa bekal yang disiapkan keluarga. Guru mendampingi anak mengenal jenis makanan, menikmati makan tanpa terburu-buru, dan merapikan tempat makan setelah selesai.\n\nPembiasaan ini dilakukan secara rutin dengan contoh langsung dari guru. Orang tua dapat ikut mendukung dengan menyiapkan bekal sehat dan mengingatkan kebiasaan baik di rumah.",
                'image_path' => 'news/cuci-tangan-makan-sehat.png',
                'icon' => 'apple',
                'theme' => 'aqua',
                'days_ago' => 18,
            ],
            [
                'title' => 'Belajar Mengenal Tanaman di Kebun Sekolah',
                'slug' => 'belajar-mengenal-tanaman-di-kebun-sekolah',
                'excerpt' => 'Anak-anak menanam sayur, menyiram tanaman, dan mengamati pertumbuhan daun di kebun sekolah.',
                'body' => "Kebun sekolah menjadi ruang belajar yang dekat dengan keseharian anak. Anak-anak diajak mengenal jenis tanaman, menyiapkan tanah, menanam benih, dan menyiram tanaman secara bergiliran.\n\nSetiap kelompok mengamati perubahan yang terjadi pada tanamannya. Anak diminta menceritakan apa yang mereka lihat, mulai dari munculnya tunas hingga daun yang semakin lebar.\n\nMelalui kegiatan ini, anak belajar bersabar, bertanggung jawab merawat makhluk hidup, dan menghargai lingkungan sekitar.",
                'image_path' => 'news/kebun-sekolah.png',
                'icon' => 'sprout',
                'theme' => 'sun',
                'days_ago' => 27,
            ],
            [
                'title' => 'Membaca Bersama di Pojok Buku',
                'slug' => 'membaca-bersama-di-pojok-buku',
                'excerpt' => 'Pojok baca menjadi tempat favorit anak untuk mendengarkan cerita dan memilih buku bergambar.',
                'body' => "Pojok baca sekolah menyediakan buku cerita bergambar yang dapat dipilih anak sesuai minatnya. Guru membaca bersama dengan suara yang jelas, lalu mengajak anak menceritakan kembali bagian cerita yang mereka ingat.\n\nSelain kegiatan bersama, anak juga diberi waktu untuk melihat buku sendiri atau bergantian membaca dengan teman. Buku diletakkan di rak yang mudah dijangkau dan ditata dengan rapi setelah digunakan.\n\nKegiatan membaca rutin ini bertujuan menumbuhkan rasa senang terhadap buku sejak dini, bukan sekadar kemampuan membaca huruf.",
                'image_path' => 'news/membaca-bersama.png',
                'icon' => 'book',
                'theme' => 'peach',
                'days_ago' => 39,
            ],
            [
                'title' => 'Senam Pagi dan Permainan Tradisional',
                'slug' => 'senam-pagi-dan-permainan-tradisional',
                'excerpt' => 'Anak-anak bergerak bersama melalui senam pagi dan permainan tradisional yang menyenangkan.',
                'body' => "Kegiatan pagi diawali dengan senam bersama di area bermain luar ruang. Anak mengikuti gerakan sederhana yang membangun semangat dan melatih koordinasi tubuh.\n\nSetelah senam, anak diajak mengenal permainan tradisional yang dapat dimainkan bersama teman. Guru membagi kelompok, menjelaskan aturan secara sederhana, dan mendampingi anak selama permainan berlangsung.\n\nKegiatan gerak ini memberikan kesempatan anak untuk melatih keseimbangan, kerja sama, dan sikap sportif dalam suasana yang ceria.",
                'image_path' => 'news/senam-pagi.png',
                'icon' => 'ball',
                'theme' => 'sky',
                'days_ago' => 52,
            ],
        ];

        foreach ($items as $item) {
            $disk->put($item['image_path'], $this->images->card($item['icon'], $item['theme']));

            News::query()->create([
                'title' => $item['title'],
                'slug' => $item['slug'],
                'excerpt' => $item['excerpt'],
                'body' => $item['body'],
                'image_path' => $item['image_path'],
                'published_at' => now()->subDays($item['days_ago'])->setTime(8, 30),
                'status' => News::STATUS_PUBLISHED,
            ]);
        }
    }
}
