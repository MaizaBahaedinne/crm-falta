<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Boxes,
    Building2,
    CalendarDays,
    Handshake,
    KanbanSquare,
    LayoutGrid,
    Sparkles,
    UserPlus,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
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

const mainNavItems: NavItem[] = [
    {
        title: 'Tableau de bord',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Clients',
        href: '/crm/clients',
        icon: Building2,
    },
    {
        title: 'Prospects',
        href: '/crm/leads',
        icon: UserPlus,
    },
    {
        title: 'Pipeline',
        href: '/crm/pipeline',
        icon: KanbanSquare,
    },
    {
        title: 'Événements',
        href: '/events',
        icon: CalendarDays,
    },
    {
        title: 'Catalogue',
        href: '/concepts',
        icon: Sparkles,
    },
    {
        title: 'Prestataires',
        href: '/vendors',
        icon: Handshake,
    },
    {
        title: 'Ressources',
        href: '/resources',
        icon: Boxes,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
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
