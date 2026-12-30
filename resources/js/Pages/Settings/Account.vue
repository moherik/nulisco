<script setup>
import { computed } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Alert from '@/Components/Ui/Alert.vue';
import Icon from '@/Components/Ui/Icon.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import TabBar from '@/Components/Ui/TabBar.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    account: { type: Object, required: true },
    socialAccounts: { type: Array, default: () => [] },
});

const page = usePage();
const route = useRoute();

const username = computed(() => page.props.auth?.user?.username ?? null);

const fallbackHref = computed(() => {
    if (route.has('profile.show') && username.value) {
        return route('profile.show', { username: username.value });
    }

    if (route.has('feed')) {
        return route('feed');
    }

    return route.has('home') ? route('home') : null;
});

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();

        return;
    }

    if (fallbackHref.value) {
        router.visit(fallbackHref.value);
    }
};

const tabs = computed(() => [
    { key: 'profile', label: 'Profil', href: route('settings.profile.edit') },
    { key: 'account', label: 'Akun', href: route('settings.account.edit') },
]);

const providerLabels = {
    google: 'Google',
    github: 'GitHub',
};

/* -------------------------------------------------- Email */

const emailForm = useForm({ email: props.account.email ?? '' });

const submitEmail = () => {
    emailForm.patch(route('settings.email.update'), { preserveScroll: true });
};

/* -------------------------------------------------- Password */

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submitPassword = () => {
    passwordForm.patch(route('settings.password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};

/* -------------------------------------------------- Deactivate */

const deactivateForm = useForm({ current_password: '' });

const deactivate = () => {
    if (
        typeof window !== 'undefined' &&
        !window.confirm('Nonaktifkan akun Anda? Anda tidak akan bisa masuk sampai administrator memulihkannya.')
    ) {
        return;
    }

    deactivateForm.delete(route('settings.account.destroy'), {
        onSuccess: () => deactivateForm.reset(),
    });
};
</script>

<template>
    <AppLayout title="Pengaturan">
        <template #header>
            <div class="flex min-w-0 items-center gap-2">
                <button
                    v-if="fallbackHref"
                    type="button"
                    class="-ml-2 shrink-0 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                    @click="goBack"
                >
                    <Icon name="arrow-left" :size="20" />
                </button>
                <h1 class="truncate text-lg font-semibold tracking-tight">Pengaturan</h1>
            </div>
        </template>

        <TabBar :tabs="tabs" active="account" replace />

        <div class="space-y-6 px-4 py-5">
            <!-- Email -->
            <section class="space-y-4">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-500">
                        Email
                    </h2>
                    <p class="mt-1 text-sm text-zinc-500">
                        Mengganti email akan mengirim tautan verifikasi ke alamat baru.
                    </p>
                </div>

                <Alert v-if="!account.email_verified" variant="warning">
                    Email Anda belum terverifikasi.
                </Alert>

                <form class="space-y-4" @submit.prevent="submitEmail">
                    <TextInput
                        id="email"
                        v-model="emailForm.email"
                        label="Alamat email"
                        type="email"
                        autocomplete="email"
                        :error="emailForm.errors.email"
                        required
                    />

                    <div class="flex justify-end">
                        <PrimaryButton :loading="emailForm.processing">Simpan email</PrimaryButton>
                    </div>
                </form>
            </section>

            <hr class="border-zinc-200" />

            <!-- Akun sosial -->
            <section v-if="socialAccounts.length" class="space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-500">
                    Akun tertaut
                </h2>

                <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200">
                    <li
                        v-for="item in socialAccounts"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <span class="font-medium text-zinc-800">
                            {{ providerLabels[item.provider] ?? item.provider }}
                        </span>
                        <span class="truncate text-zinc-500">
                            {{ item.provider_email ?? '—' }}
                        </span>
                    </li>
                </ul>
            </section>

            <hr v-if="socialAccounts.length" class="border-zinc-200" />

            <!-- Password -->
            <section class="space-y-4">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-500">
                        Kata sandi
                    </h2>
                    <p class="mt-1 text-sm text-zinc-500">
                        Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.
                    </p>
                </div>

                <form class="space-y-4" @submit.prevent="submitPassword">
                    <TextInput
                        id="current_password"
                        v-model="passwordForm.current_password"
                        label="Kata sandi saat ini"
                        type="password"
                        autocomplete="current-password"
                        :error="passwordForm.errors.current_password"
                        required
                    />

                    <TextInput
                        id="new_password"
                        v-model="passwordForm.password"
                        label="Kata sandi baru"
                        type="password"
                        autocomplete="new-password"
                        :error="passwordForm.errors.password"
                        required
                    />

                    <TextInput
                        id="new_password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        label="Konfirmasi kata sandi baru"
                        type="password"
                        autocomplete="new-password"
                        required
                    />

                    <div class="flex justify-end">
                        <PrimaryButton :loading="passwordForm.processing">
                            Perbarui kata sandi
                        </PrimaryButton>
                    </div>
                </form>
            </section>

            <hr class="border-zinc-200" />

            <!-- Nonaktifkan akun -->
            <section class="space-y-4">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-red-600">
                        Nonaktifkan akun
                    </h2>
                    <p class="mt-1 text-sm text-zinc-500">
                        Akun akan dinonaktifkan dan Anda akan keluar. Postingan Anda tetap tersimpan
                        dan administrator dapat memulihkan akun bila diperlukan.
                    </p>
                </div>

                <form
                    class="space-y-4 rounded-xl border border-red-200 bg-red-50/40 p-4"
                    @submit.prevent="deactivate"
                >
                    <TextInput
                        id="deactivate_password"
                        v-model="deactivateForm.current_password"
                        label="Kata sandi"
                        type="password"
                        autocomplete="current-password"
                        :error="deactivateForm.errors.current_password"
                        required
                    />

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="deactivateForm.processing"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <Icon name="ban" :size="16" />
                            Nonaktifkan akun
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
