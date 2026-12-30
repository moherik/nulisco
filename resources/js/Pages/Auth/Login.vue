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
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <SeoHead title="Masuk" />

        <div class="mb-6 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Selamat datang kembali</h1>
            <p class="text-sm text-zinc-500">Masuk untuk melanjutkan menulis dan berdiskusi.</p>
        </div>

        <SocialButtons />

        <div class="my-5 flex items-center gap-3 text-xs uppercase tracking-wide text-zinc-400">
            <span class="h-px flex-1 bg-zinc-200" />
            atau
            <span class="h-px flex-1 bg-zinc-200" />
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <TextInput
                id="email"
                v-model="form.email"
                label="Email"
                type="email"
                autocomplete="username"
                :error="form.errors.email"
                required
                autofocus
            />

            <TextInput
                id="password"
                v-model="form.password"
                label="Password"
                type="password"
                autocomplete="current-password"
                :error="form.errors.password"
                required
            />

            <div class="flex items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-sm text-zinc-600">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-zinc-300 text-violet-600 focus:ring-violet-500"
                    />
                    Ingat saya
                </label>

                <Link
                    :href="route('password.request')"
                    class="text-sm font-medium text-violet-600 hover:text-violet-700"
                >
                    Lupa password?
                </Link>
            </div>

            <PrimaryButton :loading="form.processing" class="w-full">Masuk</PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-zinc-500">
            Belum punya akun?
            <Link
                :href="route('register')"
                class="font-semibold text-violet-600 hover:text-violet-700"
            >
                Daftar
            </Link>
        </p>
    </GuestLayout>
</template>
