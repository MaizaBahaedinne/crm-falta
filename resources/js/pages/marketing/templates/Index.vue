<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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

function startCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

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
            <Button class="ml-auto" @click="startCreate">Nouveau modèle</Button>
        </div>

        <FormModal
            v-model:open="showForm"
            size="xl"
            :title="editingId ? 'Modifier le modèle' : 'Nouveau modèle'"
            description="Modèle réutilisable pour vos campagnes email."
            :submit-label="editingId ? 'Enregistrer' : 'Créer le modèle'"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom du modèle" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Sujet de l'email" required :error="form.errors.subject">
                    <Input v-model="form.subject" required />
                </FormField>
                <FormField label="Corps" required full :error="form.errors.body">
                    <textarea
                        v-model="form.body"
                        required
                        rows="8"
                        :placeholder="'Contenu HTML — utilisez {{name}} pour personnaliser'"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
            </div>
        </FormModal>

        <div class="grid gap-4 md:grid-cols-2">
            <div v-for="template in templates" :key="template.id" class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold">{{ template.name }}</h3>
                        <p class="text-sm text-muted-foreground">{{ template.subject }}</p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <Button variant="outline" size="sm" @click="startEdit(template)">Modifier</Button>
                        <Button variant="ghost" size="sm" class="text-destructive" @click="destroy(template)">Supprimer</Button>
                    </div>
                </div>
            </div>
            <p v-if="templates.length === 0" class="text-muted-foreground">Aucun modèle.</p>
        </div>
    </div>
</template>
