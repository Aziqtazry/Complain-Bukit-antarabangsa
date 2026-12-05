<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('staff:create {email} {--temporary : Require a new password at first sign-in}', function () {
    $email = strtolower(trim($this->argument('email')));
    $name = trim((string) $this->ask('Nama petugas'));
    $temporary = (bool) $this->option('temporary');
    $minimum = $temporary ? 8 : 12;
    $password = $this->secret("Kata laluan ({$minimum}–72 aksara)") ?? '';

    $validator = Validator::make(compact('email', 'name', 'password'), [
        'email' => ['required', 'email', 'max:254', 'unique:users,email'],
        'name' => ['required', 'max:100'],
        'password' => ['required', 'string', 'min:'.$minimum],
    ]);

    if ($validator->fails() || strlen($password) > 72) {
        $this->error($validator->errors()->first() ?: 'Kata laluan mesti mempunyai maksimum 72 bait.');

        return 1;
    }

    (new User(compact('email', 'name', 'password')))->forceFill([
        'is_staff' => true,
        'must_change_password' => $temporary,
    ])->save();
    $this->info('Akaun petugas telah dicipta.');

    return 0;
})->purpose('Create a staff account for the complaint portal');
