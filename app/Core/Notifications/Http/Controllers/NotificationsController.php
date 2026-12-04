<?php

declare(strict_types=1);

namespace App\Core\Notifications\Http\Controllers;

use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\NotificationPreferences;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Centre de notifications interne : seules les notifications de l'agence
 * active (et celles de la plateforme) sont visibles.
 */
class NotificationsController
{
    public function index(Request $request): Response
    {
        $filter = $request->string('filter')->toString();
        $category = $request->string('category')->toString();

        $notifications = self::inbox($request)
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($category !== '', fn ($q) => $q->where('data->category', $category))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (DatabaseNotification $n) => self::present($n));

        return Inertia::render('notifications/Index', [
            'notifications' => $notifications,
            'filters' => ['filter' => $filter, 'category' => $category],
            'categories' => NotificationCategory::options(),
            'unread' => self::inbox($request)->whereNull('read_at')->count(),
        ]);
    }

    /** Flux de la cloche (interrogé périodiquement). */
    public function feed(Request $request): JsonResponse
    {
        return response()->json([
            'unread' => self::inbox($request)->whereNull('read_at')->count(),
            'items' => self::inbox($request)->latest()->limit(8)->get()
                ->map(fn (DatabaseNotification $n) => self::present($n))->values(),
        ])->header('Cache-Control', 'no-store, private');
    }

    /** Ouvre la cible d'une notification en la marquant comme lue. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $this->find($request, $id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Uniquement des chemins internes (pas de redirection ouverte).
        return is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//')
            ? redirect($url)
            : redirect()->route('notifications.index');
    }

    public function read(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $this->find($request, $id)->markAsRead();

        return $request->expectsJson() && ! $request->header('X-Inertia')
            ? response()->json(['ok' => true])
            : back();
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        self::inbox($request)->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() && ! $request->header('X-Inertia')
            ? response()->json(['ok' => true])
            : back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->find($request, $id)->delete();

        return back();
    }

    public function preferences(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Notifications', [
            'categories' => NotificationCategory::options(),
            'preferences' => NotificationPreferences::for($user)->matrix(),
            'pushAvailable' => filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key')),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $categories = array_map(fn (NotificationCategory $c) => $c->value, NotificationCategory::cases());

        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['array'],
            'preferences.*.in_app' => ['boolean'],
            'preferences.*.push' => ['boolean'],
        ]);

        $clean = [];

        foreach ($validated['preferences'] as $category => $channels) {
            if (! in_array($category, $categories, true)) {
                continue;
            }

            foreach (NotificationPreferences::CHANNELS as $channel) {
                $clean[$category][$channel] = (bool) ($channels[$channel] ?? true);
            }
        }

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['notification_preferences' => $clean])->save();

        return back()->with('success', 'Préférences de notification enregistrées.');
    }

    /**
     * Notifications de l'utilisateur pour l'agence active + la plateforme.
     *
     * @return MorphMany<DatabaseNotification, User>
     */
    public static function inbox(Request $request): MorphMany
    {
        /** @var User $user */
        $user = $request->user();
        // Agence résolue par le middleware (tenant / tenant:optional).
        $context = app(TenantContext::class);
        $tenantId = $context->has() ? $context->id() : null;

        $query = $user->notifications();
        $query->where(function (Builder $q) use ($tenantId): void {
            $q->whereNull('tenant_id');

            if ($tenantId !== null) {
                $q->orWhere('tenant_id', $tenantId);
            }
        });

        return $query;
    }

    /** @return array<string, mixed> */
    public static function present(DatabaseNotification $n): array
    {
        $data = $n->data;

        return [
            'id' => $n->id,
            // Les anciennes notifications d'automatisation n'ont qu'un « message ».
            'category' => $data['category'] ?? NotificationCategory::Automation->value,
            'title' => $data['title'] ?? $data['message'] ?? '',
            'body' => $data['body'] ?? null,
            'url' => $data['url'] ?? null,
            'level' => $data['level'] ?? 'info',
            'actor' => $data['actor'] ?? null,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
        ];
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        /** @var DatabaseNotification */
        return self::inbox($request)->whereKey($id)->firstOrFail();
    }
}
