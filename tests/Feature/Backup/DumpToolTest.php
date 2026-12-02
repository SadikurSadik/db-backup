<?php

use App\Services\Backup\DumpTool;
use Illuminate\Support\Facades\Process;

it('detects whether mysqldump can skip only table data', function (string $help, int $exitCode, bool $expected) {
    Process::fake(['*' => Process::result(output: $help, exitCode: $exitCode)]);

    expect((new DumpTool)->supportsIgnoreTableData())->toBe($expected);
})->with([
    'MariaDB dump tool' => ["  --ignore-table=name  Do not dump the specified table.\n  --ignore-table-data=name  Do not dump the specified table data.", 0, true],
    'Oracle mysqldump' => ['  --ignore-table=name  Do not dump the specified table.', 0, false],
    'missing binary' => ['', 127, false],
]);

it('asks the configured mysqldump binary', function () {
    config(['backup.dump_binary_path' => '/opt/mariadb/bin/']);
    Process::fake();

    (new DumpTool)->supportsIgnoreTableData();

    Process::assertRan(fn ($process) => $process->command === ['/opt/mariadb/bin/mysqldump', '--help']);
});
