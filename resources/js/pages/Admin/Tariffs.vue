<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

type Rule = {
    id: number;
    hall_id: number | null;
    hall_name: string | null;
    weekday: number | null;
    time_from: string | null;
    time_to: string | null;
    price_per_hour: number;
    priority: number;
};

defineProps<{
    halls: Array<{ id: number; name: string }>;
    rules: Rule[];
}>();

const weekdays = ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];

const form = useForm({
    hall_id: '' as string | number,
    weekday: '' as string | number,
    time_from: '',
    time_to: '',
    price_per_hour: 2000,
    priority: 0,
});

function submit() {
    form
        .transform((data) => ({
            hall_id: data.hall_id === '' ? null : data.hall_id,
            weekday: data.weekday === '' ? null : data.weekday,
            time_from: data.time_from || null,
            time_to: data.time_to || null,
            price_per_hour: data.price_per_hour,
            priority: data.priority,
        }))
        .post('/admin/tariffs', {
            onSuccess: () => form.reset('time_from', 'time_to'),
        });
}

function remove(id: number) {
    router.delete(`/admin/tariffs/${id}`);
}

function ruleLabel(rule: Rule): string {
    const parts = [
        rule.hall_name ?? 'Все залы',
        rule.weekday === null ? 'все дни' : weekdays[rule.weekday],
        rule.time_from && rule.time_to ? `${rule.time_from}–${rule.time_to}` : 'весь день',
    ];

    return parts.join(' · ');
}
</script>

<template>
    <AppLayout>
        <Head title="Тарифы" />
        <h1 class="mb-2 text-3xl font-semibold">Тарифы</h1>
        <p class="mb-6 max-w-2xl text-stone-600">
            Если бронь пересекает два окна, цена считается как сумма отрезков. Более точное правило важнее общего.
        </p>

        <form class="mb-8 grid gap-3 rounded-xl border border-stone-200 bg-white p-5 md:grid-cols-3" @submit.prevent="submit">
            <select v-model="form.hall_id" class="rounded-md border border-stone-300 px-3 py-2">
                <option value="">Все залы</option>
                <option v-for="hall in halls" :key="hall.id" :value="hall.id">{{ hall.name }}</option>
            </select>
            <select v-model="form.weekday" class="rounded-md border border-stone-300 px-3 py-2">
                <option value="">Все дни</option>
                <option v-for="(label, index) in weekdays" :key="label" :value="index">{{ label }}</option>
            </select>
            <input v-model="form.price_per_hour" type="number" min="0" class="rounded-md border border-stone-300 px-3 py-2" placeholder="₽/час" />
            <input v-model="form.time_from" type="time" class="rounded-md border border-stone-300 px-3 py-2" />
            <input v-model="form.time_to" type="time" class="rounded-md border border-stone-300 px-3 py-2" />
            <button class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white" type="submit">Добавить правило</button>
        </form>

        <div class="space-y-3">
            <article v-for="rule in rules" :key="rule.id" class="flex items-center justify-between rounded-xl border border-stone-200 bg-white p-5">
                <div>
                    <p class="font-medium">{{ rule.price_per_hour }} ₽/час</p>
                    <p class="text-sm text-stone-500">{{ ruleLabel(rule) }}</p>
                </div>
                <button class="text-sm text-red-700" type="button" @click="remove(rule.id)">Удалить</button>
            </article>
        </div>
    </AppLayout>
</template>
