<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 5)->unique();
            $table->string('name');
            $table->string('google_place_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('branch_user', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['branch_id', 'user_id']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value')->nullable();
            $table->timestamps();
        });

        // Nomor urut dokumen: reset per bulan, per cabang, per departemen.
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->string('doc_type', 2); // WO | PR | OP
            $table->string('department', 3); // BAR | KIT | SRV | OTH
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['branch_id', 'doc_type', 'department', 'year', 'month'], 'doc_seq_unique');
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('branch_id')->constrained();
            $table->date('date');
            $table->string('department', 3);
            $table->string('type', 20); // perbaikan | maintenance
            $table->text('description');
            $table->unsignedBigInteger('estimated_cost');
            $table->unsignedBigInteger('actual_cost')->nullable();
            $table->string('work_status', 20)->default('waiting'); // waiting | on_progress | done
            $this->approvalColumns($table);
            $this->commonColumns($table);
        });

        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('branch_id')->constrained();
            $table->date('date');
            $table->string('department', 3);
            $table->unsignedBigInteger('total_estimated')->default(0);
            $table->unsignedBigInteger('total_actual')->nullable();
            $table->string('purchase_status', 20)->default('waiting'); // waiting | belum_dibeli | sudah_dibeli | diterima
            $this->approvalColumns($table);
            $this->commonColumns($table);
        });

        Schema::create('pr_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_requisition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('item');
            $table->decimal('qty', 12, 2);
            $table->string('unit', 30);
            $table->unsignedBigInteger('estimated_cost');
            $table->unsignedBigInteger('actual_cost')->nullable();
        });

        Schema::create('operational_problems', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('branch_id')->constrained();
            $table->date('date');
            $table->string('department', 3);
            $table->string('title');
            $table->text('description');
            $table->string('urgency', 10)->nullable(); // low | medium | high
            $table->string('manager_status', 20)->default('waiting'); // waiting | approve | reject
            $table->text('manager_note')->nullable();
            $table->foreignId('manager_by')->nullable()->constrained('users');
            $table->timestamp('manager_at')->nullable();
            $table->string('owner_status', 20)->nullable(); // waiting | follow_up
            $table->text('owner_note')->nullable();
            $table->foreignId('owner_by')->nullable()->constrained('users');
            $table->timestamp('owner_at')->nullable();
            $this->cancelColumns($table);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('daily_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->date('date');
            $table->unsignedBigInteger('total_sales');
            $table->text('note')->nullable();
            $table->timestamp('unlocked_until')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['branch_id', 'date']);
        });

        Schema::create('google_review_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->date('date');
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('total_reviews');
            $table->unsignedInteger('new_reviews')->default(0);
            $table->timestamps();
            $table->unique(['branch_id', 'date']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('action', 20); // login | logout | create | update | deactivate | cancel | approve | reject | unlock
            $table->string('module', 30);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    private function approvalColumns(Blueprint $table): void
    {
        $table->string('manager_status', 20)->default('waiting'); // waiting | approve | reject
        $table->text('manager_note')->nullable();
        $table->foreignId('manager_by')->nullable()->constrained('users');
        $table->timestamp('manager_at')->nullable();
        $table->string('owner_status', 20)->default('waiting'); // waiting | approve | reject | not_required
        $table->text('owner_note')->nullable();
        $table->foreignId('owner_by')->nullable()->constrained('users');
        $table->timestamp('owner_at')->nullable();
    }

    private function commonColumns(Blueprint $table): void
    {
        $table->timestamp('unlocked_until')->nullable(); // dibuka owner setelah selesai
        $this->cancelColumns($table);
        $table->foreignId('created_by')->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');
        $table->timestamps();
    }

    private function cancelColumns(Blueprint $table): void
    {
        $table->timestamp('cancelled_at')->nullable();
        $table->foreignId('cancelled_by')->nullable()->constrained('users');
        $table->text('cancel_reason')->nullable();
    }

    public function down(): void
    {
        foreach (['activity_logs', 'google_review_snapshots', 'daily_sales', 'attachments', 'operational_problems', 'pr_items',
            'purchase_requisitions', 'work_orders', 'document_sequences', 'settings', 'branch_user', 'branches'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
