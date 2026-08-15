<script setup lang="ts">
import { computed, watch } from 'vue';
import { Plus, Trash2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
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
import { formatCurrency } from '@/lib/formatters';
import type { PaymentMethod } from '@/types/clients';

export type PagoMetodoLinea = {
    payment_method_id: number | null;
    monto: string;
};

const props = defineProps<{
    modelValue: PagoMetodoLinea[];
    paymentMethods: PaymentMethod[];
    expectedTotal: number | string;
    idPrefix?: string;
    errors?: Record<string, string | undefined>;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: PagoMetodoLinea[]];
}>();

const prefix = computed(() => props.idPrefix ?? 'pago');
const expected = computed(() => Number(props.expectedTotal || 0));
const lineas = computed(() =>
    props.modelValue.length > 0
        ? props.modelValue
        : [{ payment_method_id: null, monto: '' }],
);

const suma = computed(() =>
    lineas.value.reduce((acc, linea) => acc + Number(linea.monto || 0), 0),
);

const diferencia = computed(
    () => Math.round((expected.value - suma.value) * 100) / 100,
);

const idsUsados = computed(
    () =>
        new Set(
            lineas.value
                .map((linea) => linea.payment_method_id)
                .filter((id): id is number => id !== null),
        ),
);

watch(
    () => Number(props.expectedTotal || 0),
    (total) => {
        if (props.modelValue.length !== 1) {
            return;
        }

        const actual = Number(props.modelValue[0]?.monto || 0);
        const siguiente = total > 0 ? total.toFixed(2) : '';

        if (actual === Number(siguiente || 0)) {
            return;
        }

        emit('update:modelValue', [
            { ...props.modelValue[0], monto: siguiente },
        ]);
    },
);

function metodosDisponibles(index: number): PaymentMethod[] {
    const actual = lineas.value[index]?.payment_method_id;

    return props.paymentMethods.filter(
        (method) => method.id === actual || !idsUsados.value.has(method.id),
    );
}

function setLineas(next: PagoMetodoLinea[]) {
    emit('update:modelValue', next);
}

function updateLinea(index: number, patch: Partial<PagoMetodoLinea>) {
    setLineas(
        lineas.value.map((linea, i) =>
            i === index ? { ...linea, ...patch } : linea,
        ),
    );
}

function addLinea() {
    if (lineas.value.length >= 4) {
        return;
    }

    const siguiente = props.paymentMethods.find(
        (method) => !idsUsados.value.has(method.id),
    );

    if (!siguiente) {
        return;
    }

    const resto = Math.max(0, diferencia.value);

    setLineas([
        ...lineas.value,
        {
            payment_method_id: siguiente.id,
            monto: resto > 0 ? resto.toFixed(2) : '',
        },
    ]);
}

function removeLinea(index: number) {
    if (lineas.value.length <= 1) {
        return;
    }

    setLineas(lineas.value.filter((_, i) => i !== index));
}

function methodId(index: number) {
    const id = lineas.value[index]?.payment_method_id;

    return id !== null && id !== undefined ? String(id) : undefined;
}

function errorFor(index: number, field: 'payment_method_id' | 'monto'): string {
    return (
        props.errors?.[`metodos.${index}.${field}`] ??
        props.errors?.[`${prefix.value}-metodos.${index}.${field}`] ??
        ''
    );
}
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-center justify-between gap-2">
            <Label>Métodos de pago</Label>
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="
                    lineas.length >= 4 ||
                    lineas.length >= paymentMethods.length
                "
                @click="addLinea"
            >
                <Plus class="mr-1 size-4" />
                Agregar método
            </Button>
        </div>

        <div
            v-for="(linea, index) in lineas"
            :key="index"
            class="grid gap-2 sm:grid-cols-[1fr_8rem_auto]"
        >
            <div class="grid gap-1.5">
                <Select
                    :model-value="methodId(index)"
                    @update:model-value="
                        (value) =>
                            updateLinea(index, {
                                payment_method_id: value ? Number(value) : null,
                            })
                    "
                >
                    <SelectTrigger :id="`${prefix}-metodo-${index}`">
                        <SelectValue placeholder="Método" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="method in metodosDisponibles(index)"
                            :key="method.id"
                            :value="String(method.id)"
                        >
                            {{ method.nombre }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="errorFor(index, 'payment_method_id')" />
            </div>
            <div class="grid gap-1.5">
                <Input
                    :id="`${prefix}-monto-${index}`"
                    :model-value="linea.monto"
                    type="number"
                    min="0.01"
                    step="0.01"
                    placeholder="Monto"
                    @update:model-value="
                        (value) => updateLinea(index, { monto: String(value) })
                    "
                />
                <InputError :message="errorFor(index, 'monto')" />
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="shrink-0"
                :disabled="lineas.length <= 1"
                :aria-label="`Quitar método ${index + 1}`"
                @click="removeLinea(index)"
            >
                <Trash2 class="size-4" />
            </Button>
        </div>

        <p class="text-xs text-muted-foreground">
            Suma {{ formatCurrency(suma) }}
            <span v-if="expected > 0">
                de {{ formatCurrency(expected) }}
                <template v-if="Math.abs(diferencia) >= 0.01">
                    · falta {{ formatCurrency(Math.abs(diferencia)) }}
                </template>
            </span>
        </p>
        <InputError :message="errors?.metodos" />
    </div>
</template>
