<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table GLOBALE de la plateforme (pas de tenant_id, CDC §17)
        Schema::create('currencies', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 3)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->timestamps();
        });

        // Taux de change manuels par tenant (vers TND). Le taux UTILISÉ par
        // chaque opération est historisé sur le document lui-même (CDC §9.3).
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->char('currency_code', 3);
            $table->decimal('rate', 18, 8);
            $table->date('effective_date');
            $table->timestamps();

            $table->index(['tenant_id', 'currency_code', 'effective_date']);
        });

        Schema::create('quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('reference');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('parent_quote_id')->nullable()->constrained('quotes')->nullOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained('opportunities')->nullOnDelete();
            $table->string('status')->default('draft');
            $table->char('currency', 3)->default('TND');
            $table->decimal('exchange_rate', 18, 8)->default(1); // taux vers TND historisé
            $table->decimal('tax_rate', 5, 2)->default(0); // configurable, jamais en dur
            $table->decimal('discount_amount', 12, 3)->default(0);
            $table->decimal('subtotal', 12, 3)->default(0);
            $table->decimal('tax_amount', 12, 3)->default(0);
            $table->decimal('total', 12, 3)->default(0);
            $table->date('valid_until')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->json('accepted_snapshot')->nullable(); // version figée (CDC §9.1)
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'reference']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'client_id']);
        });

        Schema::create('quote_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 3)->default(1);
            $table->decimal('unit_price', 12, 3)->default(0);
            $table->decimal('line_total', 12, 3)->default(0);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['quote_id', 'position']);
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('reference'); // numérotation configurable par tenant
            $table->string('type')->default('invoice'); // invoice | credit_note (avoir)
            $table->foreignId('parent_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained('quotes')->nullOnDelete();
            $table->string('status')->default('draft'); // draft|issued|partially_paid|paid|cancelled
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();
            $table->char('currency', 3)->default('TND');
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('discount_amount', 12, 3)->default(0);
            $table->decimal('subtotal', 12, 3)->default(0);
            $table->decimal('tax_amount', 12, 3)->default(0);
            $table->decimal('total', 12, 3)->default(0);
            $table->decimal('paid_amount', 12, 3)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'reference']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'event_id']);
        });

        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 3)->default(1);
            $table->decimal('unit_price', 12, 3)->default(0);
            $table->decimal('line_total', 12, 3)->default(0);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['invoice_id', 'position']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 3);
            $table->string('method')->nullable(); // virement, chèque, espèces, carte
            $table->string('reference')->nullable();
            $table->date('paid_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            // Pas de soft delete : les paiements ne se suppriment pas (CDC §17)

            $table->index(['tenant_id', 'invoice_id']);
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('category')->nullable();
            $table->string('label');
            $table->decimal('amount', 12, 3);
            $table->char('currency', 3)->default('TND');
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->string('status')->default('committed'); // committed (engagée) | paid (payée)
            $table->date('spent_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'event_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('currencies');
    }
};
