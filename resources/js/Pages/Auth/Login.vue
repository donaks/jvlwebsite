<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '', remember: false });

function submit() {
    form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Admin sign in" />
    <main class="flex min-h-screen items-center justify-center p-6">
        <form class="card flex w-full max-w-sm flex-col gap-5 p-8" @submit.prevent="submit">
            <img src="/images/logo.png" alt="JVL Star Internet and Cable TV" width="160" height="147" class="mx-auto h-40 w-auto rounded-2xl" />
            <div>
                <h1 class="text-3xl font-bold text-white">Admin sign in</h1>
                <p class="mt-1 text-sm text-mute">JVL Star Cable TV · products &amp; services</p>
            </div>
            <label class="field">Email
                <input v-model="form.email" type="email" class="input" autocomplete="username" required autofocus />
                <span v-if="form.errors.email" class="text-red-300">{{ form.errors.email }}</span>
            </label>
            <label class="field">Password
                <input v-model="form.password" type="password" class="input" autocomplete="current-password" required />
                <span v-if="form.errors.password" class="text-red-300">{{ form.errors.password }}</span>
            </label>
            <label class="flex items-center gap-2.5 text-sm text-soft">
                <input v-model="form.remember" type="checkbox" class="h-4 w-4 accent-gold" />
                Keep me signed in
            </label>
            <button type="submit" class="btn-gold" :disabled="form.processing">Sign in</button>
            <Link href="/" class="text-center text-sm text-mute hover:text-white">← Back to website</Link>
        </form>
    </main>
</template>
