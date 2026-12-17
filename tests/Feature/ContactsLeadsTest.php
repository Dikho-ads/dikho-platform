<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactsLeadsTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = Shop::factory()->ready()->create();
        Sanctum::actingAs($this->shop->owner);
    }

    public function test_the_list_filters_by_status_source_follow_up_and_birthday(): void
    {
        $new = Customer::factory()->for($this->shop)->lead('new')->create(['name' => 'Anil New']);
        $interested = Customer::factory()->for($this->shop)->lead('interested')->create(['name' => 'Bina Interested', 'source' => 'qr', 'follow_up_on' => today()->subDay()->toDateString()]);
        $dueToday = Customer::factory()->for($this->shop)->lead('contacted')->create(['name' => 'Chetan Due', 'follow_up_on' => today()->toDateString()]);
        $closed = Customer::factory()->for($this->shop)->lead('lost')->create(['name' => 'Dev Lost', 'follow_up_on' => today()->toDateString()]);
        $birthday = Customer::factory()->for($this->shop)->create(['name' => 'Esha Birthday', 'birthday' => today()->subYears(25)->toDateString()]);
        $later = Customer::factory()->for($this->shop)->create(['name' => 'Farid Later', 'birthday' => today()->addDays(3)->subYears(40)->toDateString()]);

        $this->assertSame([$new->id], $this->ids('?status=new'));
        $this->assertSame([$interested->id], $this->ids('?source=qr'));
        $this->assertEqualsCanonicalizing([$interested->id, $dueToday->id], $this->ids('?follow_up=today'));
        $this->assertSame([$interested->id], $this->ids('?follow_up=overdue'));
        $this->assertSame([$birthday->id], $this->ids('?birthday=today'));
        $this->assertEqualsCanonicalizing([$birthday->id, $later->id], $this->ids('?birthday=week'));
        $this->assertContains($closed->id, $this->ids(''));

        $this->getJson('/api/v1/customers?status=nonsense')->assertUnprocessable();
        $this->getJson('/api/v1/customers?follow_up=tomorrow')->assertUnprocessable();
    }

    public function test_the_summary_counts_statuses_enquiries_follow_ups_and_birthdays(): void
    {
        Customer::factory()->for($this->shop)->lead('new')->count(2)->create();
        Customer::factory()->for($this->shop)->lead('contacted')->create(['follow_up_on' => today()->toDateString()]);
        Customer::factory()->for($this->shop)->create(['birthday' => today()->subYears(30)->toDateString()]);
        Enquiry::factory()->for($this->shop)->count(2)->create();

        $this->getJson('/api/v1/customers')->assertOk()
            ->assertJsonPath('summary.statuses', ['new' => 2, 'contacted' => 1, 'interested' => 0, 'won' => 1, 'lost' => 0])
            ->assertJsonPath('summary.enquiries_new', 2)
            ->assertJsonPath('summary.follow_ups_today', 1)
            ->assertJsonPath('summary.birthdays_today', 1);
    }

    public function test_the_owner_can_add_a_lead_and_move_it_along(): void
    {
        $id = $this->postJson('/api/v1/customers', ['name' => 'Gita', 'phone' => '98220 11223', 'status' => 'new', 'interest' => 'Redmi 13', 'source' => 'call'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.phone', '9822011223')
            ->json('data.id');
        $this->assertSame(0, Customer::query()->findOrFail($id)->visits);

        $this->patchJson("/api/v1/customers/{$id}", ['status' => 'contacted', 'follow_up_on' => today()->addDays(2)->toDateString()])
            ->assertOk()
            ->assertJsonPath('data.status', 'contacted');
        $this->assertNotNull(Customer::query()->findOrFail($id)->last_contacted_at);

        $this->patchJson("/api/v1/customers/{$id}", ['status' => 'won'])->assertOk();
        $customer = Customer::query()->findOrFail($id);
        $this->assertSame(1, $customer->visits);
        $this->assertNull($customer->follow_up_on);
    }

    public function test_marking_contacted_stamps_the_time_and_moves_a_new_lead_on(): void
    {
        $lead = Customer::factory()->for($this->shop)->lead('new')->create();
        $buyer = Customer::factory()->for($this->shop)->create();

        $this->postJson("/api/v1/customers/{$lead->id}/contacted", ['via' => 'whatsapp'])
            ->assertOk()
            ->assertJsonPath('data.status', 'contacted');
        $this->postJson("/api/v1/customers/{$buyer->id}/contacted", ['via' => 'call'])->assertOk()->assertJsonPath('data.status', 'won');
        $this->postJson("/api/v1/customers/{$buyer->id}/contacted", ['via' => 'telegram'])->assertUnprocessable();

        $this->assertNotNull($lead->refresh()->last_contacted_at);
        $this->assertNotNull($buyer->refresh()->last_contacted_at);
    }

    public function test_import_adds_new_numbers_fills_gaps_and_skips_bad_or_repeated_rows(): void
    {
        $existing = Customer::factory()->for($this->shop)->create(['phone' => '9822001122', 'name' => 'Old Name', 'birthday' => null, 'whatsapp_consent' => false]);

        $this->postJson('/api/v1/customers/import', ['consent' => false, 'rows' => [
            ['name' => 'Priya Kulkarni', 'phone' => '+91 98765 43210', 'birthday' => '12/03/1994', 'tags' => 'vip, school'],
            ['name' => 'Rahul', 'phone' => '8805123456'],
            ['name' => 'Repeat', 'phone' => '98765-43210'],
            ['name' => 'Short', 'phone' => '12345'],
            ['name' => 'Old', 'phone' => '9822001122', 'birthday' => '1990-01-05'],
        ]])->assertOk()->assertJson(['created' => 2, 'updated' => 1, 'skipped' => 2, 'preview' => false]);

        $priya = Customer::query()->where('phone', '9876543210')->sole();
        $this->assertSame('1994-03-12', $priya->birthday->toDateString());
        $this->assertSame(['vip', 'school'], $priya->tags);
        $this->assertSame('imported', $priya->source);
        $this->assertFalse($priya->whatsapp_consent);
        $this->assertNull($priya->consent_text);
        $this->assertSame('Old Name', $existing->refresh()->name);
        $this->assertSame('1990-01-05', $existing->birthday->toDateString());
    }

    public function test_import_records_consent_only_when_the_owner_confirms_and_never_for_opted_out_people(): void
    {
        $optedOut = Customer::factory()->for($this->shop)->create(['phone' => '9822001122', 'whatsapp_consent' => false, 'opted_out_at' => now()->subDay()]);

        $this->postJson('/api/v1/customers/import', ['consent' => true, 'rows' => [
            ['name' => 'Priya', 'phone' => '9876543210'],
            ['name' => 'Opted', 'phone' => '9822001122'],
        ]])->assertOk()->assertJson(['created' => 1]);

        $priya = Customer::query()->where('phone', '9876543210')->sole();
        $this->assertTrue($priya->whatsapp_consent);
        $this->assertSame('imported', $priya->consent_source);
        $this->assertNotNull($priya->consent_text);
        $this->assertFalse($optedOut->refresh()->whatsapp_consent);
        $this->assertNotNull($optedOut->opted_out_at);
    }

    public function test_an_import_preview_reports_the_counts_but_saves_nothing(): void
    {
        Customer::factory()->for($this->shop)->create(['phone' => '9822001122', 'whatsapp_consent' => true]);
        $before = Customer::query()->count();

        $this->postJson('/api/v1/customers/import', ['consent' => true, 'preview' => true, 'rows' => [
            ['name' => 'Priya', 'phone' => '9876543210'],
            ['name' => 'Same', 'phone' => '9822001122'],
            ['name' => 'Bad', 'phone' => '111'],
        ]])->assertOk()->assertJson(['created' => 1, 'updated' => 0, 'skipped' => 2, 'preview' => true]);

        $this->assertSame($before, Customer::query()->count());
    }

    public function test_import_is_validated(): void
    {
        $this->postJson('/api/v1/customers/import', ['consent' => true, 'rows' => []])->assertUnprocessable()->assertJsonValidationErrors('rows');
        $this->postJson('/api/v1/customers/import', ['rows' => [['phone' => '9876543210']]])->assertUnprocessable()->assertJsonValidationErrors('consent');
    }

    public function test_another_shops_contacts_and_enquiries_are_out_of_reach(): void
    {
        $other = Shop::factory()->ready()->create();
        $theirs = Customer::factory()->for($other)->lead('new')->create(['phone' => '9822001122']);
        $theirEnquiry = Enquiry::factory()->for($other)->create();
        Customer::factory()->for($this->shop)->lead('new')->create();

        $this->postJson("/api/v1/customers/{$theirs->id}/contacted", ['via' => 'call'])->assertNotFound();
        $this->patchJson("/api/v1/customers/{$theirs->id}", ['status' => 'won'])->assertNotFound();
        $this->patchJson("/api/v1/enquiries/{$theirEnquiry->id}", ['status' => 'closed'])->assertNotFound();
        $this->getJson('/api/v1/enquiries')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('summary.new', 0);
        $this->getJson('/api/v1/customers?status=new')->assertOk()->assertJsonPath('meta.total', 1);

        $this->postJson('/api/v1/customers/import', ['consent' => true, 'rows' => [['name' => 'Mine', 'phone' => '9822001122']]])
            ->assertOk()->assertJson(['created' => 1]);
        $this->assertSame('new', $theirs->refresh()->status);
        $this->assertFalse($theirs->whatsapp_consent);
        $this->assertSame(2, Customer::query()->where('phone', '9822001122')->count());
    }

    public function test_the_enquiry_inbox_lists_newest_first_and_replying_marks_the_lead_contacted(): void
    {
        $lead = Customer::factory()->for($this->shop)->lead('new')->create();
        $old = Enquiry::factory()->for($this->shop)->replied()->create(['source' => 'qr']);
        $new = Enquiry::factory()->for($this->shop)->create(['customer_id' => $lead->id]);

        $this->getJson('/api/v1/enquiries')->assertOk()
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.customer.id', $lead->id)
            ->assertJsonPath('summary.new', 1)
            ->assertJsonStructure(['data' => [['id', 'source', 'source_label', 'name', 'phone', 'message', 'status', 'whatsapp_link', 'tel_link']], 'meta']);
        $this->assertSame([$old->id], collect($this->getJson('/api/v1/enquiries?source=qr')->json('data'))->pluck('id')->all());
        $this->assertSame([$new->id], collect($this->getJson('/api/v1/enquiries?status=new')->json('data'))->pluck('id')->all());

        $this->patchJson("/api/v1/enquiries/{$new->id}", ['status' => 'replied'])
            ->assertOk()
            ->assertJsonPath('data.status', 'replied');
        $this->assertNotNull($new->refresh()->handled_at);
        $this->assertSame('contacted', $lead->refresh()->status);

        $this->patchJson("/api/v1/enquiries/{$new->id}", ['status' => 'new'])->assertOk();
        $this->assertNull($new->refresh()->handled_at);
        $this->patchJson("/api/v1/enquiries/{$new->id}", ['status' => 'done'])->assertUnprocessable();
    }

    /**
     * @return list<int>
     */
    private function ids(string $query): array
    {
        return array_map('intval', collect($this->getJson('/api/v1/customers'.$query)->json('data'))->pluck('id')->all());
    }
}
