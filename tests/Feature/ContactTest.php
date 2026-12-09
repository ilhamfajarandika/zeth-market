<?php

namespace Tests\Feature;

use App\Enums\ContactType;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Models\Contact;
use App\Models\GameAccount;
use App\Models\User;
use Filament\Actions\CreateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false, 'services.whatsapp.admin_number' => '089900001111']);
    }

    public function test_admin_can_create_contact(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageContacts::class)
            ->callAction(CreateAction::class, ['type' => 'instagram', 'value' => '@zeth.market', 'label' => 'IG Resmi', 'sort' => 1, 'is_active' => true])
            ->assertHasNoFormErrors();

        $contact = Contact::query()->sole();
        $this->assertSame(ContactType::Instagram, $contact->type);
        $this->assertSame('https://www.instagram.com/zeth.market', $contact->url());
    }

    public function test_contact_value_must_match_its_type(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            ['instagram', 'javascript:alert(1)'],
            ['instagram', 'https://evil.test/x'],
            ['whatsapp', '12345'],
            ['email', 'bukan-email'],
        ] as [$type, $value]) {
            Livewire::test(ManageContacts::class)
                ->callAction(CreateAction::class, ['type' => $type, 'value' => $value, 'sort' => 0, 'is_active' => true])
                ->assertHasFormErrors(['value']);
        }

        $this->assertSame(0, Contact::query()->count());
    }

    public function test_storefront_shares_only_active_contacts_in_order(): void
    {
        Contact::factory()->create(['type' => ContactType::Email, 'value' => 'cs@toko.test', 'sort' => 2]);
        Contact::factory()->create(['type' => ContactType::TikTok, 'value' => '@toko', 'label' => 'TikTok Toko', 'sort' => 1]);
        Contact::factory()->create(['sort' => 0, 'is_active' => false]);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->has('contacts', 2)
            ->where('contacts.0', ['type' => 'tiktok', 'typeLabel' => 'TikTok', 'label' => 'TikTok Toko', 'url' => 'https://www.tiktok.com/@toko'])
            ->where('contacts.1.url', 'mailto:cs@toko.test')
            ->where('contacts.1.label', 'cs@toko.test'));
    }

    public function test_first_active_whatsapp_contact_replaces_env_number(): void
    {
        Contact::factory()->whatsapp('0811-0000-0000')->create(['sort' => 0, 'is_active' => false]);
        Contact::factory()->whatsapp('0812-3456-7890')->create(['sort' => 1]);
        Contact::factory()->whatsapp('081299998888')->create(['sort' => 2]);
        GameAccount::factory()->create();

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('links.whatsapp', 'https://wa.me/6281234567890')
            ->where('availableAccounts.0.whatsappUrl', fn (string $url) => str_starts_with($url, 'https://wa.me/6281234567890?text=')));
    }

    public function test_env_number_is_used_when_no_whatsapp_contact_exists(): void
    {
        Contact::factory()->create();

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('links.whatsapp', 'https://wa.me/6289900001111'));
    }
}
