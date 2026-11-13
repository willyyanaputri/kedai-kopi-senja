<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // Laporan Jam Ramai: Jumlah pesanan per jam
    public function peakHoursReport()
    {
        // Mengelompokkan pesanan berdasarkan jam (00 sampai 23)
        $peakHours = Order::select(
                DB::raw('HOUR(created_at) as order_hour'),
                DB::raw('COUNT(id) as total_orders'),
                DB::raw('SUM(total_amount) as total_revenue')
            )
            ->groupBy('order_hour')
            ->orderBy('order_hour', 'asc')
            ->get();

        // Format data agar mudah dibaca di view dashboard Manajer (00:00 - 23:00)
        $formattedReport = collect(range(0, 23))->map(function ($hour) use ($peakHours) {
            $found = $peakHours->firstWhere('order_hour', $hour);
            return [
                'hour_label' => sprintf('%02d:00 - %02d:59', $hour, $hour),
                'total_orders' => $found ? $found->total_orders : 0,
                'total_revenue' => $found ? $found->total_revenue : 0,
            ];
        });

        return response()->json([
            'message' => 'Laporan jam ramai berhasil dimuat.',
            'data' => $formattedReport
        ]);
    }
}