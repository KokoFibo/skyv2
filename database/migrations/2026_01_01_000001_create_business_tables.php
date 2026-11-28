<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('salutation', 20)->nullable();
            $table->string('name');
            $table->string('job_title')->nullable();
            $table->string('company')->nullable();
            $table->text('address')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('price')->default(0);
            $table->longText('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sequences', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->unsignedBigInteger('value')->default(0);
        });
        foreach (['invoice', 'quotation', 'contract'] as $name) {
            DB::table('sequences')->insert(['name' => $name, 'value' => 0]);
        }

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('contract_date');
            $table->date('begin_date');
            $table->date('end_date');
            $table->string('status')->default('Sent'); // Sent | Signed | Done | Cancelled
            $table->date('sent_at')->nullable();
            $table->date('signed_at')->nullable();
            $table->date('done_at')->nullable();
            $table->date('cancelled_at')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contract_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('package');
            $table->longText('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedInteger('qty')->default(1);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('tax', 4, 1)->default(0);           // % withheld, total is grossed-up
            $table->unsignedBigInteger('discount')->default(0);  // amount
            $table->string('status')->default('Draft');         // Draft | Emailed | Paid | Uncollectible
            $table->timestamp('emailed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('package');
            $table->longText('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedInteger('qty')->default(1);
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('quotation_date');
            $table->decimal('tax', 4, 1)->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->string('status')->default('Draft');         // Draft | Emailed | Accepted | Rejected
            $table->timestamp('emailed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('package');
            $table->longText('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedInteger('qty')->default(1);
        });
    }

    public function down(): void
    {
        foreach (['quotation_items', 'quotations', 'invoice_items', 'invoices', 'contract_items', 'contracts', 'sequences', 'packages', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
