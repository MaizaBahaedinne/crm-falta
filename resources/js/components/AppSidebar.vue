<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Boxes,
    Building2,
    CreditCard,
    CalendarDays,
    FileText,
    Handshake,
    KanbanSquare,
    Landmark,
    UserCog,
    LayoutGrid,
    Mail,
    MailPlus,
    Receipt,
    ShieldCheck,
    Sparkles,
    UserPlus,
    Users,
    UsersRound,
    Wallet,
    Wand2,
    Workflow,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import TenantSwitcher from '@/components/TenantSwitcher.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];

    // Les pages métier nécessitent une agence active.
    if (page.props.auth.hasTenant) {
        // Modules optionnels : affichés seulement s'ils sont inclus dans le
        // plan de l'agence (phase 8 — le serveur bloque aussi les routes).
        const has = (feature: string) =>
            (page.props.auth.features ?? []).includes(feature);

        items.push(
            { title: 'Tableau de bord', href: dashboard(), icon: LayoutGrid },
            { title: 'Clients', href: '/crm/clients', icon: Building2 },
            { title: 'Prospects', href: '/crm/leads', icon: UserPlus },
            { title: 'Pipeline', href: '/crm/pipeline', icon: KanbanSquare },
            { title: 'Événements', href: '/events', icon: CalendarDays },
            { title: 'Catalogue', href: '/concepts', icon: Sparkles },
            { title: 'Prestataires', href: '/vendors', icon: Handshake },
            { title: 'Ressources', href: '/resources', icon: Boxes },
        );

        if (has('finance')) {
            items.push(
                { title: 'Devis', href: '/finance/quotes', icon: FileText },
                { title: 'Factures', href: '/finance/invoices', icon: Receipt },
                { title: 'Dépenses', href: '/finance/expenses', icon: Wallet },
            );
        }

        if (has('marketing')) {
            items.push(
                {
                    title: 'Campagnes',
                    href: '/marketing/campaigns',
                    icon: Mail,
                },
                {
                    title: 'Modèles email',
                    href: '/marketing/templates',
                    icon: MailPlus,
                },
                {
                    title: 'Audience',
                    href: '/marketing/subscribers',
                    icon: UsersRound,
                },
            );
        }

        if (has('automation')) {
            items.push({
                title: 'Automatisations',
                href: '/automation',
                icon: Workflow,
            });
        }

        if (has('ai')) {
            items.push({
                title: 'Assistant IA',
                href: '/ai/proposal',
                icon: Wand2,
            });
        }

        if (page.props.auth.canManageTeam) {
            items.push({ title: 'Équipe', href: '/team', icon: Users });
        }

        if (page.props.auth.canManageBilling) {
            items.push({
                title: 'Abonnement',
                href: '/subscription',
                icon: BadgeCheck,
            });
        }
    }

    if (page.props.auth.isSuperAdmin) {
        items.push(
            { title: 'Plateforme SaaS', href: '/saas', icon: ShieldCheck },
            { title: 'Agences', href: '/saas/tenants', icon: Landmark },
            { title: 'Utilisateurs', href: '/saas/users', icon: UserCog },
            { title: 'Plans', href: '/saas/plans', icon: BadgeCheck },
            {
                title: 'Factures SaaS',
                href: '/saas/invoices',
                icon: CreditCard,
            },
        );
    }

    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <TenantSwitcher v-if="page.props.auth.tenants.length > 0" />
            <SidebarMenu v-else>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/saas">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
