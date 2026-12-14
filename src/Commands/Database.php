<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[AsCommand(name: 'typicms:database', description: 'Set database credentials in .env file')]
class Database extends Command
{
    public function __construct(
        protected Filesystem $files,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $contents = $this->getKeyFile();

        $dbName = (string) ($this->argument('database') ?? text(
            label: 'Choose a database name',
            placeholder: $this->guessDatabaseName(),
            default: $this->guessDatabaseName(),
            required: 'The database name is required.',
            hint: 'The database will be created if it doesn’t exist.',
        ));

        $connection = (string) config('database.default');
        $driver = config()->string("database.connections.{$connection}.driver");
        $defaultPort = (string) config("database.connections.{$connection}.port", $driver === 'pgsql' ? '5432' : '3306');
        $defaultUserName = $driver === 'pgsql' ? 'postgres' : 'root';

        $dbAddress = text(
            label: 'What is your database server address?',
            placeholder: '127.0.0.1',
            default: '127.0.0.1',
            required: 'The database server address is required.',
        );
        $dbPort = text(
            label: 'What is your database server port?',
            placeholder: $defaultPort,
            default: $defaultPort,
            required: 'The database server port is required.',
        );
        $dbUserName = text(
            label: 'What is your database server username?',
            default: $defaultUserName,
            required: 'The database server username is required.',
        );
        $dbPassword = password(label: 'What is your database server password?');

        $this->components->task('Updating .env file with database credentials', function () use (&$contents, $dbAddress, $dbPort, $dbName, $dbUserName, $dbPassword): void {
            $search = [
                '/('.preg_quote('DB_HOST=', '/').')(.*)/',
                '/('.preg_quote('DB_PORT=', '/').')(.*)/',
                '/('.preg_quote('DB_DATABASE=', '/').')(.*)/',
                '/('.preg_quote('DB_USERNAME=', '/').')(.*)/',
                '/('.preg_quote('DB_PASSWORD=', '/').')(.*)/',
            ];
            $replace = [
                '${1}'.$dbAddress,
                '${1}'.$dbPort,
                '${1}'.$dbName,
                '${1}'.$dbUserName,
                '${1}'.$dbPassword,
            ];
            $contents = (string) preg_replace($search, $replace, $contents);

            $this->files->put('.env', $contents);
        });

        $config = $this->laravel->make(Repository::class);
        $config->set("database.connections.{$connection}.host", $dbAddress);
        $config->set("database.connections.{$connection}.port", $dbPort);
        $config->set("database.connections.{$connection}.username", $dbUserName);
        $config->set("database.connections.{$connection}.password", $dbPassword);
        $config->set("database.connections.{$connection}.database", $driver === 'pgsql' ? 'postgres' : null);

        DB::purge();

        $this->components->task('Creating database', function () use ($dbName, $driver): void {
            if (! $this->databaseExists($dbName, $driver)) {
                Schema::createDatabase($dbName);
            }
        });

        $config->set("database.connections.{$connection}.database", $dbName);

        DB::purge();

        if (Schema::getTables() !== []) {
            $this->components->error('The database '.$dbName.' is not empty, no migration and seed were done.');
        } else {
            $this->components->task('Migrating and seeding database', function (): void {
                $this->callSilently('migrate');
                $this->callSilently('db:seed');
            });
        }
    }

    private function databaseExists(string $dbName, string $driver): bool
    {
        if ($driver === 'pgsql') {
            return DB::table('pg_database')->where('datname', $dbName)->exists();
        }

        return collect(Schema::getSchemas())->contains('name', $dbName);
    }

    /** @return array<int, array<int, int|string>> */
    #[Override]
    protected function getArguments(): array
    {
        return [
            ['database', InputArgument::OPTIONAL, 'The database name'],
        ];
    }

    protected function getKeyFile(): string
    {
        return $this->files->exists('.env') ? $this->files->get('.env') : $this->files->get('.env.example');
    }

    private function guessDatabaseName(): string
    {
        return Str::slug(Str::before(basename(dirname(app_path())), '.'));
    }
}
