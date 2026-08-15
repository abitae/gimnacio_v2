export function todayIso(): string {
    const now = new Date();

    return formatIso(now);
}

export function addDaysIso(isoDate: string, days: number): string {
    const date = parseIsoDate(isoDate);
    date.setDate(date.getDate() + days);

    return formatIso(date);
}

export function addMonthsIso(isoDate: string, months: number): string {
    const date = parseIsoDate(isoDate);
    date.setMonth(date.getMonth() + months);

    return formatIso(date);
}

export function roundMoney(amount: number): number {
    return Math.round((amount + Number.EPSILON) * 100) / 100;
}

function splitEvenly(total: number, parts: number): string[] {
    const totalCents = Math.round(roundMoney(total) * 100);
    const base = Math.floor(totalCents / parts);
    const remainder = totalCents - base * parts;
    const montos: string[] = [];

    for (let i = 0; i < parts; i++) {
        const cents = base + (i === parts - 1 ? remainder : 0);
        montos.push((cents / 100).toFixed(2));
    }

    return montos;
}

export function distributeAmounts(
    total: number,
    numeroCuotas: number,
    montoInicial?: number,
): string[] {
    if (numeroCuotas < 2 || total <= 0) {
        return [];
    }

    if (!montoInicial || montoInicial <= 0) {
        return splitEvenly(total, numeroCuotas);
    }

    const inicial = roundMoney(montoInicial);

    if (inicial >= roundMoney(total)) {
        return [];
    }

    const resto = roundMoney(total - inicial);
    const restoMontos = splitEvenly(resto, numeroCuotas - 1);

    if (restoMontos.some((monto) => Number(monto) <= 0)) {
        return [];
    }

    return [inicial.toFixed(2), ...restoMontos];
}

export function installmentSchedule(
    total: number,
    numeroCuotas: number,
    fechaInicio: string,
    montoInicial?: number,
): { numero: number; monto: string; fecha_vencimiento: string }[] {
    return distributeAmounts(total, numeroCuotas, montoInicial).map(
        (monto, index) => ({
            numero: index + 1,
            monto,
            fecha_vencimiento: addMonthsIso(fechaInicio, index),
        }),
    );
}

function parseIsoDate(isoDate: string): Date {
    const [year, month, day] = isoDate.split('-').map(Number);

    return new Date(year, month - 1, day);
}

function formatIso(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}
