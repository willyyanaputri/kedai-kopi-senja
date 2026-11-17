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
        DB::transaction(function () {
            
            // 1. IMPOR BAHAN (bahan.csv)
            $bahanPath = database_path('csv/bahan.csv');
            if (File::exists($bahanPath)) {
                $rows = $this->readCsv($bahanPath);

                foreach ($rows as $row) {
                    $name = trim($row['nama_bahan'] ?? $row['name'] ?? '');
                    $rawUnit = strtolower(trim($row['satuan'] ?? $row['unit'] ?? ''));
                    $stock = floatval($row['stok_awal'] ?? $row['stok'] ?? $row['stock'] ?? 0);
                    $costPrice = floatval($row['harga_per_satuan'] ?? $row['harga'] ?? $row['cost_price'] ?? 0);

                    if (empty($name)) continue;

                    $unit = $rawUnit;
                    if ($rawUnit === 'kg') {
                        $unit = 'g';
                        $stock = $stock * 1000;
                        $costPrice = $costPrice / 1000;
                    } elseif ($rawUnit === 'liter' || $rawUnit === 'l') {
                        $unit = 'ml';
                        $stock = $stock * 1000;
                        $costPrice = $costPrice / 1000;
                    }

                    Ingredient::updateOrCreate(
                        ['name' => $name],
                        [
                            'unit' => $unit,
                            'stock' => $stock,
                            'minimum_stock' => 0,
                            'cost_price' => $costPrice,
                            'last_price_update' => now(),
                        ]
                    );
                }
            }

            // 2. IMPOR MENU (menu.csv)
            // Kita simpan mapping kode_menu (misal: MNU-001) ke ID menu di database
            $menuCodeMap = [];
            $menuPath = database_path('csv/menu.csv');
            if (File::exists($menuPath)) {
                $rows = $this->readCsv($menuPath);

                foreach ($rows as $index => $row) {
                    $code = trim($row['kode'] ?? $row['code'] ?? 'MNU-'.($index+1));
                    $menuName = trim($row['nama_menu'] ?? $row['name'] ?? '');
                    $category = trim($row['kategori'] ?? $row['category'] ?? 'Umum');
                    $price = floatval($row['harga_jual'] ?? $row['price'] ?? 0);

                    if (empty($menuName)) continue;

                    $menu = Menu::updateOrCreate(
                        ['name' => $menuName],
                        [
                            'category' => $category,
                            'price' => $price,
                            'is_active' => true,
                        ]
                    );

                    // Petakan kode menu (misal MNU-001) ke ID database menu tersebut
                    $menuCodeMap[strtoupper($code)] = $menu->id;
                    // Jaga-jaga jika di resep langsung mencantumkan nomor urut ID atau nama menu
                    $menuCodeMap[strtoupper($menuName)] = $menu->id;
                }
            }

            // 3. IMPOR RESEP (resep.csv dengan format: kode_menu,nama_bahan,takaran,satuan)
            $resepPath = database_path('csv/resep.csv');
            if (File::exists($resepPath)) {
                $rows = $this->readCsv($resepPath);
                $allIngredients = Ingredient::all();

                foreach ($rows as $row) {
                    // Sesuai informasi Anda: kode_menu, nama_bahan, takaran, satuan
                    $menuCodeOrName = trim($row['kode_menu'] ?? $row['kode'] ?? $row[0] ?? '');
                    $rawIngredientName = trim($row['nama_bahan'] ?? $row['bahan'] ?? $row[1] ?? '');
                    $amount = floatval($row['takaran'] ?? $row['amount'] ?? $row[2] ?? 0);

                    if (empty($menuCodeOrName) || empty($rawIngredientName)) continue;

                    // Cari ID menu berdasarkan mapping kode menu atau nama menu
                    $menuId = $menuCodeMap[strtoupper($menuCodeOrName)] ?? null;
                    
                    if (!$menuId) {
                        // Coba cari langsung ke database jika belum terpetakan
                        $menu = Menu::where('id', $menuCodeOrName)
                            ->orWhere('name', 'LIKE', "%{$menuCodeOrName}%")
                            ->first();
                        $menuId = $menu?->id;
                    }

                    if (!$menuId) continue;

                    // Cocokkan bahan baku (termasuk penanganan typo)
                    $matchedIngredient = $this->resolveIngredientTypo($rawIngredientName, $allIngredients);

                    if ($matchedIngredient) {
                        Recipe::updateOrCreate(
                            [
                                'menu_id' => $menuId,
                                'ingredient_id' => $matchedIngredient->id,
                            ],
                            ['amount' => $amount]
                        );
                    }
                }
            }
        });
    }

    /**
     * Helper pembaca CSV yang mendeteksi delimiter otomatis (koma / titik koma)
     */
    private function readCsv(string $path): array
    {
        $data = [];
        if (($handle = fopen($path, 'r')) !== FALSE) {
            $firstLine = fgets($handle);
            rewind($handle);

            $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

            $rawHeader = fgetcsv($handle, 1000, $delimiter); 
            if ($rawHeader) {
                $header = array_map(fn($h) => trim(strtolower(preg_replace('/[\x{200b}-\x{200d}\x{feff}]/u', '', $h))), $rawHeader);
                
                while (($row = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    if (!empty(array_filter($row))) {
                        $cleanedRow = array_map('trim', $row);
                        // Gabungkan bentuk asosiatif (berdasarkan header) dan indeks numerik
                        $combined = $cleanedRow;
                        if (count($header) === count($cleanedRow)) {
                            $assoc = array_combine($header, $cleanedRow);
                            $combined = array_merge($combined, $assoc);
                        }
                        $data[] = $combined;
                    }
                }
            }
            fclose($handle);
        }
        return $data;
    }

    private function resolveIngredientTypo(string $rawName, Collection $validIngredients): ?Ingredient
    {
        $rawLower = strtolower(trim($rawName));

        foreach ($validIngredients as $ing) {
            if (strtolower(trim($ing->name)) === $rawLower) {
                return $ing;
            }
        }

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
                if (strtolower(trim($ing->name)) === strtolower($typoMapping[$rawLower])) {
                    return $ing;
                }
            }
        }

        $bestMatch = null;
        $highestSimilarity = 0;

        foreach ($validIngredients as $ing) {
            similar_text($rawLower, strtolower(trim($ing->name)), $percent);
            if ($percent > $highestSimilarity && $percent >= 70) {
                $highestSimilarity = $percent;
                $bestMatch = $ing;
            }
        }

        return $bestMatch;
    }
}