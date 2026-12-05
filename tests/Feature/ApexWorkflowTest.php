<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ApexDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApexWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new ApexDemoSeeder)->run('Example-only-password42!');
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    public function test_public_registration_creates_a_client_account_only(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Client',
            'email' => 'new.client@example.test',
            'company' => 'New Client Ltd',
            'phone' => '+256700000000',
            'password' => 'StrongClientPass123',
            'password_confirmation' => 'StrongClientPass123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'new.client@example.test',
            'role' => 'client',
            'company' => 'New Client Ltd',
        ]);
    }

    public function test_eloquent_models_expose_core_order_relationships(): void
    {
        $order = \App\Models\Order::with(['client', 'salesPerson', 'designer', 'craftsman', 'category', 'materials', 'productionAssignments', 'revisions', 'invoice.payments'])->findOrFail(1);

        $this->assertSame('client', $order->client->role);
        $this->assertSame('sales', $order->salesPerson->role);
        $this->assertSame('designer', $order->designer->role);
        $this->assertSame('craftsman', $order->craftsman->role);
        $this->assertNotNull($order->category);
        $this->assertCount(1, $order->materials);
        $this->assertCount(1, $order->productionAssignments);
        $this->assertNotNull($order->invoice);
        $this->assertCount(1, $order->invoice->payments);
    }

    public function test_login_and_role_scoped_pages(): void
    {
        $this->get('/orders')->assertRedirect('/login');
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'Example-only-password42!'])->assertRedirect('/orders');
        foreach (['/', '/orders', '/orders/create', '/orders/1/edit', '/orders/1', '/billing', '/reports', '/directory/clients', '/directory/employees', '/directory/categories', '/directory/materials'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $other = User::factory()->create(['role' => 'client']);
        $this->actingAs($other)->get('/orders/1')->assertNotFound();
        $this->get('/billing/invoice/1')->assertNotFound();
        $this->get('/directory/clients')->assertForbidden();
        $this->get('/availability')->assertForbidden();
    }

    public function test_uninvoiced_design_review_order_can_be_cancelled_and_stock_is_restored(): void
    {
        $this->actingAs($this->user('admin'));

        $this->delete('/orders/1')->assertSessionHasErrors('order');
        $this->assertDatabaseHas('orders', ['id' => 1]);

        $this->delete('/orders/2')->assertRedirect('/orders')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('orders', ['id' => 2]);
        $this->assertDatabaseMissing('production_assignments', ['order_id' => 2]);
        $this->assertDatabaseMissing('order_material', ['order_id' => 2]);
        $this->assertDatabaseHas('materials', ['id' => 1, 'stock' => 28]);
    }

    public function test_sales_cannot_cancel_an_order_after_design_approval(): void
    {
        DB::table('orders')->where('id', 2)->update(['stage' => 'Design Approved']);
        $this->actingAs($this->user('sales'));
        $this->delete('/orders/2')->assertSessionHasErrors('order');
        $this->assertDatabaseHas('orders', ['id' => 2, 'stage' => 'Design Approved']);
    }

    public function test_live_capacity_and_stock_are_enforced_when_saving(): void
    {
        $this->actingAs($this->user('sales'));
        $date = today()->toDateString();
        $craft = $this->user('craftsman')->id;
        $data = ['client_id' => $this->user('client')->id, 'designer_id' => $this->user('designer')->id, 'craftsman_id' => $craft, 'category_id' => 1,
            'title' => 'Workshop test', 'specifications' => 'Oak finish', 'production_date' => $date, 'due_date' => $date, 'hours' => 6, 'price' => '445.50', 'materials' => [1 => 3]];
        $this->getJson('/availability?'.http_build_query(['craftsman' => $craft, 'date' => $date]))->assertOk()->assertJsonPath('hours', 5)->assertJsonPath('stock.1', 26);
        $this->post('/orders', $data)->assertSessionHasErrors('hours');
        $this->post('/orders', array_replace($data, ['hours' => 5, 'materials' => [1 => 33]]))->assertSessionHasErrors('materials');
        $this->assertDatabaseHas('materials', ['id' => 1, 'stock' => 26]);
        $this->post('/orders', array_replace($data, ['hours' => 5]))->assertRedirect('/orders/4');
        $this->assertDatabaseHas('orders', ['title' => 'Workshop test', 'price' => 44550]);
        $this->assertDatabaseHas('materials', ['id' => 1, 'stock' => 23]);
        $this->actingAs($this->user('admin'))->put('/orders/4', array_replace($data, ['hours' => 5, 'materials' => [1 => 2]]))->assertRedirect('/orders/4');
        $this->assertDatabaseHas('materials', ['id' => 1, 'stock' => 24]);
    }

    public function test_existing_single_bookings_are_carried_over(): void
    {
        $migration = require database_path('migrations/2026_12_03_000000_create_production_assignments.php');
        $migration->down();
        $migration->up();

        $this->assertDatabaseCount('production_assignments', DB::table('orders')->count());
        $order = DB::table('orders')->first();
        $this->assertDatabaseHas('production_assignments', [
            'order_id' => $order->id,
            'craftsman_id' => $order->craftsman_id,
            'production_date' => $order->production_date,
            'hours' => $order->hours,
        ]);
    }

    public function test_multi_day_crew_capacity_and_schedule_visibility(): void
    {
        $sales = $this->user('sales');
        $crew = User::factory()->create(['role' => 'craftsman', 'daily_capacity' => 5]);
        $craft = $this->user('craftsman')->id;
        $first = today()->toDateString();
        $second = today()->addDay()->toDateString();
        $this->actingAs($sales);
        $data = [
            'client_id' => $this->user('client')->id, 'designer_id' => $this->user('designer')->id, 'category_id' => 1,
            'title' => 'Multi-day installation', 'specifications' => 'Oak finish', 'due_date' => $second,
            'price' => '445.50', 'materials' => [1 => 3],
            'assignments' => [
                ['craftsman_id' => $craft, 'production_date' => $first, 'hours' => 3],
                ['craftsman_id' => $crew->id, 'production_date' => $first, 'hours' => 2],
                ['craftsman_id' => $craft, 'production_date' => $second, 'hours' => 5],
            ],
        ];
        $url = '/availability?'.http_build_query(['slots' => [
            ['craftsman' => $craft, 'date' => $first], ['craftsman' => $crew->id, 'date' => $first],
        ]]);
        $this->getJson($url)->assertOk()->assertJsonPath('slots.0', 5)->assertJsonPath('slots.1', 5);
        $this->post('/orders', $data)->assertSessionHasErrors('assignments.2.hours');
        $this->assertDatabaseHas('materials', ['id' => 1, 'stock' => 26]);
        $this->assertDatabaseMissing('orders', ['title' => 'Multi-day installation']);
        $data['assignments'][2]['hours'] = 4;
        $duplicate = $data;
        $duplicate['assignments'][] = $duplicate['assignments'][0];
        $this->post('/orders', $duplicate)->assertSessionHasErrors('assignments.3.production_date');
        $this->post('/orders', array_replace($data, ['due_date' => $first]))->assertSessionHasErrors('assignments.2.production_date');
        $this->post('/orders', $data)->assertRedirect('/orders/4');
        $this->assertSame(3, DB::table('production_assignments')->where('order_id', 4)->count());
        $this->assertDatabaseHas('materials', ['id' => 1, 'stock' => 23]);
        $this->actingAs($crew)->get('/orders/4')->assertOk()->assertSee($second);
        $this->get('/?work_date='.$first)->assertOk()->assertSee('Multi-day installation');
        $this->get('/orders/1')->assertNotFound();
        $this->actingAs($sales)->put('/orders/4', array_replace($data, ['assignments' => [$data['assignments'][0]]]))->assertRedirect('/orders/4');
        $this->assertSame(3, DB::table('production_assignments')->where('order_id', 4)->count());
        $this->actingAs($this->user('admin'))->get('/reports/pipeline')->assertOk()->assertSee('Multi-day installation');
        $this->put('/orders/4', array_replace($data, ['assignments' => [$data['assignments'][0]]]))->assertRedirect('/orders/4');
        $this->actingAs($crew)->get('/orders/4')->assertNotFound();
    }

    public function test_design_approval_and_stage_updates_are_scoped(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user('designer'));
        $this->post('/orders/1/stage', ['current_stage' => 'Design Review'])->assertSessionHasErrors('design');
        $file = UploadedFile::fake()->createWithContent('Blueprint.pdf', "%PDF-1.4\n");
        $this->post('/orders/1/revisions', ['design' => $file, 'notes' => 'Approved shop dimensions'])->assertRedirect();
        $this->actingAs($this->user('client'))->get('/designs/1')->assertNotFound();
        $this->actingAs($this->user('designer'))->post('/orders/1/stage', ['current_stage' => 'Design Review'])->assertRedirect();
        $this->actingAs($this->user('client'))->get('/designs/1')->assertDownload('blueprint.pdf');
        $this->get('/orders/1/specifications')->assertDownload('APX-DEMO-001-specifications.pdf');
        $this->actingAs($this->user('craftsman'))->post('/orders/1/stage', ['current_stage' => 'Design Approved'])->assertRedirect();
        $this->post('/orders/1/stage', ['current_stage' => 'Design Approved'])->assertSessionHasErrors('stage');
        $this->assertDatabaseHas('orders', ['id' => 1, 'stage' => 'In Production']);
    }

    public function test_directory_records_can_be_removed_only_when_unused(): void
    {
        $this->actingAs($this->user('admin'));

        $this->delete('/directory/categories/1')->assertSessionHasErrors('record');
        $this->assertDatabaseHas('categories', ['id' => 1]);

        $this->delete('/directory/materials/1')->assertSessionHasErrors('record');
        $this->assertDatabaseHas('materials', ['id' => 1]);

        $this->delete('/directory/materials/2')->assertRedirect('/directory/materials')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('materials', ['id' => 2]);

        $this->actingAs($this->user('sales'))->delete('/directory/materials/3')->assertForbidden();
    }

    public function test_client_detail_page_shows_orders_and_billing(): void
    {
        $this->actingAs($this->user('admin'));
        $clientId = $this->user('client')->id;

        $this->get('/directory/clients/'.$clientId)->assertOk()
            ->assertSee('APX-DEMO-001')->assertSee('DEMO-DEP-001')->assertSee('Northline Partners');
        $this->get('/directory/clients/'.$this->user('sales')->id)->assertNotFound();
        $this->actingAs($this->user('sales'))->get('/directory/clients/'.$clientId)->assertForbidden();
    }

    public function test_billing_balance_and_exports(): void
    {
        $this->actingAs($this->user('accountant'));
        $this->post('/orders/2/invoice', ['due_date' => today()->addDays(10)->toDateString()])->assertRedirect();
        $this->post('/orders/2/invoice', ['due_date' => today()->addDays(10)->toDateString()])->assertSessionHasErrors('invoice');
        $payment = ['amount' => '1750.01', 'reference' => 'FINAL-1', 'method' => 'Card', 'paid_on' => today()->toDateString()];
        $this->post('/invoices/1/payments', $payment)->assertSessionHasErrors('amount');
        $this->post('/invoices/1/payments', array_replace($payment, ['amount' => '1750.00']))->assertRedirect();
        $this->assertEquals(250000, DB::table('payments')->where('invoice_id', 1)->sum('amount'));
        foreach (['pdf', 'xlsx', 'csv'] as $extension) {
            $response = $this->get('/reports/sales/'.$extension)->assertDownload('sales.'.$extension);
            $bytes = match ($extension) {
                'xlsx' => file_get_contents($response->baseResponse->getFile()->getPathname()),
                'csv' => $response->streamedContent(),
                default => $response->getContent(),
            };
            $this->assertStringStartsWith(match ($extension) {
                'xlsx' => 'PK', 'csv' => "\xEF\xBB\xBF\"Order", 'pdf' => '%PDF-'
            }, $bytes);
        }
        $this->actingAs($this->user('client'))->get('/billing?method=Card&q=FINAL')->assertOk()->assertSee('FINAL-1');
        $this->get('/billing/receipt/2')->assertDownload('receipt-2.pdf');
        $this->get('/reports/sales/pdf')->assertForbidden();
    }
}
