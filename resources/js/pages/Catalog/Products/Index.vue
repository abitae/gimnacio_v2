<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Package, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { cn } from '@/lib/utils';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency } from '@/lib/formatters';
import type { Paginated } from '@/types/clients';

type CategoriaOption = {
    id: number;
    nombre: string;
};

type Producto = {
    id: number;
    codigo: string;
    nombre: string;
    categoria_id: number | null;
    precio_venta: string;
    stock_actual: number;
    stock_minimo: number;
    estado: 'activo' | 'inactivo';
    imagen_url?: string | null;
    categoria?: { id: number; nombre: string } | null;
};

type ProductoFormShape = {
    codigo: string;
    nombre: string;
    categoria_id: number | null;
    precio_venta: string;
    stock_actual: number;
    stock_minimo: number;
    estado: 'activo' | 'inactivo';
    imagen: File | null;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Productos', href: '/catalogo/productos' },
        ],
    },
});

defineProps<{
    productos: Paginated<Producto>;
    categorias: CategoriaOption[];
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const stockOpen = ref(false);
const editingProducto = ref<Producto | null>(null);
const stockProducto = ref<Producto | null>(null);

function emptyProductoForm(): ProductoFormShape {
    return {
        codigo: '',
        nombre: '',
        categoria_id: null,
        precio_venta: '',
        stock_actual: 0,
        stock_minimo: 0,
        estado: 'activo',
        imagen: null,
    };
}

function productoToForm(producto: Producto): ProductoFormShape {
    return {
        codigo: producto.codigo,
        nombre: producto.nombre,
        categoria_id: producto.categoria_id,
        precio_venta: producto.precio_venta,
        stock_actual: producto.stock_actual,
        stock_minimo: producto.stock_minimo,
        estado: producto.estado,
        imagen: null,
    };
}

const createForm = useForm(emptyProductoForm());
const editForm = useForm(emptyProductoForm());
const stockForm = useForm({
    stock_nuevo: 0,
    motivo: '',
});
const createPreview = ref<string | null>(null);
const editPreview = ref<string | null>(null);

const fileInputClass = cn(
    'file:text-foreground placeholder:text-muted-foreground dark:bg-input/30 border-input h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none',
    'file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium',
    'focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
);

function revokePreview(url: string | null) {
    if (url) {
        URL.revokeObjectURL(url);
    }
}

function onCreateImagen(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    createForm.imagen = file;
    revokePreview(createPreview.value);
    createPreview.value = file ? URL.createObjectURL(file) : null;
}

function onEditImagen(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    editForm.imagen = file;
    revokePreview(editPreview.value);
    editPreview.value = file ? URL.createObjectURL(file) : null;
}

function openCreate() {
    createForm.defaults(emptyProductoForm()).reset();
    createForm.clearErrors();
    revokePreview(createPreview.value);
    createPreview.value = null;
    createOpen.value = true;
}

function openEdit(producto: Producto) {
    editingProducto.value = producto;
    editForm.defaults(productoToForm(producto)).reset();
    editForm.clearErrors();
    revokePreview(editPreview.value);
    editPreview.value = null;
    editOpen.value = true;
}

function openStockAdjust(producto: Producto) {
    stockProducto.value = producto;
    stockForm
        .defaults({ stock_nuevo: producto.stock_actual, motivo: '' })
        .reset();
    stockForm.clearErrors();
    stockOpen.value = true;
}

function submitCreate() {
    createForm.post('/catalogo/productos', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            createOpen.value = false;
            revokePreview(createPreview.value);
            createPreview.value = null;
        },
    });
}

function submitEdit() {
    if (!editingProducto.value) {
        return;
    }

    editForm.put(`/catalogo/productos/${editingProducto.value.id}`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            editOpen.value = false;
            revokePreview(editPreview.value);
            editPreview.value = null;
        },
    });
}

function submitStockAdjust() {
    if (!stockProducto.value) {
        return;
    }

    stockForm.post(`/catalogo/productos/${stockProducto.value.id}/stock`, {
        preserveScroll: true,
        onSuccess: () => {
            stockOpen.value = false;
        },
    });
}

function destroyProducto() {
    if (!editingProducto.value) {
        return;
    }

    if (!confirm('¿Eliminar este producto?')) {
        return;
    }

    router.delete(`/catalogo/productos/${editingProducto.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Productos" />

    <PageContent>
        <PageHeader
            title="Productos"
            description="Inventario vendible en punto de venta y cafetín."
        >
            <Button size="sm" @click="openCreate">Nuevo producto</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="producto in productos.data"
                        :key="producto.id"
                    >
                        <template #title>
                            <div class="flex min-w-0 items-center gap-2">
                                <img
                                    v-if="producto.imagen_url"
                                    :src="producto.imagen_url"
                                    :alt="producto.nombre"
                                    class="size-8 shrink-0 rounded object-cover"
                                />
                                <div
                                    v-else
                                    class="bg-muted text-muted-foreground flex size-8 shrink-0 items-center justify-center rounded"
                                >
                                    <Package class="size-3.5" />
                                </div>
                                <p class="truncate text-sm font-medium">
                                    {{ producto.nombre }}
                                </p>
                            </div>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ producto.codigo }} · Stock {{ producto.stock_actual }}
                                · {{ formatCurrency(producto.precio_venta) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="producto.estado === 'activo' ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ producto.estado }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Package"
                                label="Ajustar stock"
                                @click="openStockAdjust(producto)"
                            />
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(producto)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="productos.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay productos registrados.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-14">Foto</TableHead>
                            <TableHead>Código</TableHead>
                            <TableHead>Nombre</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Categoría
                            </TableHead>
                            <TableHead>Stock</TableHead>
                            <TableHead>Precio</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="productos.data.length === 0">
                            <TableCell
                                colspan="8"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay productos registrados.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="producto in productos.data"
                            :key="producto.id"
                        >
                            <TableCell>
                                <img
                                    v-if="producto.imagen_url"
                                    :src="producto.imagen_url"
                                    :alt="producto.nombre"
                                    class="size-10 rounded object-cover"
                                />
                                <div
                                    v-else
                                    class="bg-muted text-muted-foreground flex size-10 items-center justify-center rounded"
                                >
                                    <Package class="size-4" />
                                </div>
                            </TableCell>
                            <TableCell class="font-mono text-xs">
                                {{ producto.codigo }}
                            </TableCell>
                            <TableCell>{{ producto.nombre }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ producto.categoria?.nombre ?? '—' }}
                            </TableCell>
                            <TableCell>{{ producto.stock_actual }}</TableCell>
                            <TableCell>
                                {{ formatCurrency(producto.precio_venta) }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="producto.estado === 'activo' ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ producto.estado }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Package"
                                        label="Ajustar stock"
                                        @click="openStockAdjust(producto)"
                                    />
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(producto)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="productos" />
            </CardContent>
        </Card>
    </PageContent>

    <FormModal
        v-if="createOpen"
        v-model:open="createOpen"
        title="Nuevo producto"
        submit-label="Guardar producto"
        :submitting="createForm.processing"
        @submit="submitCreate"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="create-codigo">Código</Label>
                <Input id="create-codigo" v-model="createForm.codigo" required />
                <InputError :message="createForm.errors.codigo" />
            </div>
            <div class="grid gap-2">
                <Label for="create-nombre">Nombre</Label>
                <Input id="create-nombre" v-model="createForm.nombre" required />
                <InputError :message="createForm.errors.nombre" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="create-categoria">Categoría</Label>
                <select
                    id="create-categoria"
                    v-model="createForm.categoria_id"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option :value="null">Sin categoría</option>
                    <option
                        v-for="categoria in categorias"
                        :key="categoria.id"
                        :value="categoria.id"
                    >
                        {{ categoria.nombre }}
                    </option>
                </select>
                <InputError :message="createForm.errors.categoria_id" />
            </div>
            <div class="grid gap-2">
                <Label for="create-precio">Precio venta</Label>
                <Input
                    id="create-precio"
                    v-model="createForm.precio_venta"
                    type="number"
                    min="0"
                    step="0.01"
                    required
                />
                <InputError :message="createForm.errors.precio_venta" />
            </div>
            <div class="grid gap-2">
                <Label for="create-stock">Stock inicial</Label>
                <Input
                    id="create-stock"
                    v-model.number="createForm.stock_actual"
                    type="number"
                    min="0"
                />
                <InputError :message="createForm.errors.stock_actual" />
            </div>
            <div class="grid gap-2">
                <Label for="create-stock-min">Stock mínimo</Label>
                <Input
                    id="create-stock-min"
                    v-model.number="createForm.stock_minimo"
                    type="number"
                    min="0"
                />
                <InputError :message="createForm.errors.stock_minimo" />
            </div>
            <div class="grid gap-2">
                <Label for="create-estado">Estado</Label>
                <select
                    id="create-estado"
                    v-model="createForm.estado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <InputError :message="createForm.errors.estado" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="create-imagen">Imagen</Label>
                <input
                    id="create-imagen"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    :class="fileInputClass"
                    @change="onCreateImagen"
                />
                <p class="text-muted-foreground text-xs">
                    JPEG, PNG o WEBP. Máximo 2 MB.
                </p>
                <InputError :message="createForm.errors.imagen" />
                <img
                    v-if="createPreview"
                    :src="createPreview"
                    alt="Vista previa"
                    class="h-28 w-28 rounded-md object-cover"
                />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="editOpen"
        v-model:open="editOpen"
        title="Editar producto"
        :description="editingProducto?.nombre"
        submit-label="Guardar cambios"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="edit-codigo">Código</Label>
                <Input id="edit-codigo" v-model="editForm.codigo" required />
                <InputError :message="editForm.errors.codigo" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-nombre">Nombre</Label>
                <Input id="edit-nombre" v-model="editForm.nombre" required />
                <InputError :message="editForm.errors.nombre" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="edit-categoria">Categoría</Label>
                <select
                    id="edit-categoria"
                    v-model="editForm.categoria_id"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option :value="null">Sin categoría</option>
                    <option
                        v-for="categoria in categorias"
                        :key="categoria.id"
                        :value="categoria.id"
                    >
                        {{ categoria.nombre }}
                    </option>
                </select>
                <InputError :message="editForm.errors.categoria_id" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-precio">Precio venta</Label>
                <Input
                    id="edit-precio"
                    v-model="editForm.precio_venta"
                    type="number"
                    min="0"
                    step="0.01"
                    required
                />
                <InputError :message="editForm.errors.precio_venta" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-stock-min">Stock mínimo</Label>
                <Input
                    id="edit-stock-min"
                    v-model.number="editForm.stock_minimo"
                    type="number"
                    min="0"
                />
                <InputError :message="editForm.errors.stock_minimo" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="edit-estado">Estado</Label>
                <select
                    id="edit-estado"
                    v-model="editForm.estado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <InputError :message="editForm.errors.estado" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="edit-imagen">Imagen</Label>
                <input
                    id="edit-imagen"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    :class="fileInputClass"
                    @change="onEditImagen"
                />
                <p class="text-muted-foreground text-xs">
                    Deja vacío para conservar la imagen actual.
                </p>
                <InputError :message="editForm.errors.imagen" />
                <img
                    v-if="editPreview || editingProducto?.imagen_url"
                    :src="editPreview ?? editingProducto?.imagen_url ?? ''"
                    alt="Vista previa"
                    class="h-28 w-28 rounded-md object-cover"
                />
            </div>
        </div>
        <template #footer-extra>
            <Button
                type="button"
                variant="destructive"
                class="w-full sm:w-auto"
                @click="destroyProducto"
            >
                <Trash2 class="mr-2 size-4" />
                Eliminar
            </Button>
        </template>
    </FormModal>

    <FormModal
        v-if="stockOpen"
        v-model:open="stockOpen"
        title="Ajustar stock"
        :description="stockProducto?.nombre"
        submit-label="Aplicar ajuste"
        :submitting="stockForm.processing"
        @submit="submitStockAdjust"
    >
        <div class="grid gap-4">
            <p v-if="stockProducto" class="rounded-md bg-muted/50 p-3 text-sm">
                Stock actual:
                <strong>{{ stockProducto.stock_actual }}</strong>
            </p>
            <div class="grid gap-2">
                <Label for="stock-nuevo">Stock nuevo</Label>
                <Input
                    id="stock-nuevo"
                    v-model.number="stockForm.stock_nuevo"
                    type="number"
                    min="0"
                    required
                />
                <InputError :message="stockForm.errors.stock_nuevo" />
            </div>
            <div class="grid gap-2">
                <Label for="stock-motivo">Motivo</Label>
                <textarea
                    id="stock-motivo"
                    v-model="stockForm.motivo"
                    rows="2"
                    class="flex min-h-[60px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                />
                <InputError :message="stockForm.errors.motivo" />
            </div>
        </div>
    </FormModal>
</template>
