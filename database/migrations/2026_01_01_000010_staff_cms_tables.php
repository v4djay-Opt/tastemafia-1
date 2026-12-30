<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('cashier')->index();
            $t->string('pin_hash')->nullable();
            $t->string('mfa_secret')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id(); $t->string('key')->unique(); $t->string('label');
        });
        Schema::create('permission_user', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id','permission_id']);
        });
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->timestamp('opened_at')->useCurrent();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedBigInteger('opening_float_paise')->default(0);
            $t->string('status')->default('open')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action')->index();
            $t->nullableMorphs('auditable');
            $t->json('before')->nullable(); $t->json('after')->nullable();
            $t->string('reason')->nullable(); $t->ipAddress('ip')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary(); $t->json('value')->nullable(); $t->timestamps();
        });
        Schema::create('media', function (Blueprint $t) {
            $t->id(); $t->string('disk')->default('public'); $t->string('path');
            $t->string('alt')->nullable(); $t->string('kind')->default('image');
            $t->json('meta')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('site_pages', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('title');
            $t->string('meta_title')->nullable(); $t->string('meta_description')->nullable();
            $t->string('status')->default('published'); $t->json('seo')->nullable();
            $t->timestamps();
        });
        Schema::create('site_sections', function (Blueprint $t) {
            $t->id(); $t->foreignId('site_page_id')->constrained()->cascadeOnDelete();
            $t->string('key'); $t->string('type')->default('content'); $t->string('title')->nullable();
            $t->json('content')->nullable(); $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_visible')->default(true);
            $t->timestamps();
            $t->index(['site_page_id','sort_order']);
        });
        Schema::create('opening_hours', function (Blueprint $t) {
            $t->id(); $t->unsignedTinyInteger('weekday'); $t->time('open_time')->nullable();
            $t->time('close_time')->nullable(); $t->boolean('is_closed')->default(false);
            $t->unique('weekday');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('opening_hours'); Schema::dropIfExists('site_sections');
        Schema::dropIfExists('site_pages'); Schema::dropIfExists('media');
        Schema::dropIfExists('settings'); Schema::dropIfExists('audit_events');
        Schema::dropIfExists('shifts'); Schema::dropIfExists('permission_user');
        Schema::dropIfExists('permissions');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role','pin_hash','mfa_secret','is_active','last_login_at']));
    }
};
