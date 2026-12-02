<?php

namespace App\Console\Commands;

use Database\Seeders\SampleSchoolSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:seed-sample-data {--password= : Password for every sample account; a random one is shown when omitted} {--force : Run in production without asking}')]
#[Description('Add a sample school (administrator, teachers, learners, parents, marks and more) so every role can be tried')]
class SeedSampleData extends Command
{
    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force') && ! $this->confirm('This is production. Add the sample school anyway?')) {
            $this->warn('Nothing was added.');

            return self::FAILURE;
        }

        $password = (string) $this->option('password');
        if ($password !== '' && strlen($password) < 8) {
            $this->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }

        app(SampleSchoolSeeder::class)->setContainer($this->laravel)->setCommand($this)->__invoke($password === '' ? [] : ['password' => $password]);

        return self::SUCCESS;
    }
}
