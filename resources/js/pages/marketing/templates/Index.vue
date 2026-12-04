<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Modèles d\'email', href: '/marketing/templates' }],
    },
});

interface TemplateRow {
    id: number;
    name: string;
    subject: string;
    body: string;
}

defineProps<{
    templates: TemplateRow[];
}>();

const showForm = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({ name: '', subject: '', body: '' });

function startEdit(template: TemplateRow) {
    editingId.value = template.id;
    showForm.value = true;
    form.name = template.name;
    form.subject = template.subject;
    form.body = template.body;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
            editingId.value = null;
        },
    };
    if (editingId.value) {
        form.put(`/marketing/templates/${editingId.value}`, options);
    } else {
        form.post('/marketing/templates', options);
    }
}

function destroy(template: TemplateRow) {
    if (confirm(`Supprimer le modèle « ${template.name} » ?`)) {
        router.delete(`/marketing/templates/${template.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Modèles d'email" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Modèles d'email</h1>
            <button
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showForm = !showForm; editingId = null; form.reset()"
            >
                Nouveau modèle
            </button>
        </div>

        <form
            v-if="showForm"
            class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <div class="grid gap-3 md:grid-cols-2">
                <input v-model="form.name" required placeholder="Nom du modèle *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                <input v-model="form.subject" required placeholder="Sujet de l'email *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            </div>
            <textarea
                v-model="form.body"
                required
                rows="8"
                :placeholder="'Contenu HTML — utilisez {{name}} pour personnaliser'"
                class="rounded-md border border-input bg-background px-3 py-2 font-mono text-sm"
            />
            <div>
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    {{ editingId ? 'Enregistrer' : 'Créer' }}
                </button>
            </div>
        </form>

        <div class="grid gap-4 md:grid-cols-2">
            <div v-for="template in templates" :key="template.id" class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-semibold">{{ template.name }}</h3>
                        <p class="text-sm text-muted-foreground">{{ template.subject }}</p>
                    </div>
                    <div class="flex gap-2 text-sm">
                        <button type="button" class="underline underline-offset-4" @click="startEdit(template)">Modifier</button>
                        <button type="button" class="text-destructive underline underline-offset-4" @click="destroy(template)">Supprimer</button>
                    </div>
                </div>
            </div>
            <p v-if="templates.length === 0" class="text-muted-foreground">Aucun modèle.</p>
        </div>
    </div>
</template>
