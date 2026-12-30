<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique();
            $t->string('channel')->index(); // dinein|pickup|counter
            $t->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('visit_device_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('pickup_name')->nullable(); $t->string('pickup_phone')->nullable();
            $t->timestamp('pickup_at')->nullable(); $t->timestamp('handed_over_at')->nullable();
            $t->string('status')->default('pending')->index(); // pending|accepted|rejected|preparing|ready|served|completed|cancelled|awaiting_payment
            $t->string('request_key')->unique();
            $t->bigInteger('subtotal_paise')->default(0); $t->bigInteger('discount_paise')->default(0);
            $t->bigInteger('charges_paise')->default(0); $t->bigInteger('tax_paise')->default(0);
            $t->bigInteger('rounding_paise')->default(0); $t->bigInteger('total_paise')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->string('payment_mode')->nullable(); // counter|online
            $t->text('notes')->nullable(); $t->string('reject_reason')->nullable();
            $t->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('offer_redemptions', function (Blueprint $t) {
            $t->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
        });
        Schema::create('order_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name'); $t->string('variant_name')->nullable();
            $t->bigInteger('unit_price_paise'); $t->unsignedInteger('qty');
            $t->bigInteger('line_total_paise'); $t->json('options')->nullable();
            $t->string('instructions')->nullable();
            $t->bigInteger('tax_paise')->default(0); $t->bigInteger('discount_paise')->default(0);
            $t->string('status')->default('active')->index(); // active|cancelled
            $t->timestamps();
            $t->index(['order_id','status']);
        });
        Schema::create('kitchen_tickets', function (Blueprint $t) {
            $t->id(); $t->string('kot_no')->unique();
            $t->foreignId('order_id')->constrained(); $t->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type')->default('NEW'); // NEW|ADDITION|CANCEL|MOVE|REPRINT
            $t->string('status')->default('queued'); $t->timestamps();
            $t->index(['order_id','type']);
        });
        Schema::create('kitchen_ticket_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('kitchen_ticket_id')->constrained()->cascadeOnDelete();
            $t->string('product_name'); $t->string('variant_name')->nullable();
            $t->unsignedInteger('qty'); $t->json('options')->nullable(); $t->string('instructions')->nullable();
        });
        Schema::create('printers', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('kind')->default('kitchen'); // kitchen|receipt
            $t->string('destination')->nullable(); $t->boolean('is_active')->default(true);
            $t->timestamp('last_heartbeat_at')->nullable(); $t->timestamps();
        });
        Schema::create('print_jobs', function (Blueprint $t) {
            $t->id(); $t->foreignId('printer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('kitchen_ticket_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind')->default('kot'); // kot|receipt|report
            $t->json('payload'); $t->string('status')->default('queued')->index(); // queued|claimed|acknowledged|failed|uncertain
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('claim_token')->nullable()->index(); $t->timestamp('claimed_at')->nullable(); $t->timestamp('acked_at')->nullable();
            $t->string('last_error')->nullable(); $t->unsignedBigInteger('reprint_of_id')->nullable(); $t->string('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('bills', function (Blueprint $t) {
            $t->id(); $t->string('invoice_no')->nullable()->unique();
            $t->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status')->default('open')->index(); // open|frozen|paid|void
            $t->bigInteger('subtotal_paise')->default(0); $t->bigInteger('discount_paise')->default(0);
            $t->bigInteger('charges_paise')->default(0); $t->bigInteger('tax_paise')->default(0);
            $t->bigInteger('rounding_paise')->default(0); $t->bigInteger('total_paise')->default(0);
            $t->bigInteger('paid_paise')->default(0); $t->bigInteger('due_paise')->default(0);
            $t->unsignedInteger('lines_version')->default(1);
            $t->timestamp('locked_at')->nullable(); $t->timestamp('paid_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('receipt_token')->nullable()->unique();
            $t->timestamps();
        });
        Schema::create('bill_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_line_id')->nullable()->constrained()->nullOnDelete();
            $t->string('label'); $t->unsignedInteger('qty'); $t->bigInteger('unit_paise'); $t->bigInteger('total_paise');
            $t->string('split_group')->nullable();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('bill_id')->constrained();
            $t->string('method'); // cash|upi|card|online
            $t->bigInteger('amount_paise'); $t->bigInteger('tendered_paise')->nullable(); $t->bigInteger('change_paise')->nullable();
            $t->string('reference')->nullable(); $t->string('status')->default('confirmed')->index(); // pending|confirmed|failed|refunded
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('razorpay_order_id')->nullable()->index(); $t->string('razorpay_payment_id')->nullable()->unique();
            $t->timestamps();
        });
        Schema::create('payment_events', function (Blueprint $t) {
            $t->id(); $t->string('provider'); $t->string('event_id');
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->json('payload')->nullable(); $t->timestamp('processed_at')->nullable(); $t->timestamps();
            $t->unique(['provider','event_id']);
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->id(); $t->foreignId('payment_id')->constrained(); $t->foreignId('bill_id')->constrained();
            $t->bigInteger('amount_paise'); $t->string('reason');
            $t->string('status')->default('requested'); // requested|processing|successful|failed
            $t->string('provider_ref')->nullable(); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('refunds'); Schema::dropIfExists('payment_events'); Schema::dropIfExists('payments');
        Schema::dropIfExists('bill_lines'); Schema::dropIfExists('bills'); Schema::dropIfExists('print_jobs');
        Schema::dropIfExists('printers'); Schema::dropIfExists('kitchen_ticket_lines'); Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('order_lines'); Schema::dropIfExists('orders');
    }
};
