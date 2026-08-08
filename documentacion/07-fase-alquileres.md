# Fase 7 — Alquileres

> **Orden:** Parte A → Parte B  
> **Dependencias:** Fase 2-A (caja/pagos)  
> **Criterio de salida:** reservas + cobro (engine + calendario UI).

---

## 1. Objetivo

Dominio Rentals unificado. Disponibilidad/pricing/cobro primero; calendario Vue después.

## 2. Esquema (Parte A)

`rentable_spaces`, `rentable_space_rates`, `rentals`, `rental_payments`.

---

# Parte A — Estructural

## A.1 Prompts

### Prompt 7-A-1 — Espacios, tarifas, disponibilidad, reservas

```text
Fase 7 PARTE A. Sin calendario Vue.
Spaces/rates + AvailabilityService + PricingService + CreateRentalAction.
Tests SpaceCrud/CreateRental/Availability Unit. Controllers stub.
```

### Prompt 7-A-2 — Cobro + bandeja del día + ingresos

```text
Fase 7 PARTE A cierre.
CollectRentalPaymentAction (caja), Today board query, income smoke service.
Tests CollectPayment/TodayBoard/IncomeSmoke. Sin UI Calendar.
```

## A.2 Tests A

`SpaceCrudTest`, `CreateRentalTest`, `CollectPaymentTest`, `TodayBoardTest`, `IncomeSmokeTest`, `AvailabilityServiceTest`, `PricingServiceTest`.

```bash
php artisan test --filter=Rentals
```

## A.3 Checklist A

- [x] Reservas sin solapes inválidos  
- [x] Cobro con caja  
- [x] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Prompts

### Prompt 7-B-1 — Calendario y operaciones Vue

```text
Fase 7 PARTE B. Parte A verde.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction, cards en teléfono.

Spaces UI, Calendar.vue, Reservations Create/Show, Operations/Today.vue, Income básico.
Bandejas y listados: compactos; acciones fila icono+tooltip. Calendario responsive (stack en móvil).
Sin recalcular precios en Vue. Tests Inertia alquiler.*. Responsive 375/768/1024/1280/1536px.
```

## B.2 Checklist B

- [x] Calendario usable  
- [x] Bandeja del día  
- [x] Tests UI verdes  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Referencias v1.1

- `04-recursos-plan-mejora.md` (alquileres), modelos `RentableSpace`/`Rental`
