<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Crown, ShieldCheck } from '@lucide/vue';
import { ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Plateforme SaaS', href: '/saas' },
            { title: 'Utilisateurs', href: '/saas/users' },
        ],
    },
});

interface Membership {
    id: number;
    name: string;
    status: string;
    is_owner: boolean;
    roles: string[];
}

interface UserRow {
    id: number;
    name: string;
    email: string;
    is_super_admin: boolean;
    is_suspended: boolean;
    email_verified: boolean;
    two_factor: boolean;
    last_login_at: string | null;
    tenants: Membership[];
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    users: { data: UserRow[]; links: PaginationLink[]; total: number };
    filters: { search: string; status: string };
    stats: {
        total: number;
        suspended: number;
        superAdmins: number;
        activeLast30: number;
    };
    tenants: { id: number; name: string }[];
    roles: string[];
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
let timer: ReturnType<typeof setTimeout> | undefined;

function reload() {
    router.get(
        '/saas/users',
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

watch(status, reload);
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(reload, 300);
});

const showCreate = ref(false);
const form = useForm({
    name: '',
    email: '',
    password: '',
    tenant_id: null as number | null,
    role: '',
});

function openCreate() {
    form.reset();
    form.clearErrors();
    showCreate.value = true;
}

function submit() {
    form.transform((data) => ({
        ...data,
        password: data.password || null,
        tenant_id: data.tenant_id || null,
        role: data.tenant_id ? data.role : null,
    })).post('/saas/users', {
        onSuccess: () => (showCreate.value = false),
    });
}
</script>

<template>
    <Head title="Utilisateurs" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="card in [
                    { label: 'Comptes', value: stats.total },
                    {
                        label: 'Connectés sur 30 jours',
                        value: stats.activeLast30,
                    },
                    { label: 'Super Admins', value: stats.superAdmins },
                    { label: 'Suspendus', value: stats.suspended },
                ]"
                :key="card.label"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">{{ card.label }}</p>
                <p class="mt-1 text-2xl font-semibold">{{ card.value }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold">Utilisateurs</h1>
            <Input
                v-model="search"
                class="ml-auto w-64"
                placeholder="Nom ou email..."
            />
            <FormSelect v-model="status" class="w-48">
                <option value="">Tous</option>
                <option value="active">Actifs</option>
                <option value="suspended">Suspendus</option>
                <option value="super_admin">Super Admins</option>
                <option value="unverified">Email non vérifié</option>
                <option value="no_tenant">Sans agence</option>
            </FormSelect>
            <Button @click="openCreate">Nouvel utilisateur</Button>
        </div>

        <FormModal
            v-model:open="showCreate"
            title="Nouvel utilisateur"
            description="Sans mot de passe, l'utilisateur reçoit un lien par email pour le définir."
            submit-label="Créer le compte"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Email" required :error="form.errors.email">
                    <Input v-model="form.email" type="email" required />
                </FormField>
                <FormField
                    label="Mot de passe (facultatif)"
                    full
                    :error="form.errors.password"
                >
                    <Input
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Laisser vide pour envoyer un lien"
                    />
                </FormField>
                <FormField label="Agence" :error="form.errors.tenant_id">
                    <FormSelect v-model="form.tenant_id">
                        <option :value="null">Aucune</option>
                        <option v-for="t in tenants" :key="t.id" :value="t.id">
                            {{ t.name }}
                        </option>
                    </FormSelect>
                </FormField>
                <FormField
                    label="Rôle dans l'agence"
                    :required="!!form.tenant_id"
                    :error="form.errors.role"
                >
                    <FormSelect v-model="form.role" :disabled="!form.tenant_id">
                        <option value="">—</option>
                        <option v-for="r in roles" :key="r" :value="r">
                            {{ r }}
                        </option>
                    </FormSelect>
                </FormField>
            </div>
        </FormModal>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-left text-sm">
                <thead>
                    <tr
                        class="border-b border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <th class="px-4 py-3 font-medium">Utilisateur</th>
                        <th class="px-4 py-3 font-medium">Agences et rôles</th>
                        <th class="px-4 py-3 font-medium">Sécurité</th>
                        <th class="px-4 py-3 font-medium">
                            Dernière connexion
                        </th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="u in users.data"
                        :key="u.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1 font-medium">
                                {{ u.name }}
                                <ShieldCheck
                                    v-if="u.is_super_admin"
                                    class="size-4 text-primary"
                                    aria-label="Super Admin"
                                />
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ u.email }}
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge
                                    v-for="t in u.tenants"
                                    :key="t.id"
                                    variant="outline"
                                    class="gap-1"
                                    :class="{
                                        'opacity-60': t.status !== 'active',
                                    }"
                                >
                                    <Crown
                                        v-if="t.is_owner"
                                        class="size-3 text-amber-500"
                                    />
                                    {{ t.name }}
                                    <span class="text-muted-foreground">
                                        ·
                                        {{ t.roles.join(', ') || 'sans rôle' }}
                                    </span>
                                </Badge>
                                <span
                                    v-if="u.tenants.length === 0"
                                    class="text-xs text-muted-foreground"
                                    >Aucune agence</span
                                >
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div
                                :class="
                                    u.email_verified
                                        ? 'text-muted-foreground'
                                        : 'text-amber-600'
                                "
                            >
                                {{
                                    u.email_verified
                                        ? 'Email vérifié'
                                        : 'Email non vérifié'
                                }}
                            </div>
                            <div class="text-muted-foreground">
                                {{ u.two_factor ? '2FA active' : 'Sans 2FA' }}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ u.last_login_at ?? 'Jamais' }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    u.is_suspended ? 'destructive' : 'secondary'
                                "
                            >
                                {{ u.is_suspended ? 'Suspendu' : 'Actif' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link
                                :href="`/saas/users/${u.id}`"
                                class="text-sm underline-offset-4 hover:underline"
                                >Gérer</Link
                            >
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            Aucun utilisateur.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="users.links.length > 3" class="flex flex-wrap gap-1">
            <Link
                v-for="link in users.links"
                :key="link.label"
                :href="link.url ?? ''"
                class="rounded-md border px-3 py-1 text-sm"
                :class="{
                    'bg-muted font-medium': link.active,
                    'pointer-events-none opacity-50': !link.url,
                }"
                preserve-scroll
                preserve-state
            >
                <span v-html="link.label" />
            </Link>
        </div>
    </div>
</template>
