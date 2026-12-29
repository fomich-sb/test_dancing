<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

type Hall = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    schedules: Array<{ weekday: number; opens_at: string; closes_at: string }>;
};

defineProps<{ halls: Hall[] }>();

const createForm = useForm({
    name: '',
    description: '',
});

function scheduleLabel(hall: Hall): string {
    const first = hall.schedules[0];
    if (!first) {
        return 'Расписание не задано';
    }

    return `${first.opens_at.slice(0, 5)}–${first.closes_at.slice(0, 5)} ежедневно`;
}
</script>

<template>
    <AppLayout>
        <Head title="Залы" />
        <h1 class="mb-6 text-3xl font-semibold">Залы</h1>

        <form
            class="mb-8 grid gap-3 rounded-xl border border-stone-200 bg-white p-5 md:grid-cols-[1fr_1fr_auto]"
            @submit.prevent="createForm.post('/admin/halls', { onSuccess: () => createForm.reset() })"
        >
            <input v-model="createForm.name" class="rounded-md border border-stone-300 px-3 py-2" placeholder="Название зала" />
            <input
                v-model="createForm.description"
                class="rounded-md border border-stone-300 px-3 py-2"
                placeholder="Описание"
            />
            <button class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white" type="submit">Добавить</button>
        </form>

        <div class="space-y-3">
            <article v-for="hall in halls" :key="hall.id" class="rounded-xl border border-stone-200 bg-white p-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-medium">{{ hall.name }}</h2>
                        <p class="text-sm text-stone-500">{{ hall.description || 'Без описания' }}</p>
                    </div>
                    <span class="text-sm text-stone-600">{{ scheduleLabel(hall) }}</span>
                </div>
            </article>
        </div>
    </AppLayout>
</template>
