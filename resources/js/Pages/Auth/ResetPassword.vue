<script setup>
import { useForm } from '@inertiajs/vue3';
import SeoHead from '@/Components/Seo/SeoHead.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const route = useRoute();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <SeoHead title="Reset Password" />

        <div class="mb-6 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Atur password baru</h1>
            <p class="text-sm text-zinc-500">Buat password baru untuk akun Anda.</p>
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
            />

            <TextInput
                id="password"
                v-model="form.password"
                label="Password baru"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password"
                hint="Minimal 8 karakter, kombinasi huruf dan angka."
                required
                autofocus
            />

            <TextInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Konfirmasi password baru"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password_confirmation"
                required
            />

            <PrimaryButton :loading="form.processing" class="w-full">
                Simpan password baru
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
