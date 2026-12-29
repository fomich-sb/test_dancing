<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import GuestLayout from '@/layouts/GuestLayout.vue';
</script>

<template>
    <GuestLayout>
        <Head title="Аренда залов" />
        <section class="max-w-2xl">
            <p class="mb-3 text-sm font-medium uppercase tracking-wide text-stone-500">Модуль аренды</p>
            <h1 class="mb-4 text-4xl font-semibold tracking-tight">Онлайн-бронирование залов для студий</h1>
            <p class="mb-8 text-lg text-stone-600">
                Каркас мультитенантной платформы: вход по телефону, компания, залы и публичная ссылка.
                Календарь, тарифы и webhooks подключаются следующими шагами.
            </p>
            <div class="flex flex-wrap gap-3">
                <Link
                    href="/login"
                    class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800"
                >
                    Войти по телефону
                </Link>
                <span class="rounded-md border border-stone-300 px-4 py-2 text-sm text-stone-600">
                    Тестовый код: 0000
                </span>
            </div>
        </section>
    </GuestLayout>
</template>
