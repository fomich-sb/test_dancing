<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

type Booking = {
    id: number;
    tenant_name: string | null;
    hall_name: string | null;
    status: string;
    price_total: number;
    local_date: string | null;
    local_from: string | null;
    local_to: string | null;
};

defineProps<{ bookings: Booking[] }>();

function cancelBooking(id: number) {
    router.post(`/account/bookings/${id}/cancel`);
}

function statusLabel(status: string): string {
    return (
        {
            confirmed: 'Подтверждена',
            pending: 'Ожидает',
            cancelled: 'Отменена',
            completed: 'Завершена',
        }[status] ?? status
    );
}
</script>

<template>
    <AppLayout>
        <Head title="Кабинет" />
        <h1 class="mb-6 text-3xl font-semibold">Мои бронирования</h1>
        <div class="space-y-3">
            <article v-for="booking in bookings" :key="booking.id" class="rounded-xl border border-stone-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-medium">{{ booking.tenant_name }} · {{ booking.hall_name }}</h2>
                        <p class="text-sm text-stone-500">
                            {{ booking.local_date }} {{ booking.local_from }}–{{ booking.local_to }} ·
                            {{ statusLabel(booking.status) }} · {{ booking.price_total }} ₽
                        </p>
                    </div>
                    <button
                        v-if="booking.status !== 'cancelled'"
                        class="rounded-md border border-red-200 px-3 py-1 text-sm text-red-700"
                        type="button"
                        @click="cancelBooking(booking.id)"
                    >
                        Отменить
                    </button>
                </div>
            </article>
            <p v-if="bookings.length === 0" class="text-stone-500">Пока нет броней. Выберите студию по публичной ссылке.</p>
        </div>
    </AppLayout>
</template>
