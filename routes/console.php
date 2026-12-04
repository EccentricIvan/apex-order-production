<?php

use App\Models\User;
use Database\Seeders\ApexDemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('apex:admin', function () {
    $data = [
        'name' => $this->ask('Administrator name'),
        'email' => $this->ask('Administrator email'),
        'password' => $this->secret('Password (at least 12 characters)'),
    ];
    $validator = Validator::make($data, ['name' => 'required|string|max:120', 'email' => 'required|email|max:180|unique:users,email', 'password' => 'required|string|min:12|max:72']);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }
    $admin = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password'])]);
    $admin->role = 'admin';
    $admin->save();
    $this->info('Administrator created.');

    return 0;
})->purpose('Create an Apex administrator account');

Artisan::command('apex:demo {--password= : Set a shared demo password}', function () {
    if (! app()->environment('local')) {
        $this->error('Demo data is available in the local environment only.');

        return 1;
    }
    if (DB::table('users')->exists()) {
        $this->error('Demo setup requires an empty database.');

        return 1;
    }
    $password = $this->option('password') ?? Str::password(20);
    if (strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Choose a password of 12 to 72 bytes.');

        return 1;
    }
    (new ApexDemoSeeder)->run($password);
    $this->info('Demo users use ROLE@example.test (admin, sales, designer, craftsman, accountant, client).');
    $this->line('Shared demo password: '.$password);

    return 0;
})->purpose('Populate an empty local database with demonstration data');
