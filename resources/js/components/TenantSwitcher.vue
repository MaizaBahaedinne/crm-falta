<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, ChevronsUpDown } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';

// Sélecteur d'agence (CDC §16) : l'agence active est conservée en session,
// le serveur vérifie l'appartenance à chaque bascule.
const page = usePage();
const { isMobile } = useSidebar();

const tenants = computed(() => page.props.auth.tenants);
const current = computed(
    () =>
        tenants.value.find((t) => t.id === page.props.auth.currentTenantId) ??
        tenants.value[0] ??
        null,
);

function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]!.toUpperCase())
        .join('');
}

function switchTo(id: number) {
    if (id !== current.value?.id) {
        router.post('/tenant/switch', { tenant_id: id });
    }
}
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        data-test="tenant-switcher"
                    >
                        <div
                            class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
                        >
                            <AppLogoIcon
                                class="size-5 fill-current text-white dark:text-black"
                            />
                        </div>
                        <div class="ml-1 grid flex-1 text-left text-sm">
                            <span class="truncate leading-tight font-semibold">
                                {{ current?.name ?? page.props.name }}
                            </span>
                            <span
                                class="truncate text-xs text-muted-foreground"
                            >
                                {{
                                    tenants.length > 1
                                        ? `${tenants.length} agences`
                                        : page.props.name
                                }}
                            </span>
                        </div>
                        <ChevronsUpDown class="ml-auto size-4" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                    :side="isMobile ? 'bottom' : 'right'"
                    align="start"
                    :side-offset="4"
                >
                    <DropdownMenuLabel class="text-xs text-muted-foreground">
                        Mes agences
                    </DropdownMenuLabel>
                    <DropdownMenuItem
                        v-for="t in tenants"
                        :key="t.id"
                        class="gap-2 p-2"
                        @select="switchTo(t.id)"
                    >
                        <div
                            class="flex size-6 shrink-0 items-center justify-center rounded-sm border text-[10px] font-medium"
                        >
                            {{ initials(t.name) }}
                        </div>
                        <span class="truncate">{{ t.name }}</span>
                        <Check
                            v-if="t.id === current?.id"
                            class="ml-auto size-4"
                        />
                    </DropdownMenuItem>
                    <p
                        v-if="tenants.length === 1"
                        class="px-2 py-1.5 text-xs text-muted-foreground"
                    >
                        Pour travailler avec une autre agence, demandez à son
                        responsable de vous inviter.
                    </p>
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
