<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { RefreshCw, Settings } from '@lucide/vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import IconAction from '@/components/data/IconAction.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'BioTime', href: '/biotime' },
        ],
    },
});

type SettingRow = {
    id: number;
    sucursal_id: number;
    sucursal?: { id: number; nombre: string; codigo: string };
    enabled: boolean;
    last_heartbeat_at: string | null;
    last_received_at: string | null;
    pending_commands: number;
    failed_commands_24h: number;
    capacity: Record<string, unknown>;
    area_biotime_id: number | null;
    poll_interval_seconds: number;
    employee_limit: number;
    capacity_enforcement_enabled: boolean;
    biotime_base_url: string | null;
    webhook_secret: string | null;
    has_token: boolean;
};

const props = defineProps<{
    settings: SettingRow[];
    recentBatches: Array<Record<string, unknown>>;
    recentErrors: Array<Record<string, unknown>>;
    canEdit: boolean;
}>();

function reconcile(sucursalId: number) {
    router.post(`/biotime/sedes/${sucursalId}/reconcile`, {}, { preserveScroll: true });
}

function regenerateToken(sucursalId: number) {
    if (!confirm('¿Regenerar token del puente? Deberá actualizar el agente.')) return;
    router.post(`/biotime/sedes/${sucursalId}/token`, {}, { preserveScroll: true });
}

function saveSetting(row: SettingRow) {
    router.put(`/biotime/sedes/${row.sucursal_id}`, {
        area_biotime_id: row.area_biotime_id,
        denied_area_biotime_id: null,
        company_biotime_id: null,
        department_biotime_id: null,
        biotime_base_url: row.biotime_base_url,
        poll_interval_seconds: row.poll_interval_seconds,
        enabled: row.enabled,
        capacity_enforcement_enabled: row.capacity_enforcement_enabled,
        employee_limit: row.employee_limit,
    }, { preserveScroll: true });
}

function heartbeatBadge(at: string | null) {
    if (!at) return 'secondary';
    const hours = (Date.now() - new Date(at).getTime()) / 3600000;
    return hours > 2 ? 'destructive' : 'default';
}
</script>

<template>
    <Head title="BioTime" />

    <PageContent>
        <PageHeader
            title="BioTime"
            description="Salud del puente, sedes y sincronización."
        >
            <div class="flex gap-2">
                <Button variant="outline" size="sm" as-child>
                    <a href="/biotime/mapeos">Mapeos</a>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a href="/biotime/historial">Historial</a>
                </Button>
            </div>
        </PageHeader>

        <div class="grid gap-3 lg:grid-cols-2">
            <Card v-for="row in settings" :key="row.id">
                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                    <CardTitle class="text-base">
                        {{ row.sucursal?.nombre ?? `Sede #${row.sucursal_id}` }}
                    </CardTitle>
                    <Badge :variant="row.enabled ? 'default' : 'secondary'">
                        {{ row.enabled ? 'Activo' : 'Off' }}
                    </Badge>
                </CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div class="flex flex-wrap gap-2">
                        <Badge :variant="heartbeatBadge(row.last_heartbeat_at)">
                            Heartbeat {{ row.last_heartbeat_at ? new Date(row.last_heartbeat_at).toLocaleString() : '—' }}
                        </Badge>
                        <Badge variant="outline">Pending {{ row.pending_commands }}</Badge>
                        <Badge variant="outline">Failed 24h {{ row.failed_commands_24h }}</Badge>
                    </div>

                    <p class="text-muted-foreground">
                        Cupo: {{ (row.capacity as any).selected_count ?? 0 }} /
                        {{ (row.capacity as any).client_slots ?? 0 }}
                    </p>

                    <div v-if="canEdit" class="space-y-2 border-t pt-3">
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div>
                                <Label>Área BioTime ID</Label>
                                <Input v-model.number="row.area_biotime_id" type="number" />
                            </div>
                            <div>
                                <Label>Poll (seg)</Label>
                                <Input v-model.number="row.poll_interval_seconds" type="number" />
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Switch v-model:checked="row.enabled" />
                            <span>Habilitado</span>
                        </div>
                        <div class="flex gap-1">
                            <IconAction label="Guardar" @click="saveSetting(row)">
                                <Settings class="size-4" />
                            </IconAction>
                            <IconAction label="Reconciliar" @click="reconcile(row.sucursal_id)">
                                <RefreshCw class="size-4" />
                            </IconAction>
                            <IconAction label="Regenerar token" @click="regenerateToken(row.sucursal_id)">
                                <RefreshCw class="size-4" />
                            </IconAction>
                        </div>
                        <p v-if="row.webhook_secret" class="break-all font-mono text-xs">
                            Token: {{ row.webhook_secret }}
                        </p>
                        <p v-else-if="row.has_token" class="text-muted-foreground text-xs">
                            Token configurado (regenerar para ver).
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card class="mt-4">
            <CardHeader>
                <CardTitle class="text-base">Últimos lotes</CardTitle>
            </CardHeader>
            <CardContent class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="p-2">Entidad</th>
                            <th class="p-2">Estado</th>
                            <th class="p-2">Recibidos</th>
                            <th class="p-2">Procesados</th>
                            <th class="p-2">Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="batch in recentBatches" :key="batch.id as number" class="border-b">
                            <td class="p-2">{{ batch.entity }}</td>
                            <td class="p-2">{{ batch.status }}</td>
                            <td class="p-2">{{ batch.received }}</td>
                            <td class="p-2">{{ batch.processed }}</td>
                            <td class="p-2">{{ batch.received_at }}</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </PageContent>
</template>
