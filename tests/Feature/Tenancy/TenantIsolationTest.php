<?php

declare(strict_types=1);

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\Rules\SameTenant;
use App\Core\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/**
 * Modèle de test uniquement : permet de vérifier le comportement du trait
 * BelongsToTenant sans dépendre d'un module métier (livrés en phase 2+).
 */
class IsolationTestItem extends Model
{
    use BelongsToTenant;

    protected $table = 'isolation_test_items';

    protected $guarded = [];

    public $timestamps = false;
}

beforeEach(function () {
    Schema::create('isolation_test_items', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('tenant_id');
        $table->string('name');
    });

    $this->tenantA = Tenant::factory()->create(['name' => 'Tenant A']);
    $this->tenantB = Tenant::factory()->create(['name' => 'Tenant B']);
    $this->context = app(TenantContext::class);
});

afterEach(function () {
    app(TenantContext::class)->forget();
});

it('ne retourne que les données du tenant courant', function () {
    $this->context->runFor($this->tenantA, function (): void {
        IsolationTestItem::query()->create(['name' => 'a1']);
        IsolationTestItem::query()->create(['name' => 'a2']);
    });

    $this->context->runFor($this->tenantB, function (): void {
        IsolationTestItem::query()->create(['name' => 'b1']);
    });

    $this->context->set($this->tenantA);
    expect(IsolationTestItem::query()->pluck('name')->all())->toBe(['a1', 'a2']);

    $this->context->set($this->tenantB);
    expect(IsolationTestItem::query()->pluck('name')->all())->toBe(['b1']);
});

it('empêche le tenant A de modifier ou supprimer les données du tenant B', function () {
    $itemB = $this->context->runFor(
        $this->tenantB,
        fn () => IsolationTestItem::query()->create(['name' => 'secret-b']),
    );

    $this->context->set($this->tenantA);

    // Invisible via find/update/delete : le scope global filtre par tenant.
    expect(IsolationTestItem::query()->find($itemB->id))->toBeNull();
    expect(IsolationTestItem::query()->whereKey($itemB->id)->update(['name' => 'hacked']))->toBe(0);
    expect(IsolationTestItem::query()->whereKey($itemB->id)->delete())->toBe(0);

    $this->context->set($this->tenantB);
    expect(IsolationTestItem::query()->find($itemB->id)?->name)->toBe('secret-b');
});

it('remplit automatiquement tenant_id à la création', function () {
    $this->context->set($this->tenantA);

    $item = IsolationTestItem::query()->create(['name' => 'auto']);

    expect($item->tenant_id)->toBe($this->tenantA->id);
});

it('refuse la création explicite pour un autre tenant', function () {
    $this->context->set($this->tenantA);

    IsolationTestItem::query()->create([
        'name' => 'intrusion',
        'tenant_id' => $this->tenantB->id,
    ]);
})->throws(RuntimeException::class);

it('interdit de changer le tenant_id d\'un enregistrement', function () {
    $this->context->set($this->tenantA);
    $item = IsolationTestItem::query()->create(['name' => 'fixe']);

    $item->tenant_id = $this->tenantB->id;
    $item->save();
})->throws(RuntimeException::class);

it('valide qu\'une relation référence une entité du même tenant (règle SameTenant)', function () {
    $itemA = $this->context->runFor(
        $this->tenantA,
        fn () => IsolationTestItem::query()->create(['name' => 'de-a']),
    );
    $itemB = $this->context->runFor(
        $this->tenantB,
        fn () => IsolationTestItem::query()->create(['name' => 'de-b']),
    );

    $this->context->set($this->tenantA);

    $rule = ['item_id' => [new SameTenant(IsolationTestItem::class)]];

    expect(Validator::make(['item_id' => $itemA->id], $rule)->passes())->toBeTrue();
    expect(Validator::make(['item_id' => $itemB->id], $rule)->passes())->toBeFalse();
});
