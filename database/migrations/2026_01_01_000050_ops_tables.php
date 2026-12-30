<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $t) {
            $t->id(); $t->string('category'); $t->bigInteger('amount_paise');
            $t->date('spent_on')->index(); $t->string('mode')->default('cash');
            $t->string('note')->nullable(); $t->foreignId('receipt_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('correction_of_id')->nullable(); $t->timestamps();
        });
        Schema::create('cash_movements', function (Blueprint $t) {
            $t->id(); $t->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type'); // float|sale|cash_in|cash_out|refund|expense
            $t->bigInteger('amount_paise'); // signed
            $t->string('source_type')->nullable(); $t->unsignedBigInteger('source_id')->nullable();
            $t->string('note')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['type','source_type','source_id']);
        });
        Schema::create('shift_closures', function (Blueprint $t) {
            $t->id(); $t->foreignId('shift_id')->unique()->constrained();
            $t->bigInteger('expected_cash_paise'); $t->bigInteger('counted_cash_paise');
            $t->bigInteger('discrepancy_paise'); $t->string('reason')->nullable();
            $t->json('summary')->nullable(); $t->foreignId('closed_by')->constrained('users');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('offline_sales', function (Blueprint $t) {
            $t->id(); $t->string('device_id'); $t->unsignedBigInteger('local_seq');
            $t->json('payload'); $t->bigInteger('total_paise');
            $t->string('status')->default('pending'); // pending|synced|conflict
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('conflict_note')->nullable(); $t->timestamps();
            $t->unique(['device_id','local_seq']);
        });
        Schema::create('approval_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); // requester (cashier)
            $t->string('action'); $t->json('payload'); $t->string('reason')->nullable();
            $t->string('status')->default('pending'); // pending|approved|rejected
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable(); $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('approval_requests'); Schema::dropIfExists('offline_sales');
        Schema::dropIfExists('shift_closures'); Schema::dropIfExists('cash_movements'); Schema::dropIfExists('expenses');
    }
};
