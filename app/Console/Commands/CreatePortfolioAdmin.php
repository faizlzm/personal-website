<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreatePortfolioAdmin extends Command
{
    protected $signature = 'portfolio:create-admin';
    protected $description = 'Create the initial portfolio administrator interactively';

    public function handle(): int
    {
        if (User::where('is_admin', true)->exists()) {
            $this->error('An administrator already exists. No account was changed.');
            return self::FAILURE;
        }
        $data = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (minimum 12 characters)'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required','string','max:150'],
            'email' => ['required','email','max:254','unique:users,email'],
            'password' => ['required','confirmed',Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) { $this->error($error); }
            return self::FAILURE;
        }
        $user = new User;
        $user->fill($validator->safe()->only(['name','email','password']));
        $user->is_admin = true;
        $user->is_active = true;
        $user->save();
        $this->info('Administrator created. Configure and test MFA before any public deployment.');
        return self::SUCCESS;
    }
}
