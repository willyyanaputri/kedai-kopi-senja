<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\Ingredient;
use Illuminate\Support\Facades\Log;

class SupplierService
{
    public function syncPricesFromSupplier()
    {
        $url = env('SUPPLIER_API_URL') . '/harga-bahan';
        $apiKey = env('SUPPLIER_API_KEY');

        try {
            // Mengirim permintaan GET dengan header X-API-Key
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
            ])->timeout(5)->get($url);

            // Jika berhasil (Status 200)
            if ($response->successful()) {
                $result = $response->json();
                $updatedDate = $result['diperbarui'] ?? now()->toDateString();
                $items = $result['data'] ?? [];

                foreach ($items as $item) {
                    // Cocokkan berdasarkan nama atau kode bahan, lalu perbarui harga beli & tanggal
                    $ingredient = Ingredient::where('name', 'LIKE', '%' . $item['nama'] . '%')->first();

                    if ($ingredient) {
                        $ingredient->update([
                            'cost_price' => $item['harga_per_satuan'],
                            'last_price_update' => $updatedDate,
                        ]);
                    }
                }

                return [
                    'status' => 'success',
                    'message' => 'Harga bahan berhasil disinkronkan dari supplier.',
                    'date' => $updatedDate
                ];
            }

            // Jika mendapat respons 401 atau error lainnya, jalankan perilaku fallback
            return $this->fallbackResponse('Layanan supplier menolak akses (Unauthorized / API Key tidak valid).');

        } catch (\Exception $e) {
            // Jika timeout atau tidak terhubung, jalankan perilaku fallback (sistem tetap berjalan normal)
            Log::warning('Supplier API Error: ' . $e->getMessage());
            return $this->fallbackResponse('Layanan supplier tidak tersedia. Menggunakan harga lokal terakhir.');
        }
    }

    private function fallbackResponse(string $reason)
    {
        return [
            'status' => 'fallback',
            'message' => $reason,
            'data' => Ingredient::select('name', 'cost_price', 'last_price_update')->get()
        ];
    }
}