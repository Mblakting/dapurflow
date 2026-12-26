<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RecipeIngredient;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Rahmad Admin',
            'email' => 'admin@dapurflow.local',
            'password' => Hash::make('AdminDemo123!'),
            'role' => 'admin',
        ]);

        $operator = User::create([
            'name' => 'Sari Operator',
            'email' => 'operator@dapurflow.local',
            'password' => Hash::make('OperatorDemo123!'),
            'role' => 'operator',
        ]);

        $ingredientsData = [
            ['code' => 'BRS-001', 'name' => 'Beras', 'unit' => 'kg', 'stock_qty' => 180, 'min_stock' => 40, 'unit_cost' => 14500],
            ['code' => 'AYM-001', 'name' => 'Ayam', 'unit' => 'kg', 'stock_qty' => 32, 'min_stock' => 35, 'unit_cost' => 38000],
            ['code' => 'TLR-001', 'name' => 'Telur', 'unit' => 'pcs', 'stock_qty' => 80, 'min_stock' => 50, 'unit_cost' => 2200],
            ['code' => 'MYG-001', 'name' => 'Minyak Goreng', 'unit' => 'liter', 'stock_qty' => 18, 'min_stock' => 8, 'unit_cost' => 18500],
            ['code' => 'CBM-001', 'name' => 'Cabai Merah', 'unit' => 'kg', 'stock_qty' => 4.5, 'min_stock' => 6, 'unit_cost' => 48000],
            ['code' => 'BMH-001', 'name' => 'Bawang Merah', 'unit' => 'kg', 'stock_qty' => 12, 'min_stock' => 5, 'unit_cost' => 42000],
            ['code' => 'KTS-001', 'name' => 'Kotak Nasi', 'unit' => 'pcs', 'stock_qty' => 220, 'min_stock' => 250, 'unit_cost' => 1800],
            ['code' => 'MKS-001', 'name' => 'Mika Snack', 'unit' => 'pcs', 'stock_qty' => 300, 'min_stock' => 100, 'unit_cost' => 900],
            ['code' => 'DST-001', 'name' => 'Dus Tumpeng', 'unit' => 'pcs', 'stock_qty' => 50, 'min_stock' => 10, 'unit_cost' => 6500],
            ['code' => 'KRN-001', 'name' => 'Kertas Nasi', 'unit' => 'pcs', 'stock_qty' => 700, 'min_stock' => 300, 'unit_cost' => 250],
            ['code' => 'GLA-001', 'name' => 'Gula', 'unit' => 'kg', 'stock_qty' => 25, 'min_stock' => 8, 'unit_cost' => 17000],
            ['code' => 'TEH-001', 'name' => 'Teh', 'unit' => 'gram', 'stock_qty' => 4500, 'min_stock' => 1000, 'unit_cost' => 0.12],
        ];

        $ingredients = collect();
        foreach ($ingredientsData as $data) {
            $ingredients[$data['code']] = Ingredient::create($data);
        }

        $menusData = [
            ['code' => 'MNU-001', 'name' => 'Nasi Kotak Ayam Bakar', 'category' => 'nasi_kotak', 'selling_price' => 28000, 'min_order_qty' => 10, 'prep_lead_hours' => 24],
            ['code' => 'MNU-002', 'name' => 'Nasi Kotak Rendang', 'category' => 'nasi_kotak', 'selling_price' => 32000, 'min_order_qty' => 10, 'prep_lead_hours' => 24],
            ['code' => 'MNU-003', 'name' => 'Snack Box Rapat', 'category' => 'snack_box', 'selling_price' => 18000, 'min_order_qty' => 20, 'prep_lead_hours' => 18],
            ['code' => 'MNU-004', 'name' => 'Prasmanan Syukuran', 'category' => 'prasmanan', 'selling_price' => 45000, 'min_order_qty' => 50, 'prep_lead_hours' => 48],
            ['code' => 'MNU-005', 'name' => 'Tumpeng Mini', 'category' => 'tumpeng', 'selling_price' => 175000, 'min_order_qty' => 5, 'prep_lead_hours' => 36],
            ['code' => 'MNU-006', 'name' => 'Es Teh Botol', 'category' => 'minuman', 'selling_price' => 6000, 'min_order_qty' => 20, 'prep_lead_hours' => 6],
        ];

        $menus = collect();
        foreach ($menusData as $data) {
            $menus[$data['code']] = MenuItem::create($data);
        }

        $recipes = [
            'MNU-001' => [['BRS-001', 0.15], ['AYM-001', 0.18], ['MYG-001', 0.02], ['CBM-001', 0.012], ['BMH-001', 0.018], ['KTS-001', 1]],
            'MNU-002' => [['BRS-001', 0.15], ['AYM-001', 0.12], ['MYG-001', 0.025], ['CBM-001', 0.018], ['BMH-001', 0.022], ['KTS-001', 1]],
            'MNU-003' => [['TLR-001', 1], ['MKS-001', 1], ['KRN-001', 1], ['MYG-001', 0.01]],
            'MNU-004' => [['BRS-001', 0.20], ['AYM-001', 0.20], ['MYG-001', 0.03], ['CBM-001', 0.020], ['BMH-001', 0.025], ['TLR-001', 0.5]],
            'MNU-005' => [['BRS-001', 0.75], ['AYM-001', 0.45], ['DST-001', 1], ['CBM-001', 0.04], ['BMH-001', 0.08]],
            'MNU-006' => [['TEH-001', 8], ['GLA-001', 0.025], ['MKS-001', 1]],
        ];

        foreach ($recipes as $menuCode => $recipe) {
            foreach ($recipe as [$ingredientCode, $quantity]) {
                RecipeIngredient::create([
                    'menu_item_id' => $menus[$menuCode]->id,
                    'ingredient_id' => $ingredients[$ingredientCode]->id,
                    'qty_per_portion' => $quantity,
                ]);
            }
        }

        $customersData = [
            ['Bu Siti Aminah', '081234567890', 'Prambanan, Klaten', 'personal'],
            ['CV Sejahtera Klaten', '082233445566', 'Jl. Mayor Kusmanto, Klaten', 'corporate'],
            ['Keluarga Pak Darto', '085612345678', 'Manisrenggo, Klaten', 'event'],
            ['SMK Kartini Klaten', '02723211555', 'Jl. Dr. Soeradji, Klaten', 'corporate'],
            ['Ibu Nurul Hidayah', '081328765432', 'Trucuk, Klaten', 'personal'],
            ['PGRI Cabang Klaten Tengah', '082155667788', 'Klaten Tengah', 'event'],
            ['Pak Arif Nugroho', '083812345678', 'Pedan, Klaten', 'personal'],
            ['PT Maju Bersama', '02723220099', 'Ngawen, Klaten', 'corporate'],
        ];

        $customers = collect();
        foreach ($customersData as [$name, $phone, $address, $type]) {
            $customers[] = Customer::create([
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
                'customer_type' => $type,
            ]);
        }

        $statuses = ['delivered', 'delivered', 'delivered', 'delivered', 'delivered', 'pending', 'confirmed', 'prepping', 'ready', 'cancelled'];
        $now = Carbon::now('Asia/Jakarta');

        for ($i = 0; $i < 35; $i++) {
            $dayOffset = $i < 27 ? -30 + (int) ($i * 30 / 27) : $i - 29;
            $eventDate = $now->copy()->addDays($dayOffset)->startOfDay();

            if ($i === 31) {
                $eventDate = $now->copy()->addDays(3)->startOfDay();
            }

            $status = $statuses[$i % count($statuses)];
            $quantity = $i === 31 ? 340 : [10, 20, 25, 40, 50, 75, 100][($i * 3) % 7];
            $menu = $menus->values()[$i % $menus->count()];
            $customer = $customers[$i % $customers->count()];

            $unitHpp = $menu->recipeIngredients->sum(function (RecipeIngredient $recipe) use ($ingredients) {
                return (float) $recipe->qty_per_portion * (float) $recipe->ingredient->unit_cost;
            });
            $unitPrice = (float) $menu->selling_price;
            $totalAmount = $unitPrice * $quantity;
            $totalHpp = $unitHpp * $quantity;

            $order = Order::create([
                'order_code' => 'DF-' . $eventDate->format('Ym') . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'tracking_token' => Str::random(40),
                'customer_id' => $customer->id,
                'user_id' => ($i % 4 === 0) ? $admin->id : $operator->id,
                'event_date' => $eventDate->toDateString(),
                'event_time' => sprintf('%02d:%02d:00', 10 + ($i % 5), ($i % 2) * 30),
                'delivery_address' => $customer->address,
                'status' => $status,
                'total_amount' => $totalAmount,
                'total_hpp' => $totalHpp,
                'stock_deducted_at' => in_array($status, ['prepping', 'quality_check', 'ready', 'delivered'], true) ? $eventDate->copy()->subDay() : null,
                'notes' => $status === 'cancelled' ? 'Pesanan dibatalkan karena jadwal acara berubah.' : 'Pesanan simulasi untuk demonstrasi DapurFlow.',
            ]);

            $order->items()->create([
                'menu_item_id' => $menu->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_hpp' => $unitHpp,
                'subtotal' => $totalAmount,
                'subtotal_hpp' => $totalHpp,
            ]);

            if (in_array($status, ['delivered', 'ready', 'quality_check', 'prepping'], true)) {
                $paymentAmount = $status === 'delivered' ? $totalAmount : round($totalAmount * 0.5, 2);
                Payment::create([
                    'order_id' => $order->id,
                    'user_id' => $operator->id,
                    'amount' => $paymentAmount,
                    'method' => ['cash', 'transfer', 'qris'][$i % 3],
                    'paid_at' => $eventDate->copy()->subDays($status === 'delivered' ? 1 : 0),
                    'reference_note' => 'Pembayaran simulasi',
                ]);
            } elseif ($status === 'confirmed') {
                Payment::create([
                    'order_id' => $order->id,
                    'user_id' => $admin->id,
                    'amount' => round($totalAmount * 0.3, 2),
                    'method' => 'transfer',
                    'paid_at' => $now,
                    'reference_note' => 'DP simulasi',
                ]);
            }

            AuditLog::create([
                'user_id' => $operator->id,
                'action' => 'order.seeded',
                'entity_type' => 'Order',
                'entity_id' => $order->id,
                'meta' => ['status' => $status, 'mode' => 'demo'],
                'ip_address' => '127.0.0.1',
                'created_at' => $now,
            ]);

            if ($order->stock_deducted_at) {
                foreach ($menu->recipeIngredients as $recipe) {
                    $ingredient = $recipe->ingredient;
                    $used = (float) $recipe->qty_per_portion * $quantity;
                    $balance = max(0, (float) $ingredient->stock_qty - $used);
                    $ingredient->update(['stock_qty' => $balance]);
                    StockMovement::create([
                        'ingredient_id' => $ingredient->id,
                        'order_id' => $order->id,
                        'user_id' => $operator->id,
                        'movement_type' => 'out_order',
                        'quantity' => $used,
                        'balance_after' => $balance,
                        'note' => 'Penyesuaian stok pesanan simulasi',
                    ]);
                }
            }
        }

        foreach ($ingredientsData as $data) {
            Ingredient::where('code', $data['code'])->update(['stock_qty' => $data['stock_qty']]);
        }
        Ingredient::where('code', 'CBM-001')->update(['stock_qty' => 7]);

        foreach ($ingredients as $ingredient) {
            StockMovement::create([
                'ingredient_id' => $ingredient->id,
                'order_id' => null,
                'user_id' => $admin->id,
                'movement_type' => 'in',
                'quantity' => (float) $ingredient->stock_qty,
                'balance_after' => (float) $ingredient->stock_qty,
                'note' => 'Stok awal mode simulasi',
            ]);
        }

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'database.seeded',
            'entity_type' => 'Database',
            'entity_id' => null,
            'meta' => ['mode' => 'demo', 'orders' => 35],
            'ip_address' => '127.0.0.1',
            'created_at' => $now,
        ]);
    }
}
