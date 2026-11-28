<?php

use App\Models\RefKdKlasifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function classificationRetentionUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('master.klasifikasi'));

    return $user;
}

it('stores and updates classification retention fields', function () {
    $user = classificationRetentionUser();

    $this->actingAs($user)
        ->post(route('ref.klasifikasi.store'), [
            'kode' => '099',
            'nama' => 'Retensi Uji',
            'retention_years' => 5,
            'retention_action' => 'destroy',
        ])
        ->assertRedirect(route('ref.klasifikasi.index'));

    $classification = RefKdKlasifikasi::query()->where('kode', '099')->sole();

    expect($classification->retention_years)->toBe(5)
        ->and($classification->retention_action)->toBe('destroy');

    $this->actingAs($user)
        ->patch(route('ref.klasifikasi.update', $classification->id), [
            'nama' => 'Retensi Uji Diperbarui',
            'is_active' => true,
            'retention_years' => null,
            'retention_action' => 'permanent',
        ])
        ->assertRedirect(route('ref.klasifikasi.index'));

    $classification->refresh();

    expect($classification->retention_years)->toBeNull()
        ->and($classification->retention_action)->toBe('permanent')
        ->and($classification->nama)->toBe('Retensi Uji Diperbarui');
});

it('rejects invalid retention values', function () {
    $user = classificationRetentionUser();

    $this->actingAs($user)
        ->post(route('ref.klasifikasi.store'), [
            'kode' => '098',
            'nama' => 'Retensi Tidak Valid',
            'retention_years' => 0,
            'retention_action' => 'delete',
        ])
        ->assertSessionHasErrors(['retention_years', 'retention_action']);

    expect(RefKdKlasifikasi::query()->where('kode', '098')->exists())->toBeFalse();
});
