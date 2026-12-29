<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/layouts/GuestLayout.vue';

const props = defineProps<{
    step: 'business' | 'hall';
    tenant: { id: number; name: string; slug: string } | null;
}>();

const businessForm = useForm({ name: '' });
const hallForm = useForm({ name: '' });
</script>

<template>
    <GuestLayout>
        <Head title="Настройка" />
        <div class="mx-auto max-w-md rounded-xl border border-stone-200 bg-white p-6">
            <p class="mb-2 text-sm text-stone-500">Шаг {{ step === 'business' ? '1' : '2' }} из 2</p>

            <form v-if="step === 'business'" class="space-y-4" @submit.prevent="businessForm.post('/onboarding/business')">
                <h1 class="text-2xl font-semibold">Создайте компанию</h1>
                <p class="text-sm text-stone-600">Название студии появится в публичной ссылке для клиентов.</p>
                <input
                    v-model="businessForm.name"
                    class="w-full rounded-md border border-stone-300 px-3 py-2"
                    placeholder="Например, Север Dance"
                />
                <p v-if="businessForm.errors.name" class="text-sm text-red-600">{{ businessForm.errors.name }}</p>
                <button class="w-full rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white" type="submit">
                    Продолжить
                </button>
            </form>

            <form v-else class="space-y-4" @submit.prevent="hallForm.post('/onboarding/hall')">
                <h1 class="text-2xl font-semibold">Добавьте первый зал</h1>
                <p class="text-sm text-stone-600">
                    Компания «{{ tenant?.name }}». По умолчанию зал будет доступен ежедневно с 10:00 до 22:00.
                </p>
                <input
                    v-model="hallForm.name"
                    class="w-full rounded-md border border-stone-300 px-3 py-2"
                    placeholder="Зал 1"
                />
                <p v-if="hallForm.errors.name" class="text-sm text-red-600">{{ hallForm.errors.name }}</p>
                <button class="w-full rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white" type="submit">
                    Открыть админку
                </button>
            </form>
        </div>
    </GuestLayout>
</template>
