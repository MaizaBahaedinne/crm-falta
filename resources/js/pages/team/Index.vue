<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Équipe', href: '/team' }],
    },
});

interface Member {
    id: number;
    name: string;
    email: string;
    is_owner: boolean;
    roles: string[];
}

const props = defineProps<{
    members: Member[];
    assignableRoles: string[];
}>();

const showForm = ref(false);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: props.assignableRoles[0] ?? '',
});

function submit() {
    form.post('/team', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
}

function changeRole(member: Member, e: Event) {
    const role = (e.target as HTMLSelectElement).value;
    router.put(`/team/${member.id}`, { role }, { preserveScroll: true });
}

function removeMember(member: Member) {
    if (confirm(`Retirer ${member.name} de l'agence ?`)) {
        router.delete(`/team/${member.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Équipe" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Équipe de l'agence</h1>
            <button
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showForm = !showForm"
            >
                Ajouter un collaborateur
            </button>
        </div>

        <form
            v-if="showForm"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.name" required placeholder="Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.email" required type="email" placeholder="Email *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input
                v-model="form.password"
                type="password"
                placeholder="Mot de passe (nouveau compte)"
                class="rounded-md border border-input bg-background px-3 py-2 text-sm"
            />
            <select v-model="form.role" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option v-for="r in assignableRoles" :key="r" :value="r">{{ r }}</option>
            </select>
            <div class="md:col-span-4">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Ajouter
                </button>
                <p class="mt-1 text-xs text-muted-foreground">
                    Si l'email correspond à un compte existant, il sera rattaché à l'agence (le mot de passe est alors ignoré).
                </p>
                <p v-for="(err, key) in form.errors" :key="key" class="mt-1 text-sm text-destructive">{{ err }}</p>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Rôle</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="member in members" :key="member.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3 font-medium">
                            {{ member.name }}
                            <span v-if="member.is_owner" class="ml-1 rounded bg-primary/10 px-1.5 py-0.5 text-xs text-primary">Propriétaire</span>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ member.email }}</td>
                        <td class="px-4 py-3">
                            <span v-if="member.is_owner">{{ member.roles.join(', ') || '—' }}</span>
                            <select
                                v-else
                                :value="member.roles[0] ?? ''"
                                class="rounded-md border border-input bg-background px-2 py-1 text-sm"
                                @change="changeRole(member, $event)"
                            >
                                <option v-for="r in assignableRoles" :key="r" :value="r">{{ r }}</option>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <button
                                v-if="!member.is_owner"
                                type="button"
                                class="text-sm text-destructive underline-offset-4 hover:underline"
                                @click="removeMember(member)"
                            >
                                Retirer
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
