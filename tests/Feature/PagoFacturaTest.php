<?php

use App\Models\User;
use Livewire\Livewire;

test('pago factura component renders successfully', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('pagos.facturas'));

    $response->assertStatus(200);
});

test('pago factura validates required fields on save', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pagos.pago-factura')
        ->call('store')
        ->assertHasErrors([
            'contrato_id' => 'required',
            'num_pago' => 'required',
            'fecha_pago' => 'required',
        ]);
});

test('pago factura validates detail fields when adding a detail', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pagos.pago-factura')
        ->call('addDetalle')
        ->assertHasErrors([
            'new_numfac' => 'required',
            'new_fechafac' => 'required',
            'new_valorfac' => 'required',
            'new_dependencia_id' => 'required',
            'new_uso_id' => 'required',
            'new_movirubro_id' => 'required',
        ]);
});
