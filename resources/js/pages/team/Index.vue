<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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
            <Button class="ml-auto" @click="showForm = true">Ajouter un collaborateur</Button>
        </div>

        <FormModal
            v-model:open="showForm"
            size="sm"
            title="Ajouter un collaborateur"
            description="Si l'email correspond à un compte existant, il sera rattaché à l'agence (le mot de passe est alors ignoré)."
            submit-label="Ajouter"
            :processing="form.processing"
            @submit="submit"
        >
            <FormField label="Nom" required :error="form.errors.name">
                <Input v-model="form.name" required />
            </FormField>
            <FormField label="Email" required :error="form.errors.email">
                <Input v-model="form.email" type="email" required />
            </FormField>
            <FormField label="Mot de passe (nouveau compte)" :error="form.errors.password">
                <Input v-model="form.password" type="password" />
            </FormField>
            <FormField label="Rôle" :error="form.errors.role">
                <FormSelect v-model="form.role">
                    <option v-for="r in assignableRoles" :key="r" :value="r">{{ r }}</option>
                </FormSelect>
            </FormField>
        </FormModal>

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
                            <FormSelect
                                v-else
                                class="h-8 w-40"
                                :model-value="member.roles[0] ?? ''"
                                @change="changeRole(member, $event)"
                            >
                                <option v-for="r in assignableRoles" :key="r" :value="r">{{ r }}</option>
                            </FormSelect>
                        </td>
                        <td class="px-4 py-3">
                            <Button
                                v-if="!member.is_owner"
                                variant="ghost"
                                size="sm"
                                class="text-destructive"
                                @click="removeMember(member)"
                            >
                                Retirer
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
