<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_update_saves_fields_and_calculates_amounts(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);
        $order = $this->createOrder($staff, 'menunggu_dp', [
            'total_harga' => 30000,
        ]);

        $this->actingAs($staff)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('<select name="payment_method" id="payment_method">', false)
            ->assertSee('-- Pilih Metode --')
            ->assertSee('Transfer Bank')
            ->assertSee('Tunai / Cash')
            ->assertSee('E-Wallet');

        $this->put(route('orders.payment', $order), [
            'payment_status' => 'dp',
            'payment_method' => 'QRIS',
            'nominal_dp' => 15000,
            'ongkos_kirim' => 4000,
            'payment_due_date' => today()->addDays(3)->toDateString(),
        ])
            ->assertRedirect(route('orders.show', $order));

        $this->put(route('orders.payment', $order), [
            'payment_status' => 'dp',
            'payment_method' => 'Kripto',
            'nominal_dp' => 15000,
        ])->assertSessionHasErrors('payment_method');

        $order->refresh();
        $this->assertSame('QRIS', $order->payment_method);
        $this->assertSame(today()->addDays(3)->toDateString(), $order->payment_due_date->toDateString());
        $this->assertSame(34000, $order->grand_total);
        $this->assertSame(15000, $order->paid_amount);
        $this->assertSame(19000, $order->balance_due);

        $this->put(route('orders.payment', $order), [
            'payment_status' => 'dp',
            'payment_method' => 'QRIS',
            'nominal_dp' => 50000,
            'ongkos_kirim' => 4000,
        ])->assertRedirect();
        $this->assertSame(34000, $order->fresh()->paid_amount);
        $this->assertSame(0, $order->fresh()->balance_due);

        $this->put(route('orders.payment', $order), [
            'payment_status' => 'belum_lunas',
            'nominal_dp' => 15000,
            'ongkos_kirim' => 4000,
        ])->assertRedirect();
        $this->assertSame(0, $order->fresh()->nominal_dp);
        $this->assertSame(34000, $order->fresh()->balance_due);

        $this->put(route('orders.payment', $order), [
            'payment_status' => 'lunas',
            'ongkos_kirim' => 4000,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(0, $order->nominal_dp);
        $this->assertSame(today()->toDateString(), $order->payment_date->toDateString());
        $this->assertSame(34000, $order->paid_amount);
        $this->assertSame(0, $order->balance_due);
    }

    public function test_invoice_download_generates_number_and_timestamp_and_rejects_cancelled_orders(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);
        $order = $this->createOrder($staff, 'menunggu_dp', [
            'payment_due_date' => today()->addDay()->toDateString(),
        ]);

        $this->actingAs($staff)
            ->get(route('orders.invoice', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename='.$order->fresh()->invoice_number.'.pdf');

        $order->refresh();
        $this->assertMatchesRegularExpression('/^INV-'.now()->format('Y').'-\d{3,}$/', $order->invoice_number);
        $this->assertNotNull($order->invoice_generated_at);
        $this->assertSame('INV-'.now()->format('Y').'-002', Order::generateInvoiceNumber());
        $invoiceHtml = view('orders.invoice-pdf', compact('order'))->render();
        $this->assertStringContainsString('Invoice Date:', $invoiceHtml);
        $this->assertStringContainsString('Payment Due:', $invoiceHtml);
        $this->assertStringContainsString($order->payment_due_date->format('d/m/Y'), $invoiceHtml);
        $this->assertStringContainsString('Surabaya, Indonesia', $invoiceHtml);
        $this->assertStringContainsString('Grand Total:', $invoiceHtml);

        $cancelled = $this->createOrder($staff, 'dibatalkan');
        $this->get(route('orders.invoice', $cancelled))->assertNotFound();
        $this->assertNull($cancelled->fresh()->invoice_number);
    }

    public function test_dashboard_lists_pending_invoice_and_payment_tasks_and_ignores_cancelled_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = $this->createOrder(User::factory()->create(), 'menunggu_dp', [
            'kode_order' => 'KYT-TASK-PENDING',
            'invoice_generated_at' => now(),
        ]);
        $invoice = $this->createOrder(User::factory()->create(), 'selesai', [
            'kode_order' => 'KYT-TASK-INVOICE',
            'payment_status' => 'lunas',
        ]);
        $this->createOrder(User::factory()->create(), 'diproses', [
            'kode_order' => 'KYT-TASK-PAYMENT',
            'payment_status' => 'dp',
            'invoice_generated_at' => now(),
        ]);
        $this->createOrder(User::factory()->create(), 'dibatalkan', [
            'kode_order' => 'KYT-TASK-CANCELLED',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum diproses')
            ->assertSee('Invoice belum dicetak')
            ->assertSee('Menunggu pelunasan')
            ->assertSee(route('orders.show', $pending))
            ->assertSee(route('orders.invoice', $invoice))
            ->assertDontSee('KYT-TASK-CANCELLED');
    }

    public function test_report_filters_default_window_month_year_and_exports_pdf(): void
    {
        $this->travelTo(now()->startOfDay());
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'petugas']);
        $recent = $this->createOrder($staff, 'diproses', [
            'kode_order' => 'KYT-REPORT-RECENT',
            'tanggal_order' => today()->subDays(29),
        ]);
        $this->createOrder($staff, 'diproses', [
            'kode_order' => 'KYT-REPORT-OLD',
            'tanggal_order' => today()->subDays(30),
        ]);
        $monthOrder = $this->createOrder($staff, 'selesai', [
            'kode_order' => 'KYT-REPORT-MONTH',
            'tanggal_order' => today()->subMonths(2)->startOfMonth(),
        ]);

        $this->actingAs($admin)
            ->get(route('orders.report'))
            ->assertOk()
            ->assertSee('KYT-REPORT-RECENT')
            ->assertDontSee('KYT-REPORT-OLD');

        $this->get(route('orders.report', [
            'month' => $monthOrder->tanggal_order->month,
            'year' => $monthOrder->tanggal_order->year,
        ]))
            ->assertOk()
            ->assertSee('KYT-REPORT-MONTH')
            ->assertDontSee('KYT-REPORT-RECENT');

        $this->get(route('orders.report.pdf', [
            'month' => $monthOrder->tanggal_order->month,
            'year' => $monthOrder->tanggal_order->year,
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertSame('KYT-REPORT-RECENT', $recent->kode_order);
    }

    private function createOrder(User $staff, string $status = 'menunggu_dp', array $attributes = []): Order
    {
        $customer = Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'Komunitas Uji',
            'email' => 'pelanggan-'.uniqid().'@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'komunitas',
            'status' => 'aktif',
        ]);

        return Order::create(array_merge([
            'kode_order' => 'KYT-TEST-'.uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'tanggal_order' => today(),
            'deadline_produksi' => today()->addWeek(),
            'total_harga' => 30000,
            'status' => $status,
        ], $attributes));
    }
}
