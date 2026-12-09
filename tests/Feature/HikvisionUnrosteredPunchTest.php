<?php

namespace Tests\Feature;

use App\Http\Controllers\HikvisionController;
use App\Http\Controllers\TimeCardController;
use App\Models\HikvisionDevice;
use App\Models\HikvisionEventLog;
use App\Services\Hikvision\HikvisionAttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HikvisionUnrosteredPunchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        $this->makeTables();
    }

    public function test_punch_without_a_roster_is_kept_and_can_be_imported_later(): void
    {
        $device = HikvisionDevice::create([
            'name' => 'Gate',
            'ip_address' => '192.168.1.21',
            'password_encrypted' => 'stored-secret',
            'webhook_token' => 'token-1',
        ]);
        $when = Carbon::parse('2026-03-04 08:15:00');

        $this->fakeAttendance(422, [
            'message' => 'No roster assigned for this employee on this date',
            'unrostered' => true,
        ]);

        $kept = app(HikvisionAttendanceService::class)->processPunch($device, [
            'employee_no' => '1000',
            'date' => '2026-03-04',
            'time' => '08:15:00',
            'event_at' => $when,
            'serial_no' => 15,
        ], 'sync');

        $this->assertSame('unrostered', $kept['status']);
        $this->assertSame(1, HikvisionEventLog::query()->where('status', 'unrostered')->count());

        $listed = app(HikvisionController::class)->unrosteredPunches(Request::create('/api/hikvision/unrostered', 'GET'));
        $this->assertSame(200, $listed->getStatusCode());
        $body = $listed->getData(true);
        $this->assertSame(1, $body['total_punches']);
        $this->assertSame('1000', $body['data'][0]['employee_no']);
        $this->assertSame('2026-03-04', $body['data'][0]['date']);

        $this->fakeAttendance(201, [
            'message' => 'Attendance recorded',
            'data' => ['id' => 44],
        ]);

        $again = app(HikvisionController::class)->reprocessUnrostered(Request::create('/api/hikvision/unrostered/reprocess', 'POST'));
        $this->assertSame(200, $again->getStatusCode());
        $this->assertSame(1, $again->getData(true)['data']['imported']);
        $this->assertSame(0, HikvisionEventLog::query()->where('status', 'unrostered')->count());
        $this->assertSame('imported', HikvisionEventLog::query()->first()->status);
        $this->assertSame(44, (int) HikvisionEventLog::query()->first()->time_card_id);
    }

    private function fakeAttendance(int $status, array $payload): void
    {
        $fake = \Mockery::mock(TimeCardController::class);
        $fake->shouldReceive('attendance')->andReturn(response()->json($payload, $status));
        $this->app->instance(TimeCardController::class, $fake);
    }

    private function makeTables(): void
    {
        Schema::dropIfExists('hikvision_event_logs');
        Schema::dropIfExists('hikvision_devices');
        Schema::dropIfExists('employees');

        Schema::create('hikvision_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ip_address');
            $table->text('password_encrypted');
            $table->boolean('is_active')->default(true);
            $table->boolean('webhook_enabled')->default(true);
            $table->boolean('polling_enabled')->default(true);
            $table->string('webhook_token', 64)->unique();
            $table->unsignedBigInteger('last_serial_no')->default(0);
            $table->timestamp('last_event_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hikvision_event_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('serial_no')->nullable();
            $table->string('employee_no')->nullable();
            $table->timestamp('event_time');
            $table->string('source', 20);
            $table->unsignedBigInteger('time_card_id')->nullable();
            $table->string('status', 30)->default('processed');
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('attendance_employee_no')->nullable();
            $table->string('full_name')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }
}
