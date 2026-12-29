<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import GuestLayout from '@/layouts/GuestLayout.vue';

type Slot = {
    starts_at: string;
    ends_at: string;
    local_from: string;
    local_to: string;
    available: boolean;
    price: number | null;
};

const props = defineProps<{
    tenant: { name: string; slug: string };
    halls: Array<{ id: number; name: string; description: string | null }>;
    filters: { hall_id: number | null; date: string; duration_minutes: number };
    slots: Slot[];
    authenticated: boolean;
}>();

const hallId = ref(props.filters.hall_id);
const date = ref(props.filters.date);
const duration = ref(props.filters.duration_minutes);
const selected = ref<Slot | null>(null);

const bookingForm = useForm({
    hall_id: props.filters.hall_id,
    starts_at: '',
    ends_at: '',
});

const selectedHall = computed(() => props.halls.find((hall) => hall.id === hallId.value));

function reload() {
    selected.value = null;
    router.get(`/b/${props.tenant.slug}`, {
        hall_id: hallId.value,
        date: date.value,
        duration_minutes: duration.value,
    });
}

function choose(slot: Slot) {
    if (!slot.available) {
        return;
    }

    selected.value = slot;
}

function book() {
    if (!selected.value) {
        return;
    }

    if (!props.authenticated) {
        router.visit('/login');
        return;
    }

    bookingForm.hall_id = hallId.value;
    bookingForm.starts_at = selected.value.starts_at;
    bookingForm.ends_at = selected.value.ends_at;
    bookingForm.post(`/b/${props.tenant.slug}/bookings`);
}
</script>

<template>
    <GuestLayout>
        <Head :title="tenant.name" />
        <h1 class="mb-2 text-3xl font-semibold">{{ tenant.name }}</h1>
        <p class="mb-8 text-stone-600">Выберите зал, дату и свободный слот. Цена считается сразу, включая стык тарифов.</p>

        <div class="mb-6 grid gap-3 md:grid-cols-3">
            <select v-model="hallId" class="rounded-md border border-stone-300 px-3 py-2" @change="reload">
                <option v-for="hall in halls" :key="hall.id" :value="hall.id">{{ hall.name }}</option>
            </select>
            <input v-model="date" type="date" class="rounded-md border border-stone-300 px-3 py-2" @change="reload" />
            <select v-model="duration" class="rounded-md border border-stone-300 px-3 py-2" @change="reload">
                <option :value="60">1 час</option>
                <option :value="90">1,5 часа</option>
                <option :value="120">2 часа</option>
                <option :value="180">3 часа</option>
            </select>
        </div>

        <p v-if="selectedHall" class="mb-4 text-sm text-stone-500">{{ selectedHall.description || selectedHall.name }}</p>

        <div class="grid gap-2 sm:grid-cols-3 md:grid-cols-4">
            <button
                v-for="slot in slots"
                :key="slot.starts_at"
                type="button"
                class="rounded-lg border px-3 py-3 text-left text-sm"
                :class="
                    !slot.available
                        ? 'cursor-not-allowed border-stone-200 bg-stone-100 text-stone-400'
                        : selected?.starts_at === slot.starts_at
                          ? 'border-stone-900 bg-stone-900 text-white'
                          : 'border-stone-300 bg-white hover:border-stone-500'
                "
                :disabled="!slot.available"
                @click="choose(slot)"
            >
                <span class="block font-medium">{{ slot.local_from }}–{{ slot.local_to }}</span>
                <span class="block">{{ slot.available ? `${slot.price} ₽` : 'Занято' }}</span>
            </button>
        </div>

        <div v-if="selected" class="mt-6 rounded-xl border border-stone-200 bg-white p-5">
            <p class="mb-3">
                {{ selected.local_from }}–{{ selected.local_to }} · {{ selected.price }} ₽
            </p>
            <p v-if="bookingForm.errors.starts_at" class="mb-3 text-sm text-red-600">{{ bookingForm.errors.starts_at }}</p>
            <button class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white" type="button" @click="book">
                {{ authenticated ? 'Подтвердить бронь' : 'Войти и забронировать' }}
            </button>
        </div>

        <p class="mt-8 text-sm text-stone-500">
            Уже бронировали?
            <Link href="/account" class="underline">Откройте кабинет</Link>
        </p>
    </GuestLayout>
</template>
