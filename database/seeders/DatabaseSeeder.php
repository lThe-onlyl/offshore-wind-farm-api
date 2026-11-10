<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['username' => 'user'], [
            'password' => Hash::make('user12345'),
            'role' => null
        ]);

        User::updateOrCreate(['username' => 'bob'], [
            'password' => Hash::make('bob12345'),
            'role' => 'operator'
        ]);

        User::updateOrCreate(['username' => 'alice'], [
            'password' => Hash::make('alice12345'),
            'role' => 'admin'
        ]);
    }
}
