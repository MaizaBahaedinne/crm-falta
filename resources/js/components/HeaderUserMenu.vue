<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';

// Menu utilisateur de l'en-tête (en haut à droite).
const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();
</script>

<template>
    <DropdownMenu v-if="user">
        <DropdownMenuTrigger
            class="flex items-center gap-2 rounded-full p-0.5 pr-2 text-sm outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring data-[state=open]:bg-accent"
            data-test="header-user-menu"
            :aria-label="`Menu de ${user.name}`"
        >
            <Avatar class="size-8 overflow-hidden rounded-full">
                <AvatarImage
                    v-if="user.avatar"
                    :src="user.avatar"
                    :alt="user.name"
                />
                <AvatarFallback class="rounded-full text-xs">
                    {{ getInitials(user.name) }}
                </AvatarFallback>
            </Avatar>
            <span class="hidden max-w-32 truncate font-medium md:inline">
                {{ user.name }}
            </span>
            <ChevronDown
                class="hidden size-4 text-muted-foreground md:inline"
            />
        </DropdownMenuTrigger>
        <DropdownMenuContent
            class="w-64 rounded-lg"
            align="end"
            :side-offset="6"
        >
            <UserMenuContent :user="user" />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
