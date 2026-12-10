<?php

namespace Tests\Feature\Sales;

use App\Domain\Documents\DocumentNumberer;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Real concurrency on PostgreSQL: several OS processes take numbers from the same sequence
 * at the same time, each on its own database connection. Every number must be unique and
 * the sequence must have no gaps.
 */
class NumberingConcurrencyTest extends TestCase
{
    private const WORKERS = 8;

    private const PER_WORKER = 5;

    public function test_parallel_processes_get_unique_gap_free_numbers(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl extension not available');
        }

        // A second connection outside the test transaction, so child processes can see the data.
        config(['database.connections.pgsql_concurrency' => config('database.connections.pgsql')]);
        $conn = DB::connection('pgsql_concurrency');
        $companyId = $conn->table('companies')->insertGetId([
            'legal_name' => 'Ujian Serentak', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $outDir = sys_get_temp_dir().'/kf-seq-'.bin2hex(random_bytes(4));
        mkdir($outDir);

        try {
            $pids = [];
            for ($w = 0; $w < self::WORKERS; $w++) {
                $pid = pcntl_fork();
                if ($pid === 0) {
                    $this->runWorker($companyId, "{$outDir}/{$w}.txt");
                }
                $pids[] = $pid;
            }

            foreach ($pids as $pid) {
                pcntl_waitpid($pid, $status);
            }

            $numbers = [];
            foreach (glob("{$outDir}/*.txt") as $file) {
                $numbers = [...$numbers, ...array_filter(explode("\n", file_get_contents($file)))];
            }

            $expected = self::WORKERS * self::PER_WORKER;
            $this->assertCount($expected, $numbers, 'Every worker must have finished all its numbers');
            $this->assertCount($expected, array_unique($numbers), 'No duplicate numbers');

            $values = array_map(fn ($n) => (int) substr($n, -4), $numbers);
            sort($values);
            $this->assertSame(range(1, $expected), $values, 'No gaps');
        } finally {
            $conn->table('document_sequences')->where('company_id', $companyId)->delete();
            $conn->table('companies')->where('id', $companyId)->delete();
            array_map('unlink', glob("{$outDir}/*.txt"));
            rmdir($outDir);
        }
    }

    private function runWorker(int $companyId, string $outFile): never
    {
        // Never touch the parent's connections in the child (not even to close them: closing an
        // inherited SSL socket breaks it for the parent). Open a brand-new connection instead.
        config(['database.connections.pgsql_worker' => config('database.connections.pgsql')]);
        DB::setDefaultConnection('pgsql_worker');

        $company = (new Company)->forceFill(['id' => $companyId]);
        $company->exists = true;
        $out = [];

        for ($i = 0; $i < self::PER_WORKER; $i++) {
            $out[] = DB::transaction(function () use ($company) {
                $number = app(DocumentNumberer::class)->next($company, 'invoice', 'INV', 2026);
                usleep(random_int(0, 3000)); // hold the lock a little to force contention

                return $number;
            });
        }

        file_put_contents($outFile, implode("\n", $out)."\n");

        // Exit without running destructors, which would close sockets shared with the parent.
        posix_kill(getmypid(), SIGKILL);
        exit(0);
    }
}
