<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const tenant = computed(() => page.props.tenant);
const flash = computed(() => page.props.flash?.status);
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                <div class="flex items-center gap-6">
                    <Link :href="tenant ? '/admin' : '/'" class="text-lg font-semibold tracking-tight">Dancing</Link>
                    <nav class="hidden items-center gap-4 text-sm text-stone-600 md:flex">
                        <template v-if="tenant">
                            <Link href="/admin" class="hover:text-stone-900">Обзор</Link>
                            <Link href="/admin/halls" class="hover:text-stone-900">Залы</Link>
                            <Link href="/admin/calendar" class="hover:text-stone-900">Календарь</Link>
                            <Link href="/admin/tariffs" class="hover:text-stone-900">Тарифы</Link>
                            <Link href="/admin/integrations" class="hover:text-stone-900">Интеграции</Link>
                        </template>
                        <Link href="/account" class="hover:text-stone-900">Кабинет</Link>
                    </nav>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <span v-if="tenant" class="hidden text-stone-500 sm:inline">{{ tenant.name }}</span>
                    <span v-if="user" class="text-stone-500">{{ user.phone }}</span>
                    <Link href="/logout" method="post" as="button" class="text-stone-700 hover:text-stone-900">
                        Выйти
                    </Link>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-6xl px-4 py-8">
            <p v-if="flash" class="mb-4 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ flash }}</p>
            <slot />
        </main>
    </div>
</template>
