<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('slug')->unique();
            $t->string('description')->nullable(); $t->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->unsignedInteger('sort_order')->default(0); $t->boolean('is_active')->default(true);
            $t->timestamp('paused_at')->nullable(); $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->constrained();
            $t->string('name'); $t->string('slug'); $t->text('description')->nullable();
            $t->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->string('image_path')->nullable();
            $t->string('diet')->default('veg'); // veg|nonveg|egg
            $t->json('badges')->nullable(); // bestseller, recommended, spicy, special
            $t->boolean('is_active')->default(true); $t->boolean('is_sold_out')->default(false);
            $t->unsignedInteger('sort_order')->default(0); $t->timestamps();
            $t->unique(['category_id','slug']); $t->index(['is_active','is_sold_out']);
        });
        Schema::create('product_variants', function (Blueprint $t) {
            $t->id(); $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name'); $t->unsignedBigInteger('price_paise');
            $t->boolean('is_default')->default(false); $t->boolean('is_sold_out')->default(false);
            $t->unsignedInteger('sort_order')->default(0); $t->timestamps();
        });
        Schema::create('modifier_groups', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedTinyInteger('min_select')->default(0);
            $t->unsignedTinyInteger('max_select')->default(1); $t->boolean('is_required')->default(false);
            $t->timestamps();
        });
        Schema::create('modifiers', function (Blueprint $t) {
            $t->id(); $t->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $t->string('name'); $t->unsignedBigInteger('price_paise')->default(0);
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('product_modifiers', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('sort_order')->default(0);
            $t->primary(['product_id','modifier_group_id']);
        });
        Schema::create('offers', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('type')->default('percentage'); // fixed|percentage|combo
            $t->unsignedBigInteger('value')->default(0); // paise or percent
            $t->string('coupon_code')->nullable()->unique();
            $t->timestamp('starts_at')->nullable(); $t->timestamp('ends_at')->nullable();
            $t->string('channel')->default('all'); $t->unsignedBigInteger('min_basket_paise')->default(0);
            $t->unsignedInteger('usage_cap')->nullable(); $t->unsignedInteger('used_count')->default(0);
            $t->unsignedBigInteger('max_discount_paise')->nullable(); $t->boolean('is_active')->default(true);
            $t->json('eligible')->nullable(); $t->timestamps();
        });
        Schema::create('offer_redemptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('offer_id')->constrained(); $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->string('code')->nullable(); $t->unsignedBigInteger('discount_paise'); $t->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('offer_redemptions'); Schema::dropIfExists('offers');
        Schema::dropIfExists('product_modifiers'); Schema::dropIfExists('modifiers');
        Schema::dropIfExists('modifier_groups'); Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products'); Schema::dropIfExists('categories');
    }
};
