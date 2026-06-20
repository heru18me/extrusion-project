<?php

namespace App\Events;

use App\Models\MachineLog;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * MachineLogUpdated — Broadcast via Laravel Reverb (WebSocket).
 *
 * Channel: private-machine.{machine_id}
 * Trigger:  every POST /api/v1/logs
 *
 * Payload per API_CONTRACT.md § WebSocket Event.
 */
class MachineLogUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $payload;

    public function __construct(MachineLog $log)
    {
        // Load relationships needed for the payload
        $log->loadMissing(['machine', 'operator']);
        $machine = $log->machine;

        $this->payload = [
            'machine_id'     => $machine->id,
            'machine_number' => $machine->machine_number,
            'machine_status' => $log->machine_status,
            'input_mode'     => $machine->input_mode,
            'operator_name'  => $log->operator?->name,
            'off_note'       => $log->off_note,
            'rpm'            => $log->rpm,
            'rpm_pct'        => $this->pct($log->rpm, $machine->max_rpm),
            'line_speed'     => $log->line_speed,
            'speed_pct'      => $this->pct($log->line_speed, $machine->max_line_speed),
            'blower_hz'      => $log->blower_hz,
            'blower_pct'     => $this->pct($log->blower_hz, $machine->max_blower_hz),
            'output_kg_hr'   => $log->output_kg_hr !== null ? round($log->output_kg_hr, 2) : null,
            'yield_value'    => $log->yield_value !== null ? round($log->yield_value, 3) : null,
            'bur_value'      => $log->bur_value !== null ? round($log->bur_value, 3) : null,
            'logged_at'      => $log->logged_at,
        ];
    }

    /**
     * Broadcast on private channel per machine.
     * Flutter subscribes to private-machine.{machine_id}.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('machine.' . $this->payload['machine_id']),
        ];
    }

    /**
     * Custom event name for Flutter listener.
     */
    public function broadcastAs(): string
    {
        return 'MachineLogUpdated';
    }

    /**
     * The data to broadcast.
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Calculate % of max. Returns null if max is 0 or value is null.
     */
    private function pct(?float $value, float $max): ?float
    {
        if ($max <= 0 || $value === null) {
            return null;
        }

        return round(($value / $max) * 100, 2);
    }
}
