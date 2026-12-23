<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/**
 * Shows the website with example data. It always uses its own database, so the real data of the office is never touched.
 */
class RunDemo extends Command
{
    public const string DATABASE = 'hybrid_exchange_demo';

    protected $signature = 'demo
        {--reset : Delete the demo data and create it again}
        {--no-server : Only prepare the data}
        {--port=8010 : The port of the demo website}';

    protected $description = 'Open the website with example data in its own demo database.';

    public function handle(): int
    {
        // With a saved configuration, the server would ignore the name of the demo database and open the real one.
        if (app()->isProduction() || app()->configurationIsCached()) {
            $this->error('The demo does not run on a production website. Run "php artisan optimize:clear" on your own computer first.');

            return self::FAILURE;
        }

        $this->useDatabase('');
        DB::statement('create database if not exists `'.self::DATABASE.'` character set utf8mb4 collate utf8mb4_unicode_ci');
        $this->useDatabase(self::DATABASE);

        if ($this->option('reset') || ! DB::getSchemaBuilder()->hasTable('trade_requests')) {
            $this->callSilently('migrate:fresh', ['--force' => true]);
            $this->callSilently('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
            $this->info('The demo data is ready in the database '.self::DATABASE.'.');
        }

        $this->table(['Person', 'Page', 'Email', 'Password'], [
            ['Office Owner', '/login', 'owner@example.com', 'password'],
            ['Employee', '/login', 'employee@example.com', 'password'],
            ['Client', '/client/login', 'client@example.com', 'password'],
        ]);

        return $this->option('no-server') ? self::SUCCESS : $this->serve();
    }

    private function useDatabase(string $name): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.url' => null, 'database.connections.mysql.database' => $name]);
        DB::purge('mysql');
        Cache::forgetDriver();
    }

    private function serve(): int
    {
        // Another name than 127.0.0.1 keeps the login of the demo apart from the login of the normal website.
        $address = 'localhost:'.(int) $this->option('port');
        $this->info('Demo website: http://'.$address.' (press Ctrl+C to stop)');

        $result = Process::path(public_path())
            ->forever()
            ->env([
                'APP_URL' => 'http://'.$address,
                'DB_CONNECTION' => 'mysql',
                'DB_DATABASE' => self::DATABASE,
                'DB_URL' => '',
                'CACHE_PREFIX' => 'demo-',
            ])
            ->run([PHP_BINARY, '-S', $address, base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')]);

        if ($result->failed()) {
            $this->error('The demo website stopped. Is the port '.$this->option('port').' already used? Try --port=8020.');
        }

        return $result->successful() ? self::SUCCESS : self::FAILURE;
    }
}
