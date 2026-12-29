<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';

type Hall = { id: number; name: string; is_active: boolean };
type Booking = {
    id: number;
    hall_id: number;
    hall_name: string | null;
    customer_phone: string | null;
    status: string;
    price_total: number;
    local_from: string | null;
    local_to: string | null;
    starts_at: string | null;
    ends_at: string | null;
};

const props = defineProps<{
    date: string;
    halls: Hall[];
    bookings: Booking[];
    slotMinutes: number;
}>();

const page = usePage();
const selectedDate = ref(props.date);
const createForm = useForm({
    hall_id: props.halls[0]?.id ?? 0,
    date: props.date,
    time_from: '10:00',
    duration_minutes: 60,
    customer_phone: '',
});
const moveForm = useForm({
    starts_at: '',
    ends_at: '',
});
const movingId = ref<number | null>(null);

const activeBookings = computed(() => props.bookings.filter((booking) => booking.status !== 'cancelled'));

function changeDate() {
    router.get('/admin/calendar', { date: selectedDate.value }, { preserveState: true });
}

function toIso(date: string, time: string): string {
    return `${date}T${time}:00+03:00`;
}

function addMinutes(time: string, minutes: number): string {
    const [hours, mins] = time.split(':').map(Number);
    const total = hours * 60 + mins + minutes;
    const nextHours = String(Math.floor(total / 60)).padStart(2, '0');
    const nextMins = String(total % 60).padStart(2, '0');
    return `${nextHours}:${nextMins}`;
}

function createBooking() {
    const starts = toIso(createForm.date, createForm.time_from);
    const ends = toIso(createForm.date, addMinutes(createForm.time_from, createForm.duration_minutes));

    createForm
        .transform(() => ({
            hall_id: createForm.hall_id,
            starts_at: starts,
            ends_at: ends,
            customer_phone: createForm.customer_phone,
        }))
        .post('/admin/bookings', {
            preserveScroll: true,
            onSuccess: () => createForm.reset('customer_phone'),
        });
}

function startMove(booking: Booking) {
    movingId.value = booking.id;
    moveForm.starts_at = `${props.date}T${booking.local_from ?? '10:00'}`;
    moveForm.ends_at = `${props.date}T${booking.local_to ?? '11:00'}`;
}

function submitMove() {
    if (!movingId.value) {
        return;
    }

    moveForm
        .transform((data) => ({
            starts_at: `${data.starts_at.length === 16 ? `${data.starts_at}:00` : data.starts_at}+03:00`,
            ends_at: `${data.ends_at.length === 16 ? `${data.ends_at}:00` : data.ends_at}+03:00`,
        }))
        .put(`/admin/bookings/${movingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                movingId.value = null;
            },
        });
}

function cancelBooking(id: number) {
    router.post(`/admin/bookings/${id}/cancel`);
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
        <Head title="Календарь" />
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold">Календарь броней</h1>
                <p class="mt-2 text-stone-600">День по всем залам. Перенос на занятое время отклоняется.</p>
            </div>
            <label class="text-sm">
                Дата
                <input
                    v-model="selectedDate"
                    type="date"
                    class="mt-1 block rounded-md border border-stone-300 px-3 py-2"
                    @change="changeDate"
                />
            </label>
        </div>

        <form class="mb-8 grid gap-3 rounded-xl border border-stone-200 bg-white p-5 md:grid-cols-5" @submit.prevent="createBooking">
            <select v-model="createForm.hall_id" class="rounded-md border border-stone-300 px-3 py-2">
                <option v-for="hall in halls" :key="hall.id" :value="hall.id">{{ hall.name }}</option>
            </select>
            <input v-model="createForm.date" type="date" class="rounded-md border border-stone-300 px-3 py-2" />
            <input v-model="createForm.time_from" type="time" step="1800" class="rounded-md border border-stone-300 px-3 py-2" />
            <select v-model="createForm.duration_minutes" class="rounded-md border border-stone-300 px-3 py-2">
                <option :value="60">1 час</option>
                <option :value="90">1,5 часа</option>
                <option :value="120">2 часа</option>
                <option :value="180">3 часа</option>
            </select>
            <input
                v-model="createForm.customer_phone"
                class="rounded-md border border-stone-300 px-3 py-2"
                placeholder="Телефон клиента"
            />
            <p v-if="createForm.errors.starts_at" class="text-sm text-red-600 md:col-span-5">{{ createForm.errors.starts_at }}</p>
            <p v-if="page.props.errors?.starts_at" class="text-sm text-red-600 md:col-span-5">{{ page.props.errors.starts_at }}</p>
            <button class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white md:col-span-5" type="submit">
                Создать бронь
            </button>
        </form>

        <div class="space-y-3">
            <article v-for="booking in bookings" :key="booking.id" class="rounded-xl border border-stone-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-medium">{{ booking.hall_name }} · {{ booking.local_from }}–{{ booking.local_to }}</h2>
                        <p class="text-sm text-stone-500">
                            {{ booking.customer_phone || 'Без телефона' }} · {{ statusLabel(booking.status) }} ·
                            {{ booking.price_total }} ₽
                        </p>
                    </div>
                    <div v-if="booking.status !== 'cancelled'" class="flex gap-2">
                        <button class="rounded-md border border-stone-300 px-3 py-1 text-sm" type="button" @click="startMove(booking)">
                            Перенести
                        </button>
                        <button class="rounded-md border border-red-200 px-3 py-1 text-sm text-red-700" type="button" @click="cancelBooking(booking.id)">
                            Отменить
                        </button>
                    </div>
                </div>
                <form v-if="movingId === booking.id" class="mt-4 grid gap-3 md:grid-cols-[1fr_1fr_auto]" @submit.prevent="submitMove">
                    <input v-model="moveForm.starts_at" type="datetime-local" class="rounded-md border border-stone-300 px-3 py-2" />
                    <input v-model="moveForm.ends_at" type="datetime-local" class="rounded-md border border-stone-300 px-3 py-2" />
                    <button class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white" type="submit">Сохранить</button>
                    <p v-if="moveForm.errors.starts_at" class="text-sm text-red-600 md:col-span-3">{{ moveForm.errors.starts_at }}</p>
                </form>
            </article>
            <p v-if="activeBookings.length === 0" class="text-stone-500">На этот день активных броней нет.</p>
        </div>
    </AppLayout>
</template>
