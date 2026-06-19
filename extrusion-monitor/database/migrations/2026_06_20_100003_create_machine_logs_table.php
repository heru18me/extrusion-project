<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('machine_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete(); // null jika OFF
            $table->tinyInteger('shift'); // 1=Pagi, 2=Malam
            $table->boolean('machine_status'); // ON/OFF
            $table->text('off_note')->nullable(); // wajib jika OFF — divalidasi di API

            // Data operasional (nullable saat OFF)
            $table->float('rpm')->nullable();
            $table->float('line_speed')->nullable();
            $table->float('blower_hz')->nullable();
            $table->float('stabilizer_size')->nullable();

            // Kalkulasi (computed di server, disimpan sebagai snapshot)
            $table->float('output_kg_hr')->nullable();
            $table->float('yield_value')->nullable();  // null jika RPM = 0
            $table->float('bur_value')->nullable();    // null jika effective_size = 0

            // Snapshot nilai max saat log dibuat (immutable historical record)
            $table->float('snapshot_max_rpm');
            $table->float('snapshot_max_speed');
            $table->float('snapshot_max_blower');
            $table->float('snapshot_die_head');

            $table->timestamp('logged_at');
            $table->timestamps();

            // Indexes untuk performa query dashboard dan laporan
            $table->index(['machine_id', 'logged_at']);
            $table->index(['operator_id', 'logged_at']);
            $table->index('machine_status');
            $table->index('shift');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('machine_logs');
    }
};
