<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{ events: unknown[] }>();
</script>

<template>
    <AppLayout>
        <Head title="Mock CRM" />
        <h1 class="mb-3 text-3xl font-semibold">Имитация внешней системы</h1>
        <p class="max-w-2xl text-stone-600">
            Журнал webhooks, повторная доставка и входящие отмены будут подключены после контура бронирований.
            Таблицы `outbox_events`, `inbound_events` и `webhook_endpoints` уже созданы.
        </p>
    </AppLayout>
</template>
