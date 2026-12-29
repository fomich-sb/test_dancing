<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import GuestLayout from '@/layouts/GuestLayout.vue';

defineProps<{
    otpHint: string;
}>();

const page = usePage();
const status = computed(() => page.props.flash?.status);

const otpForm = useForm({
    phone: '',
});

const verifyForm = useForm({
    phone: '',
    code: '',
});

function requestCode() {
    otpForm.post('/login/otp', {
        preserveScroll: true,
        onSuccess: () => {
            verifyForm.phone = otpForm.phone;
        },
    });
}

function verify() {
    verifyForm.phone = verifyForm.phone || otpForm.phone;
    verifyForm.post('/login/verify');
}
</script>

<template>
    <GuestLayout>
        <Head title="Вход" />
        <div class="mx-auto max-w-md rounded-xl border border-stone-200 bg-white p-6">
            <h1 class="mb-2 text-2xl font-semibold">Вход по телефону</h1>
            <p class="mb-6 text-sm text-stone-600">Для прототипа код подтверждения всегда {{ otpHint }}.</p>

            <p v-if="status" class="mb-4 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                {{ status }}
            </p>

            <form class="space-y-4" @submit.prevent="requestCode">
                <label class="block text-sm font-medium">
                    Телефон
                    <input
                        v-model="otpForm.phone"
                        type="tel"
                        class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2"
                        placeholder="+7 999 123-45-67"
                    />
                </label>
                <p v-if="otpForm.errors.phone" class="text-sm text-red-600">{{ otpForm.errors.phone }}</p>
                <button
                    type="submit"
                    class="w-full rounded-md border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50"
                    :disabled="otpForm.processing"
                >
                    Получить код
                </button>
            </form>

            <form class="mt-6 space-y-4" @submit.prevent="verify">
                <label class="block text-sm font-medium">
                    Код из SMS
                    <input
                        v-model="verifyForm.code"
                        type="text"
                        inputmode="numeric"
                        class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2"
                        placeholder="0000"
                    />
                </label>
                <p v-if="verifyForm.errors.code" class="text-sm text-red-600">{{ verifyForm.errors.code }}</p>
                <button
                    type="submit"
                    class="w-full rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800"
                    :disabled="verifyForm.processing"
                >
                    Войти
                </button>
            </form>
        </div>
    </GuestLayout>
</template>
