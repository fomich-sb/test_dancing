<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
                <Link href="/" class="text-lg font-semibold tracking-tight">Dancing</Link>
                <div class="flex items-center gap-4 text-sm">
                    <Link v-if="user" href="/account" class="text-stone-600 hover:text-stone-900">Кабинет</Link>
                    <Link v-if="user" href="/logout" method="post" as="button" class="text-stone-600 hover:text-stone-900">
                        Выйти
                    </Link>
                    <Link v-else href="/login" class="text-stone-600 hover:text-stone-900">Войти</Link>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-5xl px-4 py-10">
            <slot />
        </main>
    </div>
</template>
