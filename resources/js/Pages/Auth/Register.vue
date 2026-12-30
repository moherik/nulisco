<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import SeoHead from '@/Components/Seo/SeoHead.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import SocialButtons from '@/Components/Auth/SocialButtons.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import { useRoute } from '@/Composables/useRoute';

const route = useRoute();

const form = useForm({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <SeoHead title="Daftar" />

        <div class="mb-6 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Buat akun baru</h1>
            <p class="text-sm text-zinc-500">Mulai menulis, berbagi cerita, dan terhubung dengan pembaca.</p>
        </div>

        <SocialButtons />

        <div class="my-5 flex items-center gap-3 text-xs uppercase tracking-wide text-zinc-400">
            <span class="h-px flex-1 bg-zinc-200" />
            atau
            <span class="h-px flex-1 bg-zinc-200" />
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <TextInput
                id="name"
                v-model="form.name"
                label="Nama"
                autocomplete="name"
                :error="form.errors.name"
                required
                autofocus
            />

            <TextInput
                id="username"
                v-model="form.username"
                label="Username"
                autocomplete="username"
                :error="form.errors.username"
                hint="Huruf kecil, angka, dan garis bawah. 3-20 karakter."
                required
            />

            <TextInput
                id="email"
                v-model="form.email"
                label="Email"
                type="email"
                autocomplete="email"
                :error="form.errors.email"
                required
            />

            <TextInput
                id="password"
                v-model="form.password"
                label="Password"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password"
                hint="Minimal 8 karakter, kombinasi huruf dan angka."
                required
            />

            <TextInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Konfirmasi password"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password_confirmation"
                required
            />

            <PrimaryButton :loading="form.processing" class="w-full">Daftar</PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-zinc-500">
            Sudah punya akun?
            <Link
                :href="route('login')"
                class="font-semibold text-violet-600 hover:text-violet-700"
            >
                Masuk
            </Link>
        </p>
    </GuestLayout>
</template>
