<?php

namespace Tests\Feature;

use App\Models\PharmacyMedicine;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * تزامن حقيقي: عمليات PHP منفصلة باتصالات منفصلة بقاعدة بيانات واحدة (REQ-RES-04).
 * تعمل افتراضياً على ملف SQLite مؤقت، وعلى خادم قواعد بيانات عند ضبط PARALLEL_DB_CONNECTION.
 */
class ParallelReservationTest extends TestCase
{
    private const WORKERS = 6;

    private ?string $file = null;

    private string $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = getenv('PARALLEL_DB_CONNECTION') ?: 'sqlite';
        if ($this->connection === 'sqlite') {
            $this->file = tempnam(sys_get_temp_dir(), 'pharma_parallel_');
            config(['database.connections.sqlite.database' => $this->file]);
        } else {
            config(["database.connections.{$this->connection}.database" => getenv('PARALLEL_DB_DATABASE')]);
        }
        config(['database.default' => $this->connection]);
        DB::purge($this->connection);

        $this->artisan('migrate:fresh', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        DB::disconnect($this->connection);
        if ($this->file) {
            @unlink($this->file);
        }
        parent::tearDown();
    }

    public function test_only_one_of_simultaneous_requests_gets_the_last_unit(): void
    {
        $this->assertParallelRequestsReserveExactly(1);
    }

    public function test_simultaneous_requests_never_oversell_or_lose_available_units(): void
    {
        $this->assertParallelRequestsReserveExactly(3);
    }

    public function test_simultaneous_guests_with_the_same_phone_share_one_account(): void
    {
        $this->assertParallelRequestsReserveExactly(3, '+967733000111');
        $this->assertSame(1, User::where('phone', '+967733000111')->count());
    }

    private function assertParallelRequestsReserveExactly(int $available, ?string $phone = null): void
    {
        $stock = PharmacyMedicine::first();
        $stock->update(['available_quantity' => $available]);
        DB::disconnect($this->connection);

        $env = [
            'APP_ENV' => 'testing',
            'APP_KEY' => config('app.key'),
            'DB_CONNECTION' => $this->connection,
            'DB_DATABASE' => config("database.connections.{$this->connection}.database"),
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
        ];
        $start = microtime(true) + 1.5;
        $workers = [];
        for ($i = 0; $i < self::WORKERS; $i++) {
            $workers[$i] = new Process(
                [PHP_BINARY, base_path('tests/Support/reserve_worker.php'), (string) $stock->id, (string) $start, ...($phone ? [$phone] : [])],
                base_path(), $env, null, 60
            );
            $workers[$i]->start();
        }

        $results = array_map(function (Process $worker) {
            $worker->wait();

            return json_decode($worker->getOutput(), true) ?? ['status' => 0, 'message' => $worker->getOutput().$worker->getErrorOutput()];
        }, $workers);
        $details = json_encode($results, JSON_UNESCAPED_UNICODE);

        $statuses = array_count_values(array_column($results, 'status'));
        $this->assertSame($available, $statuses[201] ?? 0, $details);
        $this->assertSame(self::WORKERS - $available, $statuses[422] ?? 0, $details);
        foreach ($results as $result) {
            if ($result['status'] === 422) {
                $this->assertStringContainsString('أقل من الكمية المطلوبة', $result['message'], $details);
            }
        }

        $this->assertSame(0, $stock->fresh()->available_quantity);
        $this->assertSame('out_of_stock', $stock->fresh()->status);
        $this->assertSame($available, Reservation::count());
    }
}
