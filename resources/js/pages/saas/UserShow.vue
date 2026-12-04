<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Crown } from '@lucide/vue';
import { computed, ref } from 'vue';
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

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        is_super_admin: boolean;
        is_suspended: boolean;
        email_verified: boolean;
        two_factor: boolean;
        last_login_at: string | null;
        last_login_ip: string | null;
        suspension_reason: string | null;
        created_at: string | null;
        is_self: boolean;
    };
    memberships: Membership[];
    activity: {
        id: number;
        description: string;
        causer: string;
        by_user: boolean;
        date: string | null;
    }[];
    tenants: { id: number; name: string }[];
    roles: string[];
    mailConfigured: boolean;
}>();

const page = usePage();
// Erreurs métier renvoyées par les garde-fous (clés hors formulaire).
const guardErrors = computed(() => {
    const errors = page.props.errors as Record<string, string>;

    return ['user', 'tenant', 'role']
        .map((key) => errors[key])
        .filter((e): e is string => !!e);
});

const base = computed(() => `/saas/users/${props.user.id}`);

function post(path: string, confirmMessage?: string, data = {}) {
    if (confirmMessage && !window.confirm(confirmMessage)) {
        return;
    }

    router.post(`${base.value}/${path}`, data, { preserveScroll: true });
}

/* Suspension */
const showSuspend = ref(false);
const suspendForm = useForm({ reason: '' });

function submitSuspend() {
    suspendForm.post(`${base.value}/suspend`, {
        preserveScroll: true,
        onSuccess: () => (showSuspend.value = false),
    });
}

/* Appartenances */
const showMembership = ref(false);
const membershipForm = useForm({
    tenant_id: null as number | null,
    role: '',
});

const availableTenants = computed(() =>
    props.tenants.filter((t) => !props.memberships.some((m) => m.id === t.id)),
);

function openMembership() {
    membershipForm.reset();
    membershipForm.clearErrors();
    membershipForm.tenant_id = availableTenants.value[0]?.id ?? null;
    membershipForm.role = props.roles[0] ?? '';
    showMembership.value = true;
}

function submitMembership() {
    membershipForm.post(`${base.value}/memberships`, {
        preserveScroll: true,
        onSuccess: () => (showMembership.value = false),
    });
}

function changeRole(m: Membership, role: string) {
    router.put(
        `${base.value}/memberships/${m.id}`,
        { role },
        { preserveScroll: true },
    );
}

function removeMembership(m: Membership) {
    if (
        window.confirm(
            `Retirer ${props.user.name} de l'agence ${m.name} ? Il perdra l'accès à ses données.`,
        )
    ) {
        router.delete(`${base.value}/memberships/${m.id}`, {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head :title="user.name" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <div>
                <h1 class="text-xl font-semibold">{{ user.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    {{ user.email }} · inscrit le {{ user.created_at }} ·
                    dernière connexion :
                    {{ user.last_login_at ?? 'jamais' }}
                    <template v-if="user.last_login_ip">
                        ({{ user.last_login_ip }})</template
                    >
                </p>
            </div>
            <Badge v-if="user.is_super_admin">Super Admin</Badge>
            <Badge :variant="user.is_suspended ? 'destructive' : 'secondary'">
                {{ user.is_suspended ? 'Suspendu' : 'Actif' }}
            </Badge>
            <Badge v-if="user.is_self" variant="outline">Vous</Badge>
        </div>

        <div
            v-for="error in guardErrors"
            :key="error"
            class="rounded-lg border border-destructive/40 bg-destructive/5 px-4 py-2 text-sm text-destructive"
        >
            {{ error }}
        </div>

        <div
            v-if="user.is_suspended"
            class="rounded-lg border border-destructive/40 bg-destructive/5 px-4 py-3 text-sm"
        >
            Ce compte ne peut plus se connecter.
            <template v-if="user.suspension_reason">
                Motif : {{ user.suspension_reason }}.</template
            >
        </div>

        <FormModal
            v-model:open="showSuspend"
            size="sm"
            :title="`Suspendre ${user.name}`"
            description="Le compte est déconnecté immédiatement de tous ses appareils et ne peut plus se connecter, dans aucune agence."
            submit-label="Suspendre le compte"
            :processing="suspendForm.processing"
            @submit="submitSuspend"
        >
            <FormField
                label="Motif (interne)"
                :error="suspendForm.errors.reason"
            >
                <Input
                    v-model="suspendForm.reason"
                    placeholder="Ex. départ de l'agence, compte compromis..."
                />
            </FormField>
        </FormModal>

        <FormModal
            v-model:open="showMembership"
            size="sm"
            title="Ajouter à une agence"
            submit-label="Ajouter"
            :processing="membershipForm.processing"
            @submit="submitMembership"
        >
            <FormField
                label="Agence"
                required
                :error="membershipForm.errors.tenant_id"
            >
                <FormSelect v-model="membershipForm.tenant_id">
                    <option
                        v-for="t in availableTenants"
                        :key="t.id"
                        :value="t.id"
                    >
                        {{ t.name }}
                    </option>
                </FormSelect>
            </FormField>
            <FormField
                label="Rôle"
                required
                :error="membershipForm.errors.role"
            >
                <FormSelect v-model="membershipForm.role">
                    <option v-for="r in roles" :key="r" :value="r">
                        {{ r }}
                    </option>
                </FormSelect>
            </FormField>
        </FormModal>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="flex flex-col gap-4 lg:col-span-2">
                <!-- Agences -->
                <section
                    class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                >
                    <div
                        class="flex items-center border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border"
                    >
                        <h2 class="font-semibold">Agences et rôles</h2>
                        <Button
                            size="sm"
                            class="ml-auto"
                            :disabled="availableTenants.length === 0"
                            @click="openMembership"
                        >
                            Ajouter à une agence
                        </Button>
                    </div>
                    <table class="w-full text-left text-sm">
                        <tbody>
                            <tr
                                v-for="m in memberships"
                                :key="m.id"
                                class="border-b border-sidebar-border/40 last:border-0"
                            >
                                <td class="px-4 py-3">
                                    <Link
                                        :href="`/saas/tenants/${m.id}`"
                                        class="inline-flex items-center gap-1 font-medium underline-offset-4 hover:underline"
                                    >
                                        <Crown
                                            v-if="m.is_owner"
                                            class="size-3.5 text-amber-500"
                                        />
                                        {{ m.name }}
                                    </Link>
                                    <Badge
                                        v-if="m.status !== 'active'"
                                        variant="destructive"
                                        class="ml-2"
                                        >Agence suspendue</Badge
                                    >
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-if="m.is_owner"
                                        class="text-muted-foreground"
                                        >Propriétaire</span
                                    >
                                    <FormSelect
                                        v-else
                                        :model-value="m.roles[0] ?? ''"
                                        class="w-52"
                                        @update:model-value="
                                            changeRole(m, String($event))
                                        "
                                    >
                                        <option
                                            v-if="m.roles.length === 0"
                                            value=""
                                        >
                                            Sans rôle
                                        </option>
                                        <option
                                            v-for="r in roles"
                                            :key="r"
                                            :value="r"
                                        >
                                            {{ r }}
                                        </option>
                                    </FormSelect>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Button
                                        v-if="!m.is_owner"
                                        size="sm"
                                        variant="outline"
                                        @click="removeMembership(m)"
                                    >
                                        Retirer
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="memberships.length === 0">
                                <td
                                    class="px-4 py-6 text-center text-muted-foreground"
                                >
                                    Rattaché à aucune agence.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Journal -->
                <section
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-3 font-semibold">Journal plateforme</h2>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="a in activity"
                            :key="a.id"
                            class="flex justify-between gap-4"
                        >
                            <span>
                                {{ a.description }}
                                <span class="text-muted-foreground">
                                    —
                                    {{
                                        a.by_user
                                            ? 'action de cet utilisateur'
                                            : a.causer
                                    }}
                                </span>
                            </span>
                            <span class="shrink-0 text-muted-foreground">{{
                                a.date
                            }}</span>
                        </li>
                        <li
                            v-if="activity.length === 0"
                            class="text-muted-foreground"
                        >
                            Aucune action enregistrée.
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Sécurité et accès -->
            <section
                class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="font-semibold">Sécurité et accès</h2>

                <div class="text-sm">
                    <p class="text-muted-foreground">Mot de passe</p>
                    <Button
                        size="sm"
                        variant="outline"
                        class="mt-1"
                        @click="
                            post(
                                'password-reset',
                                `Envoyer un lien de réinitialisation à ${user.email} ?`,
                            )
                        "
                    >
                        Envoyer un lien de réinitialisation
                    </Button>
                    <p
                        v-if="!mailConfigured"
                        class="mt-1 text-xs text-amber-600"
                    >
                        L'envoi d'emails n'est pas configuré : le lien ne
                        partira pas.
                    </p>
                </div>

                <div class="text-sm">
                    <p class="text-muted-foreground">
                        Email
                        {{ user.email_verified ? 'vérifié' : 'non vérifié' }}
                    </p>
                    <Button
                        v-if="!user.email_verified"
                        size="sm"
                        variant="outline"
                        class="mt-1"
                        @click="post('verify-email')"
                    >
                        Marquer comme vérifié
                    </Button>
                </div>

                <div class="text-sm">
                    <p class="text-muted-foreground">
                        Double authentification
                        {{ user.two_factor ? 'active' : 'inactive' }}
                    </p>
                    <Button
                        v-if="user.two_factor"
                        size="sm"
                        variant="outline"
                        class="mt-1"
                        @click="
                            post(
                                'two-factor-reset',
                                'Désactiver la double authentification ? À faire uniquement après avoir vérifié l\'identité de la personne.',
                            )
                        "
                    >
                        Désactiver la 2FA
                    </Button>
                </div>

                <template v-if="!user.is_self">
                    <div class="text-sm">
                        <p class="text-muted-foreground">Sessions</p>
                        <Button
                            size="sm"
                            variant="outline"
                            class="mt-1"
                            @click="
                                post(
                                    'sessions/revoke',
                                    'Déconnecter ce compte de tous ses appareils ?',
                                )
                            "
                        >
                            Déconnecter partout
                        </Button>
                    </div>

                    <div class="text-sm">
                        <p class="text-muted-foreground">Accès plateforme</p>
                        <Button
                            size="sm"
                            variant="outline"
                            class="mt-1"
                            @click="
                                post(
                                    'super-admin',
                                    user.is_super_admin
                                        ? 'Retirer les droits Super Admin ?'
                                        : 'Accorder les droits Super Admin ? Ce compte pourra administrer toute la plateforme.',
                                    { value: !user.is_super_admin },
                                )
                            "
                        >
                            {{
                                user.is_super_admin
                                    ? 'Retirer Super Admin'
                                    : 'Nommer Super Admin'
                            }}
                        </Button>
                    </div>

                    <div class="mt-2 border-t pt-3">
                        <Button
                            v-if="!user.is_suspended"
                            variant="destructive"
                            class="w-full"
                            @click="
                                suspendForm.reset();
                                showSuspend = true;
                            "
                        >
                            Suspendre le compte
                        </Button>
                        <Button
                            v-else
                            class="w-full"
                            @click="
                                post(
                                    'reactivate',
                                    `Réactiver le compte de ${user.name} ?`,
                                )
                            "
                        >
                            Réactiver le compte
                        </Button>
                    </div>
                </template>
            </section>
        </div>
    </div>
</template>
