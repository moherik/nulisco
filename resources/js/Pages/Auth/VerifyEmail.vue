<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/Seo/SeoHead.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import { useRoute } from '@/Composables/useRoute';

const page = usePage();
const route = useRoute();

const user = computed(() => page.props.auth?.user);

const form = useForm({});

const resend = () => {
    form.post(route('verification.send'));
};
</script>

<template>
    <GuestLayout>
        <SeoHead title="Verifikasi Email" />

        <div class="mb-6 space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Verifikasi email Anda</h1>
            <p class="text-sm leading-relaxed text-zinc-500">
                Terima kasih sudah mendaftar! Sebelum memulai, verifikasi alamat email Anda dengan
                mengklik link yang baru saja kami kirimkan ke
                <span class="font-medium text-zinc-700">{{ user?.email }}</span
                >. Belum menerima email?
            </p>
        </div>

        <div class="space-y-3">
            <PrimaryButton :loading="form.processing" class="w-full" @click="resend">
                Kirim ulang link verifikasi
            </PrimaryButton>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="flex w-full items-center justify-center rounded-xl border border-zinc-200 px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50"
            >
                Keluar
            </Link>
        </div>
    </GuestLayout>
</template>
