<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash || {});

const nav = [
    { href: '/admin/plans', label: 'Products & plans' },
    { href: '/admin/services', label: 'Services' },
    { href: '/admin/branches', label: 'Branches' },
    { href: '/admin/promotions', label: 'Promos' },
    { href: '/admin/inquiries', label: 'Inquiries' },
    { href: '/admin/settings', label: 'Settings' },
];
const isActive = (href) => page.url.startsWith(href);
</script>

<template>
    <div class="flex min-h-screen flex-wrap">
        <aside class="flex w-full flex-col gap-1 border-b border-navy-700 bg-navy-900 p-5 md:w-60 md:border-r md:border-b-0">
            <div class="flex items-center gap-2.5">
                <img src="/images/logo-mark.png" alt="" width="54" height="35" class="h-12 w-auto rounded-lg" />
                <span class="font-display text-lg font-bold text-white">Admin</span>
            </div>
            <div class="mb-4 truncate text-sm text-mute">{{ user?.name }}</div>
            <nav class="flex flex-wrap gap-1 md:flex-col">
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    class="rounded-lg px-3.5 py-2.5 font-semibold transition"
                    :class="isActive(item.href) ? 'bg-navy-700 text-white' : 'text-mute hover:text-white'"
                >
                    {{ item.label }}
                </Link>
            </nav>
            <div class="my-3 h-px bg-navy-700"></div>
            <a href="/" target="_blank" class="rounded-lg px-3.5 py-2.5 text-soft hover:text-white">View website ↗</a>
            <Link href="/logout" method="post" as="button" class="rounded-lg px-3.5 py-2.5 text-left text-mute hover:text-white">Sign out</Link>
        </aside>

        <main class="flex min-w-0 flex-1 flex-col gap-6 p-6 md:p-9">
            <p v-if="flash.success" class="rounded-lg bg-emerald-950 px-4 py-3 text-emerald-300" role="status">{{ flash.success }}</p>
            <p v-if="flash.error" class="rounded-lg bg-red-950 px-4 py-3 text-red-300" role="alert">{{ flash.error }}</p>
            <slot />
        </main>
    </div>
</template>
