<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedTinyInteger('seats')->default(4);
            $t->string('zone')->nullable(); $t->string('qr_token')->unique(); $t->string('qr_token_hash')->index();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('phone')->nullable()->index();
            $t->boolean('consent_marketing')->default(false); $t->text('notes')->nullable(); $t->timestamps();
        });
        Schema::create('visits', function (Blueprint $t) {
            $t->id(); $t->foreignId('dining_table_id')->constrained();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('code', 8); // short visit code shown at counter
            $t->string('status')->default('active')->index(); // active|closed
            $t->unsignedBigInteger('active_key')->nullable()->unique();
            $t->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('opened_at')->useCurrent(); $t->timestamp('closed_at')->nullable();
            $t->unsignedBigInteger('merged_into_id')->nullable(); $t->timestamps();
            $t->index(['dining_table_id','status']);
        });
        Schema::create('visit_devices', function (Blueprint $t) {
            $t->id(); $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->string('device_token_hash')->unique(); $t->string('label')->nullable();
            $t->boolean('approved')->default(false); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('expires_at')->nullable(); $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('revoked_at')->nullable(); $t->timestamps();
        });
        Schema::create('service_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('visit_device_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type'); // waiter|water|bill
            $t->string('status')->default('open')->index(); // open|ack|resolved
            $t->string('dedupe_key')->unique();
            $t->timestamp('acknowledged_at')->nullable(); $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('feedback', function (Blueprint $t) {
            $t->id(); $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('rating'); $t->text('comment')->nullable(); $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('carts', function (Blueprint $t) {
            $t->id(); $t->foreignId('visit_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('device_token')->index(); $t->string('channel')->default('dinein'); // dinein|pickup
            $t->string('offer_code')->nullable(); $t->timestamps();
        });
        Schema::create('cart_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained(); $t->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('qty')->default(1); $t->json('options')->nullable(); $t->string('instructions')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('cart_items'); Schema::dropIfExists('carts'); Schema::dropIfExists('feedback');
        Schema::dropIfExists('service_requests'); Schema::dropIfExists('visit_devices');
        Schema::dropIfExists('visits'); Schema::dropIfExists('customers'); Schema::dropIfExists('dining_tables');
    }
};
