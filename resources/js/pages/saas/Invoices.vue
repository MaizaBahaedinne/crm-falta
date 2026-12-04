<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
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
            { title: 'Factures SaaS', href: '/saas/invoices' },
        ],
    },
});

interface InvoiceRow {
    id: number;
    number: string;
    tenant: string | null;
    tenant_id: number;
    plan_name: string;
    period: string;
    total: string;
    currency: string;
    status: string;
    status_label: string;
    is_overdue: boolean;
    issued_at: string;
    due_at: string;
    paid_at: string | null;
    payment_method: string | null;
    payment_reference: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    invoices: { data: InvoiceRow[]; links: PaginationLink[] };
    filters: { status: string };
}>();

const status = ref(props.filters.status ?? '');

watch(status, (value) => {
    router.get(
        '/saas/invoices',
        { status: value || undefined },
        { preserveState: true, replace: true },
    );
});

const paying = ref<InvoiceRow | null>(null);
const payForm = useForm({
    paid_at: new Date().toISOString().slice(0, 10),
    payment_method: 'virement',
    payment_reference: '',
});

function openPay(invoice: InvoiceRow) {
    paying.value = invoice;
    payForm.reset();
    payForm.clearErrors();
}

function submitPay() {
    if (!paying.value) {
        return;
    }

    payForm.post(`/saas/invoices/${paying.value.id}/pay`, {
        preserveScroll: true,
        onSuccess: () => (paying.value = null),
    });
}

function voidInvoice(invoice: InvoiceRow) {
    if (window.confirm(`Annuler la facture ${invoice.number} ?`)) {
        router.post(
            `/saas/invoices/${invoice.id}/void`,
            {},
            { preserveScroll: true },
        );
    }
}

function money(value: string, currency: string): string {
    return (
        Number(value).toLocaleString('fr-FR', { minimumFractionDigits: 3 }) +
        ' ' +
        currency
    );
}

const methods: Record<string, string> = {
    virement: 'Virement',
    cheque: 'Chèque',
    especes: 'Espèces',
    carte: 'Carte',
    autre: 'Autre',
};
</script>

<template>
    <Head title="Factures SaaS" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold">Factures d'abonnement</h1>
            <FormSelect v-model="status" class="ml-auto w-48">
                <option value="">Toutes</option>
                <option value="issued">À payer</option>
                <option value="overdue">En retard</option>
                <option value="paid">Payées</option>
                <option value="void">Annulées</option>
            </FormSelect>
        </div>

        <FormModal
            :open="paying !== null"
            size="sm"
            :title="`Encaisser ${paying?.number ?? ''}`"
            :description="
                paying
                    ? `${paying.tenant} — ${money(paying.total, paying.currency)} TTC`
                    : ''
            "
            submit-label="Enregistrer le paiement"
            :processing="payForm.processing"
            @update:open="(open) => !open && (paying = null)"
            @submit="submitPay"
        >
            <FormField
                label="Date du paiement"
                required
                :error="payForm.errors.paid_at"
            >
                <Input v-model="payForm.paid_at" type="date" required />
            </FormField>
            <FormField
                label="Moyen de paiement"
                required
                :error="payForm.errors.payment_method"
            >
                <FormSelect v-model="payForm.payment_method">
                    <option
                        v-for="(label, value) in methods"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </FormSelect>
            </FormField>
            <FormField
                label="Référence"
                :error="payForm.errors.payment_reference"
            >
                <Input
                    v-model="payForm.payment_reference"
                    placeholder="N° de virement, de chèque..."
                />
            </FormField>
        </FormModal>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-left text-sm">
                <thead>
                    <tr
                        class="border-b border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <th class="px-4 py-3 font-medium">Numéro</th>
                        <th class="px-4 py-3 font-medium">Agence</th>
                        <th class="px-4 py-3 font-medium">Plan / période</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Total TTC
                        </th>
                        <th class="px-4 py-3 font-medium">Échéance</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="inv in invoices.data"
                        :key="inv.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                    >
                        <td class="px-4 py-3 font-medium">{{ inv.number }}</td>
                        <td class="px-4 py-3">
                            <Link
                                :href="`/saas/tenants/${inv.tenant_id}`"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ inv.tenant ?? '—' }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">
                            {{ inv.plan_name }}
                            <div class="text-xs text-muted-foreground">
                                {{ inv.period }}
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ money(inv.total, inv.currency) }}
                        </td>
                        <td class="px-4 py-3">{{ inv.due_at }}</td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    inv.status === 'paid'
                                        ? 'default'
                                        : inv.is_overdue
                                          ? 'destructive'
                                          : 'secondary'
                                "
                            >
                                {{ inv.status_label }}
                            </Badge>
                            <div
                                v-if="inv.paid_at"
                                class="text-xs text-muted-foreground"
                            >
                                {{ inv.paid_at }} ·
                                {{
                                    methods[inv.payment_method ?? ''] ??
                                    inv.payment_method
                                }}
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <Button
                                    v-if="inv.status === 'issued'"
                                    size="sm"
                                    @click="openPay(inv)"
                                    >Encaisser</Button
                                >
                                <Button
                                    v-if="inv.status === 'issued'"
                                    size="sm"
                                    variant="outline"
                                    @click="voidInvoice(inv)"
                                >
                                    Annuler
                                </Button>
                                <a
                                    :href="`/saas/invoices/${inv.id}/pdf`"
                                    class="inline-flex items-center gap-1 text-xs underline-offset-4 hover:underline"
                                >
                                    <Download class="size-3.5" /> PDF
                                </a>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="invoices.data.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            Aucune facture.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="invoices.links.length > 3" class="flex flex-wrap gap-1">
            <Link
                v-for="link in invoices.links"
                :key="link.label"
                :href="link.url ?? ''"
                class="rounded-md border px-3 py-1 text-sm"
                :class="{
                    'bg-muted font-medium': link.active,
                    'pointer-events-none opacity-50': !link.url,
                }"
                preserve-scroll
            >
                <span v-html="link.label" />
            </Link>
        </div>
    </div>
</template>
