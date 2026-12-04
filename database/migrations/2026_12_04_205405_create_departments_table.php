<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Departemen per cabang. Dokumen (WO, PR, OP) tetap menyimpan kode departemen (kolom `department`),
 * karena kode itu juga bagian dari nomor dokumen.
 */
return new class extends Migration
{
    /** Departemen bawaan yang sebelumnya dipakai semua cabang. */
    private const DEFAULTS = ['BAR' => 'Bar', 'KIT' => 'Kitchen', 'SRV' => 'Service', 'OTH' => 'Other'];

    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('code', 3);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['branch_id', 'code']);
        });

        // Cabang yang sudah ada mendapat departemen bawaan, agar dokumen lama tetap punya nama departemen.
        $now = now();
        foreach (DB::table('branches')->pluck('id') as $branchId) {
            foreach (self::DEFAULTS as $code => $name) {
                DB::table('departments')->insert([
                    'branch_id' => $branchId, 'code' => $code, 'name' => $name,
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
