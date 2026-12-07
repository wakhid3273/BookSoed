<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Kategori Buku
        $this->call(CategorySeeder::class);

        // 2. Buat Akun Dummy Admin (ERP Admin)
        User::firstOrCreate(
            ['email' => 'admin@booksoed.ac.id'],
            [
                'name' => 'Admin BookSoed',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'nim_nip' => '198501012010121001',
                'location' => null,
                'is_verified' => true,
            ]
        );

        // 2b. Buat Akun Dummy Operator JekSoed
        User::firstOrCreate(
            ['email' => 'jeksoed@booksoed.ac.id'],
            [
                'name' => 'Operator JekSoed',
                'password' => Hash::make('password'),
                'role' => User::ROLE_JEKSOED,
                'nim_nip' => 'JKS-001',
                'location' => null,
                'is_verified' => true,
            ]
        );

        // 3. Buat Akun Dummy Mahasiswa 1 (Seller: Haydar) — lokasi Fakultas Teknik (Blater)
        $seller = User::firstOrCreate(
            ['email' => 'haydar@mhs.unsoed.ac.id'],
            [
                'name' => 'Haydar',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STUDENT,
                'nim_nip' => 'H1A021001',
                'location' => 'FT',
                'is_verified' => true,
            ]
        );
        if (! $seller->location) {
            $seller->update(['location' => 'FT']);
        }

        // 4. Buat Akun Dummy Mahasiswa 2 (Buyer: Wakhid) — lokasi zona pusat (FMIPA)
        $buyer = User::firstOrCreate(
            ['email' => 'wakhid@mhs.unsoed.ac.id'],
            [
                'name' => 'Wakhid',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STUDENT,
                'nim_nip' => 'H1A021002',
                'location' => 'FMIPA',
                'is_verified' => true,
            ]
        );
        if (! $buyer->location) {
            $buyer->update(['location' => 'FMIPA']);
        }

        // 5. Seed 9 Contoh Buku di Kategori Buku Kuliah, Novel, dan Komik
        $kuliahCat = Category::where('name', 'Buku Kuliah')->first();
        $novelCat = Category::where('name', 'Novel')->first();
        $komikCat = Category::where('name', 'Komik')->first();

        $sampleBooks = [
            // Buku Kuliah (3 buku)
            [
                'user_id' => $seller->id,
                'category_id' => $kuliahCat?->id,
                'title' => 'Algoritma dan Pemrograman Python',
                'author' => 'Dr. Indah Unsoed',
                'isbn' => '978-602-1234-56-7',
                'condition' => 'LIKE_NEW',
                'price' => 45000,
                'description' => 'Buku perkuliahan Informatika semester 2, kondisi masih sangat mulus tanpa coretan.',
            ],
            [
                'user_id' => $seller->id,
                'category_id' => $kuliahCat?->id,
                'title' => 'Sistem Informasi Manajemen ERP',
                'author' => 'Prof. Jenderal Soedirman',
                'isbn' => '978-602-9876-54-3',
                'condition' => 'GOOD',
                'price' => 60000,
                'description' => 'Buku referensi lengkap modul ERP, SCM, dan CRM untuk mahasiswa Unsoed.',
            ],
            [
                'user_id' => $seller->id,
                'category_id' => $kuliahCat?->id,
                'title' => 'Kalkulus Lanjut Edisi 8',
                'author' => 'Dale Varberg',
                'isbn' => '978-979-033-937-8',
                'condition' => 'FAIR',
                'price' => 55000,
                'description' => 'Buku wajib mahasiswa teknik semester awal, ada catatan pensil tipis.',
            ],
            // Novel (3 buku)
            [
                'user_id' => $seller->id,
                'category_id' => $novelCat?->id,
                'title' => 'Laskar Pelangi',
                'author' => 'Andrea Hirata',
                'isbn' => '978-979-3062-79-2',
                'condition' => 'GOOD',
                'price' => 35000,
                'description' => 'Novel inspiratif bekas koleksi pribadi, kertas masih bersih.',
            ],
            [
                'user_id' => $seller->id,
                'category_id' => $novelCat?->id,
                'title' => 'Bumi Manusia',
                'author' => 'Pramoedya Ananta Toer',
                'isbn' => '978-979-9731-23-4',
                'condition' => 'LIKE_NEW',
                'price' => 65000,
                'description' => 'Tetralogi Buru jilid 1, sampul rapi dan terawat.',
            ],
            [
                'user_id' => $seller->id,
                'category_id' => $novelCat?->id,
                'title' => 'Laut Bercerita',
                'author' => 'Leila S. Chudori',
                'isbn' => '978-602-424-694-5',
                'condition' => 'LIKE_NEW',
                'price' => 58000,
                'description' => 'Novel fiksi sejarah, baru sekali baca di kos.',
            ],
            // Komik (3 buku)
            [
                'user_id' => $seller->id,
                'category_id' => $komikCat?->id,
                'title' => 'One Piece Vol. 100',
                'author' => 'Eiichiro Oda',
                'isbn' => '978-623-003-211-0',
                'condition' => 'NEW',
                'price' => 28000,
                'description' => 'Komik edisi kolektor, masih mulus seperti baru.',
            ],
            [
                'user_id' => $seller->id,
                'category_id' => $komikCat?->id,
                'title' => 'Detektif Conan Vol. 95',
                'author' => 'Aoyama Gosho',
                'isbn' => '978-602-048-901-2',
                'condition' => 'GOOD',
                'price' => 20000,
                'description' => 'Halaman lengkap, tidak ada lipatan.',
            ],
            [
                'user_id' => $seller->id,
                'category_id' => $komikCat?->id,
                'title' => 'Si Juki: Lika-Liku Anak Kos',
                'author' => 'Faza Meonk',
                'isbn' => '978-602-220-198-4',
                'condition' => 'GOOD',
                'price' => 25000,
                'description' => 'Komik humor kehidupan mahasiswa kos, cocok buat hiburan.',
            ],
        ];

        foreach ($sampleBooks as $bookData) {
            if (! $bookData['category_id']) {
                continue;
            }

            Book::firstOrCreate(
                ['title' => $bookData['title'], 'user_id' => $bookData['user_id']],
                [
                    'category_id' => $bookData['category_id'],
                    'author' => $bookData['author'],
                    'isbn' => $bookData['isbn'],
                    'condition' => $bookData['condition'],
                    'price' => $bookData['price'],
                    'status' => Book::STATUS_AVAILABLE,
                    'description' => $bookData['description'],
                ]
            );
        }
    }
}
