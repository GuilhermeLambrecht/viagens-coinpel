<?php

namespace Tests\Feature\Drivers;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverPhotoTest extends TestCase
{
    use RefreshDatabase;

    private Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->driver = Driver::factory()->withoutLicense()->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_photo_is_updated_and_replaces_the_previous_one(): void
    {
        $this->put("/drivers/{$this->driver->id}/photo?page=2", ['photo' => UploadedFile::fake()->image('primeira.jpg')])
            ->assertRedirect("/drivers/{$this->driver->id}?page=2")
            ->assertSessionHas('success', 'Foto atualizada.');

        $firstPath = $this->driver->refresh()->photo_path;
        Storage::assertExists($firstPath);

        $this->put("/drivers/{$this->driver->id}/photo", ['photo' => UploadedFile::fake()->image('segunda.png')]);

        Storage::assertMissing($firstPath);
        Storage::assertExists($this->driver->refresh()->photo_path);
    }

    public function test_photo_can_be_sent_with_the_form(): void
    {
        $this->put("/drivers/{$this->driver->id}", $this->formData(['photo' => UploadedFile::fake()->image('foto.webp')]))->assertSessionHasNoErrors();
        $path = $this->driver->refresh()->photo_path;
        Storage::assertExists($path);

        // Salvar sem escolher outra foto mantém a atual.
        $this->put("/drivers/{$this->driver->id}", $this->formData())->assertSessionHasNoErrors();
        $this->assertSame($path, $this->driver->refresh()->photo_path);
    }

    public function test_current_photo_is_kept_when_the_new_one_cannot_be_saved(): void
    {
        $this->driver->replacePhoto(UploadedFile::fake()->image('atual.jpg'));
        $currentPath = $this->driver->photo_path;

        $this->put("/drivers/{$this->driver->id}/photo", ['photo' => $this->photoThatCannotBeSaved()])->assertServerError();

        $this->assertSame($currentPath, $this->driver->refresh()->photo_path);
        Storage::assertExists($currentPath);
    }

    public function test_form_saves_nothing_when_the_photo_cannot_be_saved(): void
    {
        $this->put("/drivers/{$this->driver->id}", $this->formData(['name' => 'Outro nome', 'photo' => $this->photoThatCannotBeSaved()]))->assertServerError();

        $this->assertNotSame('Outro nome', $this->driver->refresh()->name);
    }

    public function test_only_images_up_to_two_megabytes_are_accepted(): void
    {
        $url = "/drivers/{$this->driver->id}/photo";

        $this->put($url)->assertSessionHasErrors(['photo' => 'Escolha uma foto.']);
        $this->put($url, ['photo' => UploadedFile::fake()->create('contrato.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['photo' => 'A foto deve ser uma imagem JPG, PNG ou WebP.']);
        $this->put($url, ['photo' => UploadedFile::fake()->image('grande.jpg')->size(2049)])
            ->assertSessionHasErrors(['photo' => 'A foto deve ter até 2 MB.']);

        $this->assertNull($this->driver->refresh()->photo_path);
    }

    public function test_photo_only_opens_for_who_is_logged_in(): void
    {
        $this->get("/drivers/{$this->driver->id}/photo")->assertNotFound();

        $this->driver->replacePhoto(UploadedFile::fake()->image('foto.jpg'));

        $this->get('/drivers')->assertSee($this->driver->photoUrl());
        $this->get($this->driver->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('Cache-Control', 'max-age=3600, private');

        $this->post('/logout');
        $this->get($this->driver->photoUrl())->assertRedirect('/login');
    }

    public function test_photo_missing_from_the_disk_is_not_found(): void
    {
        $driver = Driver::factory()->create();
        $driver->replacePhoto(UploadedFile::fake()->image('carlos.jpg'));

        $this->get($driver->photoUrl())->assertOk();

        Storage::delete($driver->photo_path);

        $this->get($driver->photoUrl())->assertNotFound();
    }

    public function test_photo_is_deleted_with_the_driver(): void
    {
        $this->driver->replacePhoto(UploadedFile::fake()->image('foto.jpg'));

        $this->driver->delete();

        Storage::assertMissing($this->driver->photo_path);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return [
            ...$this->driver->only(['name', 'registration_number', 'cpf', 'rg', 'zip_code', 'street', 'street_number', 'city', 'email', 'phone']),
            'birth_date' => '1990-01-01', 'state' => 'RS', 'has_license' => '0',
            ...$overrides,
        ];
    }

    /**
     * Uma pasta com o mesmo nome do arquivo impede a gravação, como faria um disco cheio.
     */
    private function photoThatCannotBeSaved(): File
    {
        $photo = UploadedFile::fake()->image('nova.jpg');
        Storage::makeDirectory($photo->hashName('drivers'));

        return $photo;
    }
}
