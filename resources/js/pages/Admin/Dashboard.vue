<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{
    tenant: { id: number; name: string; slug: string; public_url: string };
    halls: Array<{ id: number; name: string; is_active: boolean }>;
}>();
</script>

<template>
    <AppLayout>
        <Head title="Обзор" />
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold">{{ tenant.name }}</h1>
                <p class="mt-2 text-stone-600">
                    Публичная ссылка:
                    <a :href="tenant.public_url" class="underline">{{ tenant.public_url }}</a>
                </p>
            </div>
            <Link href="/admin/halls" class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white">
                Управлять залами
            </Link>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-stone-200 bg-white p-5">
                <p class="text-sm text-stone-500">Залы</p>
                <p class="mt-2 text-3xl font-semibold">{{ halls.length }}</p>
            </div>
            <div class="rounded-xl border border-stone-200 bg-white p-5">
                <p class="text-sm text-stone-500">Календарь</p>
                <p class="mt-2 text-sm text-stone-600">
                    <Link href="/admin/calendar" class="underline">Открыть день по всем залам</Link>
                </p>
            </div>
            <div class="rounded-xl border border-stone-200 bg-white p-5">
                <p class="text-sm text-stone-500">Интеграции</p>
                <p class="mt-2 text-sm text-stone-600">Таблицы outbox и inbound уже в схеме.</p>
            </div>
        </div>
    </AppLayout>
</template>
