export type PosProducto = {
    id: number;
    codigo: string;
    nombre: string;
    precio_venta: string;
    stock_actual: number;
    imagen_url?: string | null;
};

export type PosServicio = {
    id: number;
    codigo: string;
    nombre: string;
    precio: string;
};

export type PosCatalogItem = PosProducto | PosServicio;

export type PosCartLine = {
    tipo: 'producto' | 'servicio';
    id: number;
    nombre: string;
    precio: number;
    cantidad: number;
    imagen_url?: string | null;
    stock_actual?: number;
};

export type PosPaymentMethod = {
    id: number;
    nombre: string;
    codigo?: string;
};

export type PosTotals = {
    subtotal?: number;
    descuento_manual?: number;
    monto_descuento_cupon?: number;
    igv?: number;
    total?: number;
};

export type PosCuponAplicado = {
    codigo: string;
    monto: number;
};

export type PosClienteResult = {
    id: number;
    codigo_cliente: number;
    nombre_completo: string;
    numero_documento: string;
    deuda_total: string;
};

export type PosEmpleadoResult = {
    id: number;
    nombre_completo: string;
    documento_numero: string;
    cargo: string | null;
};

export type PosBuyerTab = 'cliente' | 'empleado' | 'sin_cliente';
