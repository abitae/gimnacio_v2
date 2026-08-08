<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { resolveNavIcon } from '@/lib/navIcons';
import type { NavGroup } from '@/types';

const props = defineProps<{
    groups: NavGroup[];
}>();

const INICIO_GROUP = 'Inicio';

const { isCurrentUrl } = useCurrentUrl();
const { state, isMobile } = useSidebar();

const isCollapsed = computed(() => state.value === 'collapsed');

function isFlatGroup(group: NavGroup): boolean {
    return group.title === INICIO_GROUP || group.items.length === 1;
}

function groupHasActiveItem(group: NavGroup): boolean {
    return group.items.some(
        (item) => item.enabled !== false && isCurrentUrl(item.href),
    );
}

const openGroups = ref<Record<string, boolean>>({});

function isGroupOpen(title: string): boolean {
    return openGroups.value[title] ?? false;
}

function setGroupOpen(title: string, open: boolean) {
    openGroups.value = {
        ...openGroups.value,
        [title]: open,
    };
}

function syncOpenState() {
    const next: Record<string, boolean> = { ...openGroups.value };

    for (const group of props.groups) {
        if (isFlatGroup(group)) {
            continue;
        }

        if (next[group.title] === undefined) {
            next[group.title] = groupHasActiveItem(group);
        }

        if (groupHasActiveItem(group)) {
            next[group.title] = true;
        }
    }

    openGroups.value = next;
}

watch(
    () => props.groups,
    () => syncOpenState(),
    { immediate: true, deep: true },
);

function dropdownSide(): 'bottom' | 'right' | 'left' {
    if (isMobile.value) {
        return 'bottom';
    }

    return isCollapsed.value ? 'right' : 'bottom';
}

function showSectionHeader(
    items: NavGroup['items'],
    index: number,
): boolean {
    const section = items[index]?.section;

    if (! section) {
        return false;
    }

    return index === 0 || items[index - 1]?.section !== section;
}
</script>

<template>
    <SidebarGroup
        v-for="group in groups"
        :key="group.title"
        class="px-2 py-0"
    >
        <!-- Inicio: enlaces directos, sin acordeón -->
        <template v-if="isFlatGroup(group)">
            <SidebarGroupLabel>{{ group.title }}</SidebarGroupLabel>
            <SidebarMenu>
                <SidebarMenuItem
                    v-for="item in group.items"
                    :key="`${group.title}-${item.title}`"
                >
                    <SidebarMenuButton
                        v-if="item.enabled !== false"
                        as-child
                        :is-active="isCurrentUrl(item.href)"
                        :tooltip="item.title"
                    >
                        <Link :href="item.href">
                            <component
                                :is="resolveNavIcon(item.icon)"
                                v-if="resolveNavIcon(item.icon)"
                                class="size-4 shrink-0"
                            />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                    <SidebarMenuButton
                        v-else
                        disabled
                        :tooltip="`${item.title} (próximamente)`"
                        class="cursor-not-allowed opacity-50"
                    >
                        <component
                            :is="resolveNavIcon(item.icon)"
                            v-if="resolveNavIcon(item.icon)"
                            class="size-4 shrink-0"
                        />
                        <span>{{ item.title }}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </template>

        <!-- Colapsado: icono del grupo abre submenú en dropdown -->
        <SidebarMenu v-else-if="isCollapsed">
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <SidebarMenuButton
                            :is-active="groupHasActiveItem(group)"
                            class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        >
                            <component
                                :is="resolveNavIcon(group.icon)"
                                v-if="resolveNavIcon(group.icon)"
                                class="size-4 shrink-0"
                            />
                            <span>{{ group.title }}</span>
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        class="min-w-52 rounded-lg"
                        :side="dropdownSide()"
                        align="start"
                        :side-offset="8"
                    >
                        <DropdownMenuLabel>{{ group.title }}</DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <template
                            v-for="(item, itemIndex) in group.items"
                            :key="`${group.title}-${item.title}`"
                        >
                            <DropdownMenuLabel
                                v-if="showSectionHeader(group.items, itemIndex)"
                                class="text-xs font-normal text-muted-foreground"
                            >
                                {{ item.section }}
                            </DropdownMenuLabel>
                            <DropdownMenuItem
                                v-if="item.enabled !== false"
                                as-child
                            >
                                <Link
                                    :href="item.href"
                                    class="flex w-full cursor-pointer items-center gap-2"
                                    :class="{
                                        'bg-accent text-accent-foreground':
                                            isCurrentUrl(item.href),
                                    }"
                                >
                                    <component
                                        :is="resolveNavIcon(item.icon)"
                                        v-if="resolveNavIcon(item.icon)"
                                        class="size-4 shrink-0"
                                    />
                                    <span>{{ item.title }}</span>
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-else
                                disabled
                                class="gap-2 opacity-50"
                            >
                                <component
                                    :is="resolveNavIcon(item.icon)"
                                    v-if="resolveNavIcon(item.icon)"
                                    class="size-4 shrink-0"
                                />
                                <span>{{ item.title }}</span>
                                <span
                                    class="ml-auto text-xs text-muted-foreground"
                                >
                                    Próximamente
                                </span>
                            </DropdownMenuItem>
                        </template>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>

        <!-- Expandido: acordeón desplegable -->
        <SidebarMenu v-else>
            <Collapsible
                :open="isGroupOpen(group.title)"
                class="group/collapsible"
                @update:open="(open) => setGroupOpen(group.title, open)"
            >
                <SidebarMenuItem>
                    <CollapsibleTrigger as-child>
                        <SidebarMenuButton
                            :tooltip="group.title"
                            class="w-full"
                        >
                            <component
                                :is="resolveNavIcon(group.icon)"
                                v-if="resolveNavIcon(group.icon)"
                                class="size-4 shrink-0"
                            />
                            <span class="flex-1 text-left">{{
                                group.title
                            }}</span>
                            <ChevronRight
                                class="ml-auto size-4 shrink-0 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                            />
                        </SidebarMenuButton>
                    </CollapsibleTrigger>

                    <CollapsibleContent>
                        <SidebarMenuSub>
                            <template
                                v-for="(item, itemIndex) in group.items"
                                :key="`${group.title}-${item.title}`"
                            >
                                <SidebarMenuSubItem
                                    v-if="showSectionHeader(group.items, itemIndex)"
                                    class="pointer-events-none mt-2 first:mt-0"
                                >
                                    <span
                                        class="px-2 py-1 text-[10px] font-semibold tracking-wide text-muted-foreground uppercase"
                                    >
                                        {{ item.section }}
                                    </span>
                                </SidebarMenuSubItem>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton
                                        v-if="item.enabled !== false"
                                        as-child
                                        :is-active="isCurrentUrl(item.href)"
                                    >
                                        <Link :href="item.href">
                                            <component
                                                :is="resolveNavIcon(item.icon)"
                                                v-if="resolveNavIcon(item.icon)"
                                                class="size-4 shrink-0"
                                            />
                                            <span>{{ item.title }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                    <SidebarMenuSubButton
                                        v-else
                                        aria-disabled="true"
                                        class="pointer-events-none cursor-not-allowed opacity-50"
                                    >
                                        <component
                                            :is="resolveNavIcon(item.icon)"
                                            v-if="resolveNavIcon(item.icon)"
                                            class="size-4 shrink-0"
                                        />
                                        <span>{{ item.title }}</span>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </template>
                        </SidebarMenuSub>
                    </CollapsibleContent>
                </SidebarMenuItem>
            </Collapsible>
        </SidebarMenu>
    </SidebarGroup>
</template>
