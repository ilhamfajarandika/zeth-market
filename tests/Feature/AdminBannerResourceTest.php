<?php

namespace Tests\Feature;

use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBannerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_banner_upload_must_be_three_to_one(): void
    {
        Livewire::test(CreateBanner::class)
            ->fillForm(['image' => UploadedFile::fake()->image('salah.png', 1600, 900)])
            ->call('create')
            ->assertHasFormErrors(['image']);

        Livewire::test(CreateBanner::class)
            ->fillForm(['image' => UploadedFile::fake()->image('pas.png', 2172, 724)])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_old_banner_can_be_edited_without_reuploading(): void
    {
        Storage::disk('public')->put('banners/lama.webp', 'lama');
        $banner = Banner::factory()->create(['image' => 'banners/lama.webp']);

        Livewire::test(EditBanner::class, ['record' => $banner->getRouteKey()])
            ->fillForm(['title' => 'Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Baru', $banner->refresh()->title);
    }
}
