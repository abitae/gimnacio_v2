<script setup lang="ts">
import { computed, watch } from 'vue';
import type { InertiaForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PagoMetodosFields from '@/components/forms/PagoMetodosFields.vue';
import type { PagoMetodoLinea } from '@/components/forms/PagoMetodosFields.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    addDaysIso,
    installmentSchedule,
    todayIso,
} from '@/lib/enrollmentQuote';
import { formatCurrency, formatDate } from '@/lib/formatters';
import type {
    Clase,
    ClienteOption,
    Membresia,
    ModalidadPago,
    PaymentMethod,
    PlanType,
} from '@/types/clients';

export type EnrollmentFormShape = {
    cliente_id: number | null;
    plan_type: PlanType;
    membresia_id: number | null;
    clase_id: number | null;
    fecha_inicio: string;
    precio: string;
    descuento: string;
    modalidad_pago: ModalidadPago;
    numero_cuotas: number;
    monto_inicial: string;
    metodos: PagoMetodoLinea[];
    notas: string;
};

const props = defineProps<{
    form: InertiaForm<EnrollmentFormShape>;
    clientes: ClienteOption[];
    membresias: Membresia[];
    clases: Clase[];
    paymentMethods?: PaymentMethod[];
    lockCliente?: boolean;
    warnActiveMembership?: boolean;
    idPrefix?: string;
}>();

const prefix = computed(() => props.idPrefix ?? '');

const selectedMembresia = computed(() =>
    props.membresias.find((item) => item.id === props.form.membresia_id),
);

const clienteId = computed({
    get: () =>
        props.form.cliente_id !== null
            ? String(props.form.cliente_id)
            : undefined,
    set: (value: string | undefined) => {
        props.form.cliente_id = value ? Number(value) : null;
    },
});

const planType = computed({
    get: () => props.form.plan_type,
    set: (value: string) => {
        if (props.form.plan_type === value) {
            return;
        }

        props.form.plan_type = value as PlanType;
        props.form.membresia_id = null;
        props.form.clase_id = null;
        props.form.precio = '';

        if (value === 'clase') {
            props.form.modalidad_pago = 'contado';
        }
    },
});

const membresiaId = computed({
    get: () =>
        props.form.membresia_id !== null
            ? String(props.form.membresia_id)
            : undefined,
    set: (value: string | undefined) => {
        props.form.membresia_id = value ? Number(value) : null;
        const membresia = props.membresias.find(
            (item) => item.id === props.form.membresia_id,
        );

        if (membresia) {
            props.form.precio = membresia.precio;

            if (!props.form.fecha_inicio) {
                props.form.fecha_inicio = todayIso();
            }
        }
    },
});

const claseId = computed({
    get: () =>
        props.form.clase_id !== null ? String(props.form.clase_id) : undefined,
    set: (value: string | undefined) => {
        props.form.clase_id = value ? Number(value) : null;
        const clase = props.clases.find((item) => item.id === props.form.clase_id);

        if (clase) {
            props.form.precio = clase.precio;
        }
    },
});

const modalidadPago = computed({
    get: () => props.form.modalidad_pago,
    set: (value: string) => {
        props.form.modalidad_pago = value as ModalidadPago;
    },
});

const isCuotas = computed(
    () => props.form.plan_type === 'membresia' && props.form.modalidad_pago === 'cuotas',
);
const isMembresia = computed(() => props.form.plan_type === 'membresia');

const fechaFin = computed(() => {
    if (!isMembresia.value || !props.form.fecha_inicio || !selectedMembresia.value) {
        return '';
    }

    const dias = selectedMembresia.value.duracion_dias || 30;

    return addDaysIso(props.form.fecha_inicio, dias);
});

const precioNumero = computed(() => Number(props.form.precio || 0));
const descuentoNumero = computed(() => Number(props.form.descuento || 0));
const total = computed(() =>
    Math.max(0, precioNumero.value - descuentoNumero.value),
);
const numeroCuotas = computed(() => Number(props.form.numero_cuotas) || 0);
const montoInicialNumero = computed(() => Number(props.form.monto_inicial || 0));
const cobraAhora = computed(
    () => isCuotas.value || montoInicialNumero.value > 0,
);

const cronograma = computed(() => {
    if (!isCuotas.value || numeroCuotas.value < 2 || total.value <= 0) {
        return [];
    }

    const inicio = props.form.fecha_inicio || todayIso();

    return installmentSchedule(
        total.value,
        numeroCuotas.value,
        inicio,
        montoInicialNumero.value > 0 ? montoInicialNumero.value : undefined,
    );
});

watch(
    [total, numeroCuotas, isCuotas],
    ([nuevoTotal, nuevasCuotas, cuotas], previous) => {
        if (!cuotas || nuevasCuotas < 2 || nuevoTotal <= 0) {
            return;
        }

        const sugerido = (nuevoTotal / nuevasCuotas).toFixed(2);
        const prevCuotas = previous?.[1];
        const cambioCuotas = prevCuotas !== undefined && prevCuotas !== nuevasCuotas;
        const vacio = !props.form.monto_inicial;

        if (vacio || cambioCuotas) {
            props.form.monto_inicial = sugerido;
            syncMetodoMonto(Number(sugerido));
        }
    },
);

watch(
    () => props.paymentMethods,
    (methods) => {
        const first = methods?.[0];
        const actual = props.form.metodos?.[0];

        if (first && actual && actual.payment_method_id === null) {
            props.form.metodos = [
                { ...actual, payment_method_id: first.id },
            ];
        }
    },
    { immediate: true },
);

watch(montoInicialNumero, (inicial) => {
    if (cobraAhora.value) {
        syncMetodoMonto(inicial);
    }
});

function syncMetodoMonto(monto: number) {
    const metodos = props.form.metodos ?? [];

    if (metodos.length !== 1) {
        return;
    }

    props.form.metodos = [
        {
            ...metodos[0],
            monto: monto > 0 ? monto.toFixed(2) : '',
        },
    ];
}
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <p
            v-if="warnActiveMembership && isMembresia"
            class="sm:col-span-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200"
            data-test="warn-membresia-activa"
        >
            Este cliente ya tiene una membresía activa. Al matricular otra, la
            actual pasará a congelada.
        </p>

        <div v-if="!lockCliente" class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}cliente_id`">Cliente</Label>
            <Select v-model="clienteId" required>
                <SelectTrigger :id="`${prefix}cliente_id`">
                    <SelectValue placeholder="Seleccionar cliente" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="cliente in clientes"
                        :key="cliente.id"
                        :value="String(cliente.id)"
                    >
                        {{ cliente.codigo_cliente }} · {{ cliente.nombres }}
                        {{ cliente.apellidos }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.cliente_id" />
        </div>

        <div class="grid gap-2 sm:col-span-2">
            <Label>Tipo de plan</Label>
            <div
                class="grid grid-cols-2 rounded-lg border bg-muted/50 p-0.5"
                role="group"
                aria-label="Tipo de plan"
            >
                <Button
                    type="button"
                    size="sm"
                    :variant="form.plan_type === 'membresia' ? 'default' : 'ghost'"
                    class="h-8"
                    @click="planType = 'membresia'"
                >
                    Membresía
                </Button>
                <Button
                    type="button"
                    size="sm"
                    :variant="form.plan_type === 'clase' ? 'default' : 'ghost'"
                    class="h-8"
                    @click="planType = 'clase'"
                >
                    Clase
                </Button>
            </div>
            <InputError :message="form.errors.plan_type" />
        </div>

        <div v-if="isMembresia" class="grid gap-2">
            <Label :for="`${prefix}membresia_id`">Membresía</Label>
            <Select v-model="membresiaId" required>
                <SelectTrigger :id="`${prefix}membresia_id`">
                    <SelectValue placeholder="Seleccionar membresía" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="membresia in membresias"
                        :key="membresia.id"
                        :value="String(membresia.id)"
                    >
                        {{ membresia.nombre }} ·
                        {{ formatCurrency(membresia.precio) }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.membresia_id" />
        </div>

        <div v-else class="grid gap-2">
            <Label :for="`${prefix}clase_id`">Clase</Label>
            <Select v-model="claseId" required>
                <SelectTrigger :id="`${prefix}clase_id`">
                    <SelectValue placeholder="Seleccionar clase" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="clase in clases"
                        :key="clase.id"
                        :value="String(clase.id)"
                    >
                        {{ clase.nombre }} · {{ formatCurrency(clase.precio) }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.clase_id" />
        </div>

        <div v-if="isMembresia" class="grid gap-2">
            <Label>Modalidad de pago</Label>
            <div
                class="grid grid-cols-2 rounded-lg border bg-muted/50 p-0.5"
                role="group"
                aria-label="Modalidad de pago"
            >
                <Button
                    type="button"
                    size="sm"
                    :variant="form.modalidad_pago === 'contado' ? 'default' : 'ghost'"
                    class="h-8"
                    @click="modalidadPago = 'contado'"
                >
                    Contado
                </Button>
                <Button
                    type="button"
                    size="sm"
                    :variant="form.modalidad_pago === 'cuotas' ? 'default' : 'ghost'"
                    class="h-8"
                    @click="modalidadPago = 'cuotas'"
                >
                    Cuotas
                </Button>
            </div>
            <InputError :message="form.errors.modalidad_pago" />
        </div>

        <div v-if="isCuotas" class="grid gap-2">
            <Label :for="`${prefix}numero_cuotas`">Número de cuotas</Label>
            <Input
                :id="`${prefix}numero_cuotas`"
                v-model="form.numero_cuotas"
                type="number"
                min="2"
                max="60"
                required
            />
            <p class="text-xs text-muted-foreground">Mínimo 2 cuotas.</p>
            <InputError :message="form.errors.numero_cuotas" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}monto_inicial`">Monto inicial</Label>
            <Input
                :id="`${prefix}monto_inicial`"
                v-model="form.monto_inicial"
                type="number"
                min="0.01"
                step="0.01"
                :required="isCuotas"
                data-test="monto-inicial"
            />
            <p class="text-xs text-muted-foreground">
                <template v-if="isCuotas">
                    Es la primera cuota y se cobra al matricular. El resto se
                    reparte en las cuotas siguientes.
                </template>
                <template v-else>
                    Opcional. Si lo indicas, se cobra ahora a cuenta del total.
                </template>
            </p>
            <InputError :message="form.errors.monto_inicial" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}fecha_inicio`">Fecha de inicio</Label>
            <Input
                :id="`${prefix}fecha_inicio`"
                v-model="form.fecha_inicio"
                type="date"
            />
            <InputError :message="form.errors.fecha_inicio" />
        </div>

        <div v-if="isMembresia" class="grid gap-2">
            <Label :for="`${prefix}fecha_fin`">Fecha fin (según plan)</Label>
            <Input
                :id="`${prefix}fecha_fin`"
                :model-value="fechaFin"
                type="date"
                readonly
                class="cursor-not-allowed opacity-90"
                data-test="fecha-fin-calculada"
            />
            <p v-if="selectedMembresia" class="text-xs text-muted-foreground">
                {{ selectedMembresia.duracion_dias }} días de vigencia.
            </p>
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}precio`">Precio</Label>
            <Input
                :id="`${prefix}precio`"
                v-model="form.precio"
                type="number"
                min="0"
                step="0.01"
            />
            <InputError :message="form.errors.precio" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}descuento`">Descuento</Label>
            <Input
                :id="`${prefix}descuento`"
                v-model="form.descuento"
                type="number"
                min="0"
                step="0.01"
            />
            <InputError :message="form.errors.descuento" />
        </div>

        <div
            v-if="isMembresia && (selectedMembresia || total > 0)"
            class="sm:col-span-2 space-y-3 rounded-lg border bg-muted/40 p-3"
            data-test="enrollment-quote"
        >
            <p class="text-sm font-medium">Resumen automático</p>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-muted-foreground">Total</p>
                    <p class="text-base font-semibold tabular-nums">
                        {{ formatCurrency(total) }}
                    </p>
                </div>
                <div v-if="fechaFin">
                    <p class="text-xs text-muted-foreground">Vigencia</p>
                    <p class="text-sm font-medium">
                        {{ formatDate(form.fecha_inicio) }}
                        → {{ formatDate(fechaFin) }}
                    </p>
                </div>
                <div v-if="isCuotas">
                    <p class="text-xs text-muted-foreground">Cuotas</p>
                    <p class="text-base font-semibold tabular-nums">
                        {{ Math.max(numeroCuotas, 2) }}
                    </p>
                </div>
            </div>
            <div v-if="isCuotas && cronograma.length" class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-muted-foreground">
                            <th class="py-1 pr-2 font-medium uppercase tracking-wide">
                                Cuota
                            </th>
                            <th class="py-1 pr-2 font-medium uppercase tracking-wide">
                                Vencimiento
                            </th>
                            <th class="py-1 font-medium uppercase tracking-wide">
                                Monto
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="cuota in cronograma"
                            :key="cuota.numero"
                            class="border-t border-border/60"
                        >
                            <td class="py-1.5 pr-2">{{ cuota.numero }}</td>
                            <td class="py-1.5 pr-2">
                                {{ formatDate(cuota.fecha_vencimiento) }}
                            </td>
                            <td class="py-1.5 font-medium tabular-nums">
                                {{ formatCurrency(cuota.monto) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div
            v-if="cobraAhora && paymentMethods?.length"
            class="sm:col-span-2 space-y-2"
        >
            <InputError :message="(form.errors as Record<string, string | undefined>).caja" />
            <PagoMetodosFields
                v-model="form.metodos"
                :payment-methods="paymentMethods"
                :expected-total="montoInicialNumero"
                :id-prefix="`${prefix}alta`"
                :errors="form.errors"
            />
        </div>

        <div class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}notas`">Notas</Label>
            <textarea
                :id="`${prefix}notas`"
                v-model="form.notas"
                rows="3"
                class="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
            />
            <InputError :message="form.errors.notas" />
        </div>
    </div>
</template>
