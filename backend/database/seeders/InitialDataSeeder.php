<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Collection;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Recipe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        // Gunakan transaksi database agar proses impor aman (atomik)
        DB::transaction(function () {
            
            // 1. IMPOR DAN NORMALISASI BAHAN (ingredients.csv)
            $bahanPath = database_path('csv/bahan.csv');
            if (File::exists($bahanPath)) {
                $rows = $this->readCsv($bahanPath);

                foreach ($rows as $row) {
                    // Ambil data dari kolom CSV (sesuaikan nama kolom dengan file dari klien)
                    $name = trim($row['nama_bahan'] ?? $row['name'] ?? '');
                    $rawUnit = strtolower(trim($row['satuan'] ?? $row['unit'] ?? ''));
                    $stock = floatval($row['stok'] ?? $row['stock'] ?? 0);
                    $costPrice = floatval($row['harga'] ?? $row['cost_price'] ?? 0);

                    // Normalisasi Satuan dan Konversi Nilai (Aturan Butir 10)
                    $unit = $rawUnit;
                    if ($rawUnit === 'kg') {
                        $unit = 'g';
                        $stock = $stock * 1000;          // Konversi kilogram ke gram
                        $costPrice = $costPrice / 1000;   // Harga per kg diubah jadi harga per gram
                    } elseif ($rawUnit === 'liter' || $rawUnit === 'l') {
                        $unit = 'ml';
                        $stock = $stock * 1000;          // Konversi liter ke mililiter
                        $costPrice = $costPrice / 1000;   // Harga per liter diubah jadi harga per ml
                    }
                    // Jika satuannya sudah 'g', 'ml', atau 'pcs', dibiarkan apa adanya

                    // Simpan ke database dengan batas minimum awal = 0 (sesuai aturan soal)
                    Ingredient::updateOrCreate(
                        ['name' => $name],
                        [
                            'unit' => $unit,
                            'stock' => $stock,
                            'minimum_stock' => 0, // Batas minimum awal 0
                            'cost_price' => $costPrice,
                            'last_price_update' => now(),
                        ]
                    );
                }
            }

            // 2. IMPOR MENU (menus.csv)
            $menuPath = database_path('csv/menu.csv');
            if (File::exists($menuPath)) {
                $rows = $this->readCsv($menuPath);

                foreach ($rows as $row) {
                    Menu::updateOrCreate(
                        ['name' => trim($row['nama_menu'] ?? $row['name'] ?? '')],
                        [
                            'category' => trim($row['kategori'] ?? $row['category'] ?? 'Umum'),
                            'price' => floatval($row['harga_jual'] ?? $row['price'] ?? 0),
                            'is_active' => true,
                        ]
                    );
                }
            }

            // 3. IMPOR RESEP & PENANGANAN TYPO (resep.csv)
            $resepPath = database_path('csv/resep.csv');
            if (File::exists($resepPath)) {
                $rows = $this->readCsv($resepPath);
                $allIngredients = Ingredient::all(); // Ambil seluruh bahan yang sudah diimpor

                foreach ($rows as $row) {
                    $menuName = trim($row['nama_menu'] ?? $row['menu_name'] ?? '');
                    $rawIngredientName = trim($row['nama_bahan'] ?? $row['ingredient_name'] ?? '');
                    $amount = floatval($row['takaran'] ?? $row['amount'] ?? 0);

                    $menu = Menu::where('name', $menuName)->first();
                    if (!$menu) continue; // Jika menu tidak ditemukan, lewati

                    // Logika Pencocokan Bahan & Penanganan Typo
                    $matchedIngredient = $this->resolveIngredientTypo($rawIngredientName, $allIngredients);

                    if ($matchedIngredient) {
                        // Jika bahan dikenal (atau berhasil dicocokkan dari typo), masukkan ke resep
                        Recipe::updateOrCreate(
                            [
                                'menu_id' => $menu->id,
                                'ingredient_id' => $matchedIngredient->id,
                            ],
                            ['amount' => $amount]
                        );
                    }
                    // Aturan Soal: Bahan yang sama sekali tidak terdaftar dan tidak bisa dicocokkan, tidak diimpor.
                }
            }
        });
    }

    /**
     * Helper untuk membaca file CSV menjadi array asosiatif
     */
    private function readCsv(string $path): array
    {
        $data = [];
        if (($handle = fopen($path, 'r')) !== FALSE) {
            $header = fgetcsv($handle, 1000, ','); // Ambil baris pertama sebagai header
            while (($row = fgetcsv($handle, 1000, ',')) !== FALSE) {
                if (count($header) === count($row)) {
                    $data[] = array_combine($header, $row);
                }
            }
            fclose($handle);
        }
        return $data;
    }

    /**
     * Helper untuk mencocokkan nama bahan yang salah ketik (typo) ke bahan yang valid
     *
     * @param Collection<int, Ingredient> $validIngredients
     */
    private function resolveIngredientTypo(string $rawName, Collection $validIngredients): ?Ingredient
    {
        $rawLower = strtolower(trim($rawName));

        // 1. Cek kecocokan persis (exact match)
        foreach ($validIngredients as $ing) {
            if (strtolower($ing->name) === $rawLower) {
                return $ing;
            }
        }

        // 2. Kamus Pemetaan Manual untuk Typo yang Sering Terjadi (Mapping Kasus Khusus)
        $typoMapping = [
            'susu uht' => 'Susu UHT',
            'susu' => 'Susu UHT',
            'biji kopi' => 'Biji Kopi',
            'kopi' => 'Biji Kopi',
            'gula pasir' => 'Gula Pasir',
            'gula' => 'Gula Pasir',
        ];

        if (array_key_exists($rawLower, $typoMapping)) {
            foreach ($validIngredients as $ing) {
                if (strtolower($ing->name) === strtolower($typoMapping[$rawLower])) {
                    return $ing;
                }
            }
        }

        // 3. Pencocokan Menggunakan Algoritma Kemiripan Teks (Similar Text / Levenshtein)
        $bestMatch = null;
        $highestSimilarity = 0;

        foreach ($validIngredients as $ing) {
            similar_text($rawLower, strtolower($ing->name), $percent);
            if ($percent > $highestSimilarity && $percent >= 80) { // Toleransi kemiripan minimal 80%
                $highestSimilarity = $percent;
                $bestMatch = $ing;
            }
        }

        return $bestMatch; // Mengembalikan bahan yang paling mirip, atau null jika tidak dikenal
    }
}