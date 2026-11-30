<?php

use App\Livewire\Kols\Show;
use App\Models\Kol;
use App\Models\Persona;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

test('kol has many to many relationship with personas and products', function () {
    $kol = Kol::create([
        'name' => 'Test Creator',
        'rate_card' => 5000000,
    ]);

    $persona1 = Persona::create([
        'name' => 'Motovlog Rider',
        'category' => 'Automotive',
    ]);
    $persona2 = Persona::create([
        'name' => 'Urban Commuter',
        'category' => 'Automotive',
    ]);

    $product1 = Product::create([
        'name' => 'Metro Ride 20L',
        'category' => 'Backpack',
        'price' => 450000,
    ]);
    $product2 = Product::create([
        'name' => 'Aichi Waistbag',
        'category' => 'Waistbag',
        'price' => 190000,
    ]);

    $kol->personas()->sync([$persona1->id, $persona2->id]);
    $kol->products()->sync([$product1->id, $product2->id]);

    expect($kol->fresh()->personas)->toHaveCount(2);
    expect($kol->fresh()->products)->toHaveCount(2);
});

test('livewire show component syncs personas and products on save', function () {
    $user = User::factory()->create();
    $kol = Kol::create([
        'name' => 'Test Creator 2',
        'rate_card' => 2000000,
    ]);

    $persona = Persona::create(['name' => 'Reviewer Action Figure', 'category' => 'Pop Culture']);
    $product = Product::create(['name' => 'Gaesa Backpack', 'category' => 'Backpack', 'price' => 380000]);

    Livewire::actingAs($user)
        ->test(Show::class, ['kolId' => $kol->id])
        ->set('selectedPersonaIds', [$persona->id])
        ->set('selectedProductIds', [$product->id])
        ->call('saveAdminInfo')
        ->assertHasNoErrors();

    expect($kol->fresh()->personas->pluck('id')->all())->toContain($persona->id);
    expect($kol->fresh()->products->pluck('id')->all())->toContain($product->id);
});

