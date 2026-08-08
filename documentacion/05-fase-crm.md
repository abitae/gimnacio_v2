# Fase 5 — CRM y retención

> **Orden:** Parte A → Parte B  
> **Dependencias:** Fase 1; Fase 2-A para renovaciones con cobro  
> **Criterio de salida:** embudo operable (engine + UI).

---

## 1. Objetivo

Dominio Crm con conversión lead→cliente y messaging gateway. Kanban Vue solo en Parte B.

## 2. Esquema (Parte A)

`crm_stages`, `leads`, `crm_tasks`, `crm_activities`, `deals`, `campaigns`, `campaign_targets`, `tags`/`taggables`, `loss_reasons`, `crm_messages`.

---

# Parte A — Estructural

## A.1 Prompts

### Prompt 5-A-1 — Pipeline + leads + conversión

```text
Fase 5 PARTE A. Sin kanban Vue.
Stages, leads, MoveLeadStage, ConvertLeadToClientAction.
Tests LeadPipeline + ConvertLead. Controllers stub.
```

### Prompt 5-A-2 — Tasks/deals/tags/campañas + WhatsApp gateway + retención

```text
Fase 5 PARTE A cierre.
CRUD backend tasks/deals/tags/campaigns.
MessagingGateway + Mock (+ Twilio adapter sin llamar en CI).
RetentionService + renovación via CreateEnrollmentAction.
Tests Task/Campaign/SendMessage/Retention. Sin UI CRM.
```

## A.2 Tests A

`LeadPipelineTest`, `ConvertLeadTest`, `TaskTest`, `CampaignTest`, `SendMessageTest`, `RetentionRenewalTest`, `PipelineServiceTest`.

```bash
php artisan test --filter=Crm
```

## A.3 Checklist A

- [x] Conversión y pipeline backend  
- [x] Gateway mock en CI  
- [x] Retención engine  
- [x] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Prompts

### Prompt 5-B-1 — Kanban + leads/tasks Vue

```text
Fase 5 PARTE B. Parte A verde.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction, cards en teléfono.

Pipeline.vue kanban + Leads/Tasks pages. Solo consume Actions.
Kanban: cards compactas; listados tabulares con IconAction en filas.
Tests Inertia permisos crm.*. Responsive multidevice.
```

### Prompt 5-B-2 — Campañas, mensajes, retención UI

```text
Fase 5 PARTE B cierre. Lee guia-diseno-ui.md.
Campaigns, Messages, Retention/Index Vue. Tablas compactas; acciones fila icono+tooltip.
Sin Twilio real desde UI de test. Smoke Inertia. Cards en teléfono para bandejas.
```

## B.2 Checklist B

- [x] Kanban usable  
- [x] Retención/mensajes UI  
- [x] Tests UI verdes  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Referencias v1.1

- `03-comercial-plan-mejora.md`, `ConvertLeadToClientService`
