<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\File;
use TypiCMS\Modules\Core\Models\User;

beforeEach(function (): void {
    $this->folder = File::query()->create(['type' => 'f', 'name' => 'Photos']);

    $this->image = File::query()->create([
        'type' => 'i',
        'name' => 'photo.jpg',
        'path' => 'files/photo.jpg',
        'extension' => 'jpg',
        'mimetype' => 'image/jpeg',
        'folder_id' => $this->folder->id,
    ]);

    $this->actingAs(User::factory()->create(['superuser' => true]));
});

test('the edit url opens the file in the file manager', function (): void {
    $this->get("/admin/files/{$this->image->id}/edit")
        ->assertOk()
        ->assertSee('<file-manager-content', false)
        ->assertSee(':initial-file="'.e(json_encode([
            'id' => $this->image->id,
            'name' => 'photo.jpg',
            'type' => 'i',
            'folder_id' => $this->folder->id,
        ])).'"', false);
});

test('the files page opens no file', function (): void {
    $this->get('/admin/files')
        ->assertOk()
        ->assertSee('<file-manager-content', false)
        ->assertDontSee(':initial-file', false);
});

test('files are no longer updated through the admin form', function (): void {
    $this->put("/admin/files/{$this->image->id}", ['name' => 'sunset.jpg'])
        ->assertMethodNotAllowed();
});
