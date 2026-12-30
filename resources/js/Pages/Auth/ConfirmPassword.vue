<script setup>
import { useForm } from '@inertiajs/vue3';
import SeoHead from '@/Components/Seo/SeoHead.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import { useRoute } from '@/Composables/useRoute';

const route = useRoute();

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <SeoHead title="Konfirmasi Password" />

        <div class="mb-6 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Konfirmasi password</h1>
            <p class="text-sm text-zinc-500">
                Ini adalah area yang dilindungi. Konfirmasi password Anda sebelum melanjutkan.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <TextInput
                id="password"
                v-model="form.password"
                label="Password"
                type="password"
                autocomplete="current-password"
                :error="form.errors.password"
                required
                autofocus
            />

            <PrimaryButton :loading="form.processing" class="w-full">Konfirmasi</PrimaryButton>
        </form>
    </GuestLayout>
</template>
