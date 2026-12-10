<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class InstallCommand extends Command
{
    protected $signature = 'kotakflash:install
        {--company= : Legal name of the business as registered}
        {--name= : Name of the first Admin}
        {--email= : Email of the first Admin}
        {--password= : Password (prompted when left out)}';

    protected $description = 'Create the company and its first Admin user (run once)';

    public function handle(AuditLogger $audit): int
    {
        if (Company::query()->exists()) {
            $this->error('A company already exists. Add more users from Settings > Users.');

            return self::FAILURE;
        }

        $input = [
            'company' => $this->option('company') ?: text('Legal name of the business', required: true),
            'name' => $this->option('name') ?: text('Admin name', required: true),
            'email' => strtolower($this->option('email') ?: text('Admin email', required: true)),
            'password' => $this->option('password') ?: password('Admin password', required: true),
        ];

        $validator = Validator::make($input, [
            'company' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $this->call('db:seed', [
            '--class' => RolesAndPermissionsSeeder::class,
            '--force' => true,
        ]);

        DB::transaction(function () use ($input, $audit) {
            $company = Company::create(['legal_name' => $input['company']]);

            $user = new User(['name' => $input['name'], 'email' => $input['email'], 'password' => $input['password']]);
            $user->company()->associate($company);
            $user->save();
            $user->assignRole(Role::Admin->value);

            $audit->record('company.created', $company, null, ['legal_name' => $company->legal_name], actor: $user);
            $audit->record('user.created', $user, null, ['email' => $user->email, 'role' => Role::Admin->value], actor: $user);
        });

        $this->info('Done. Sign in and turn on two-factor authentication under Settings > Security.');

        return self::SUCCESS;
    }
}
