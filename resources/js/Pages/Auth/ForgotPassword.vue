<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import SeoHead from '@/Components/Seo/SeoHead.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import { useRoute } from '@/Composables/useRoute';

const route = useRoute();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <SeoHead title="Lupa Password" />

        <div class="mb-6 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Lupa password?</h1>
            <p class="text-sm leading-relaxed text-zinc-500">
                Masukkan email terdaftar dan kami akan mengirimkan link untuk mengatur ulang password.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <TextInput
                id="email"
                v-model="form.email"
                label="Email"
                type="email"
                autocomplete="email"
                :error="form.errors.email"
                required
                autofocus
            />

            <PrimaryButton :loading="form.processing" class="w-full">
                Kirim link reset password
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-zinc-500">
            Ingat password Anda?
            <Link
                :href="route('login')"
                class="font-semibold text-violet-600 hover:text-violet-700"
            >
                Kembali ke halaman masuk
            </Link>
        </p>
    </GuestLayout>
</template>
