<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    CreditCard,
    LogOut,
    Palette,
    ShieldCheck,
    Smartphone,
    User as UserIcon,
} from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

defineProps<Props>();

const page = usePage();
const auth = computed(() => page.props.auth);
const currentTenant = computed(
    () =>
        auth.value.tenants.find((t) => t.id === auth.value.currentTenantId) ??
        null,
);

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
        <p
            v-if="currentTenant"
            class="px-2 pb-1.5 text-xs text-muted-foreground"
        >
            Agence : {{ currentTenant.name }}
        </p>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" :href="edit()" prefetch>
                <UserIcon class="mr-2 h-4 w-4" />
                Mon profil
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" href="/settings/security">
                <ShieldCheck class="mr-2 h-4 w-4" />
                Sécurité
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                href="/settings/notifications"
            >
                <Bell class="mr-2 h-4 w-4" />
                Préférences de notification
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                href="/settings/appearance"
            >
                <Palette class="mr-2 h-4 w-4" />
                Apparence
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                href="/settings/application"
            >
                <Smartphone class="mr-2 h-4 w-4" />
                Application mobile
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="auth.canManageBilling" :as-child="true">
            <Link class="block w-full cursor-pointer" href="/subscription">
                <CreditCard class="mr-2 h-4 w-4" />
                Abonnement
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            Se déconnecter
        </Link>
    </DropdownMenuItem>
</template>
