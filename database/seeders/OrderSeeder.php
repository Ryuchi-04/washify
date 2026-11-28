<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    private const FLOW = ['pending', 'received', 'washing', 'ironing', 'ready', 'completed'];

    private const DESCRIPTIONS = [
        'pending'   => 'Pesanan dibuat, menunggu konfirmasi.',
        'received'  => 'Cucian diterima oleh admin.',
        'washing'   => 'Cucian sedang dicuci.',
        'ironing'   => 'Cucian sedang disetrika.',
        'ready'     => 'Cucian siap diambil.',
        'completed' => 'Cucian sudah diambil, pesanan selesai.',
        'cancelled' => 'Pesanan dibatalkan.',
    ];

    public function run(): void
    {
        Model::unguard();

        $admin = User::where('role', 'admin')->firstOrFail();
        $customers = User::where('role', 'customer')->orderBy('id')->get();
        $services = Service::all()->keyBy('service_name');
        $counter = [];

        foreach ($this->specs() as [$customerIndex, $daysAgo, $items, $status, $payScenario, $notes]) {
            $date = Carbon::now()->subDays($daysAgo)->startOfDay();
            $key = $date->format('Ymd');
            $counter[$key] = ($counter[$key] ?? 0) + 1;
            $invoice = sprintf('WSH-%s-%04d', $key, $counter[$key]);
            $customer = $customers[$customerIndex];

            DB::transaction(function () use (
                $admin,
                $customer,
                $services,
                $date,
                $invoice,
                $items,
                $status,
                $payScenario,
                $notes
            ) {
                $start = $date->copy()->setTime(9, 0);
                $lines = [];
                $total = 0;
                $maxDays = 1;

                foreach ($items as [$serviceName, $qty]) {
                    $service = $services[$serviceName];
                    $subtotal = round($qty * (float) $service->price, 2);
                    $total += $subtotal;
                    $maxDays = max($maxDays, (int) $service->estimated_days);
                    $lines[] = [$service, $qty, $subtotal];
                }

                $order = new Order([
                    'invoice_number' => $invoice,
                    'user_id' => $customer->id,
                    'order_date' => $date->toDateString(),
                    'estimated_completion' => $date->copy()->addDays($maxDays)->toDateString(),
                    'total_price' => $total,
                    'payment_status' => 'unpaid',
                    'order_status' => $status,
                    'notes' => $notes,
                ]);
                $order->created_at = $start;
                $order->updated_at = $start;
                $order->save();

                foreach ($lines as [$service, $qty, $subtotal]) {
                    OrderDetail::create([
                        'order_id' => $order->id,
                        'service_id' => $service->id,
                        'quantity' => $qty,
                        'unit' => $service->unit,
                        'unit_price' => $service->price,
                        'subtotal' => $subtotal,
                        'created_at' => $start,
                        'updated_at' => $start,
                    ]);
                }

                // Riwayat status: dari 'pending' sampai status terakhir.
                $steps = $status === 'cancelled'
                    ? ['pending', 'cancelled']
                    : array_slice(self::FLOW, 0, array_search($status, self::FLOW) + 1);

                foreach ($steps as $i => $step) {
                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'status' => $step,
                        'description' => self::DESCRIPTIONS[$step],
                        'changed_by' => $admin->id,
                        'created_at' => $start->copy()->addHours($i * 10),
                    ]);
                }

                // Pembayaran sesuai skenario.
                match ($payScenario) {
                    'cash'             => $this->pay($order, $admin, 'cash', $total, $start, 'confirmed'),
                    'transfer'         => $this->pay($order, $admin, 'transfer', $total, $start, 'confirmed'),
                    'pending_transfer' => $this->pay($order, $admin, 'transfer', $total, $start, 'pending'),
                    'partial'          => $this->pay($order, $admin, 'cash', round($total / 2 / 1000) * 1000, $start, 'confirmed'),
                    default            => null,
                };

                $order->refreshPaymentStatus();
            });
        }

        Model::reguard();
    }

    private function pay(Order $order, User $admin, string $method, float $amount, Carbon $date, string $status): void
    {
        $confirmed = $status === 'confirmed';

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => $method,
            'amount' => $amount,
            'payment_date' => $date->toDateString(),
            'payment_status' => $status,
            'proof_of_payment' => null, // data demo tidak punya file bukti
            'confirmed_by' => $confirmed ? $admin->id : null,
            'confirmed_at' => $confirmed ? $date->copy()->addHours(2) : null,
            'created_at' => $date,
            'updated_at' => $date,
        ]);
    }

    /**
     * [indeks pelanggan, berapa hari lalu, [[layanan, jumlah], ...], status, skenario bayar, catatan]
     */
    private function specs(): array
    {
        return [
            [0, 145, [['Cuci Setrika', 3.5]],                               'completed', 'cash',             null],
            [1, 138, [['Cuci Kering', 4]],                                  'completed', 'transfer',         null],
            [2, 130, [['Laundry Express', 2], ['Setrika Saja', 1.5]],       'completed', 'cash',             'Mohon dilipat rapi.'],
            [3, 120, [['Laundry Bed Cover', 1]],                            'completed', 'transfer',         null],
            [4, 112, [['Cuci Setrika', 5]],                                 'completed', 'cash',             null],
            [0,  98, [['Laundry Sepatu', 2]],                               'completed', 'transfer',         'Sepatu putih, hati-hati.'],
            [1,  90, [['Cuci Setrika', 4], ['Laundry Bed Cover', 1]],       'completed', 'cash',             null],
            [2,  82, [['Cuci Kering', 3]],                                  'cancelled', 'none',             'Dibatalkan pelanggan.'],
            [3,  75, [['Laundry Express', 3]],                              'completed', 'transfer',         null],
            [4,  66, [['Cuci Setrika', 6]],                                 'completed', 'cash',             null],
            [0,  55, [['Setrika Saja', 3]],                                 'completed', 'cash',             null],
            [1,  45, [['Laundry Sepatu', 1], ['Cuci Kering', 2]],           'completed', 'transfer',         null],
            [2,  38, [['Cuci Setrika', 4.5]],                               'completed', 'cash',             null],
            [3,  28, [['Laundry Bed Cover', 2]],                            'completed', 'transfer',         null],
            [4,  18, [['Cuci Setrika', 3]],                                 'completed', 'cash',             null],
            [0,   9, [['Laundry Express', 2.5]],                            'ready',     'none',             null],
            [1,   6, [['Cuci Setrika', 5]],                                 'ironing',   'pending_transfer', 'Sudah transfer, bukti menyusul.'],
            [2,   4, [['Laundry Sepatu', 2], ['Cuci Kering', 2]],           'washing',   'partial',          'DP setengah dibayar tunai.'],
            [3,   2, [['Cuci Kering', 4]],                                  'received',  'none',             null],
            [4,   1, [['Cuci Setrika', 3], ['Laundry Bed Cover', 1]],       'pending',   'none',             null],
        ];
    }
}
