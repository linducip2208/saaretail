<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentProof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentProofVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function setupData(): array
    {
        $owner = User::create([
            'name' => 'Owner Proof', 'email' => 'owner@proof.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
        $outlet = Outlet::create(['name' => 'Outlet Proof', 'code' => 'PRF', 'active' => true]);
        $method = PaymentMethod::create(['name' => 'Transfer BCA', 'code' => 'TRF', 'active' => true]);
        $customer = Customer::create([
            'name' => 'Pelanggan Portal', 'phone' => '081200009999', 'email' => 'portal@proof.test',
            'outlet_id' => $outlet->id, 'active' => true,
        ]);
        $order = Order::factory()->create([
            'outlet_id' => $outlet->id, 'customer_id' => $customer->id,
            'subtotal' => 100000, 'discount_amount' => 0, 'tax_amount' => 0,
            'total_amount' => 100000, 'deposit_amount' => 0, 'remaining_amount' => 100000,
            'payment_status' => 'pending', 'order_status' => 'pending',
        ]);

        return [$owner, $outlet, $method, $customer, $order];
    }

    public function test_portal_upload_proof_then_admin_verify_creates_payment_and_marks_order_paid(): void
    {
        Storage::fake('public');
        [$owner, $outlet, $method, $customer, $order] = $this->setupData();

        // Pelanggan upload bukti dari portal (dengan metode & nominal).
        $this->actingAs($customer, 'customer')
            ->get(route('portal.order', $order->id))->assertOk()
            ->assertSee('Upload Bukti Pembayaran', false)
            ->assertSee('Transfer BCA', false);
        $this->actingAs($customer, 'customer')->post(route('portal.order.upload-proof', $order->id), [
            'proof_file' => UploadedFile::fake()->image('bukti.jpg'),
            'amount' => 100000, 'payment_method_id' => $method->id, 'notes' => 'Transfer BCA',
        ])->assertRedirect();
        $proof = PaymentProof::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('pending', $proof->status);
        $this->assertSame($method->id, $proof->payment_method_id);
        Storage::disk('public')->assertExists($proof->file_path);

        // Admin melihat antrean & memverifikasi.
        $this->actingAs($owner)->get(route('payment-proofs.index'))->assertOk()
            ->assertSee($order->order_number, false)->assertSee('Pelanggan Portal', false)
            ->assertSee('Verifikasi', false);
        $this->actingAs($owner)->post(route('payment-proofs.verify', $proof->id), ['review_notes' => 'Dana masuk'])
            ->assertRedirect()->assertSessionHas('success');

        $proof->refresh();
        $this->assertSame('verified', $proof->status);
        $this->assertNotNull($proof->payment_id);
        $this->assertNotNull($proof->verified_at);
        $payment = Payment::findOrFail($proof->payment_id);
        $this->assertEquals(100000, (float) $payment->amount);
        $this->assertSame($method->id, $payment->payment_method_id);
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertEquals(0, (float) $order->remaining_amount);
        $this->assertSame('completed', $order->order_status);

        // Sudah diproses: tidak bisa diverifikasi dua kali (tidak dobel payment).
        $this->actingAs($owner)->post(route('payment-proofs.verify', $proof->id))
            ->assertSessionHasErrors('proof');
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }

    public function test_admin_can_reject_proof_and_non_privileged_user_is_forbidden(): void
    {
        [$owner, $outlet, $method, $customer, $order] = $this->setupData();
        $proof = PaymentProof::create([
            'order_id' => $order->id, 'file_path' => 't/x/proof.jpg', 'file_name' => 'proof.jpg',
            'amount' => 100000, 'status' => 'pending', 'payment_method_id' => $method->id,
        ]);

        $this->actingAs($owner)->post(route('payment-proofs.reject', $proof->id), ['review_notes' => 'Nominal tidak sesuai'])
            ->assertRedirect()->assertSessionHas('success');
        $proof->refresh();
        $this->assertSame('rejected', $proof->status);
        $this->assertSame('Nominal tidak sesuai', $proof->review_notes);
        $this->assertSame(0, Payment::where('order_id', $order->id)->count());

        // User tanpa permission transaksi ditolak 403.
        $kasir = User::create([
            'name' => 'Kasir Tanpa Role', 'email' => 'kasir@proof.test',
            'password' => 'password', 'role' => 'kasir', 'active' => true,
        ]);
        $this->actingAs($kasir)->get(route('payment-proofs.index'))->assertForbidden();
        $this->actingAs($kasir)->post(route('payment-proofs.verify', $proof->id))->assertForbidden();
    }
}
