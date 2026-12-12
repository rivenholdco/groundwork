<?php

use App\Models\Material;
use App\Models\User;

test('an unknown address explains itself in the visitor\'s language', function () {
    $this->get('/nope')->assertNotFound()->assertSee(['This page does not exist', 'Go to the start page']);

    $this->post(route('locale.update'), ['locale' => 'id']);
    $this->get('/nope')->assertNotFound()->assertSee('Halaman ini tidak ada');
});

test('someone else\'s material says it is private', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('materials.show', Material::factory()->create()))
        ->assertForbidden()
        ->assertSee('It belongs to another account.');
});

test('every error page renders', function (int $status) {
    $this->view("errors.{$status}")->assertSee('Go to the start page');
})->with([403, 404, 419, 429, 500, 503]);
