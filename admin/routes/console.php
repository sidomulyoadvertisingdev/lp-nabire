<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('admin:create {email}', function (string $email) {
    $password = $this->secret('Kata sandi admin, minimal 12 karakter');
    $input = Validator::make(compact('email', 'password'), [
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:12',
    ])->validate();

    User::create([
        'name' => 'Admin Mebel',
        'email' => $input['email'],
        'password' => Hash::make($input['password']),
    ]);

    $this->info('Akun admin dibuat.');
})->purpose('Membuat akun panel admin');
