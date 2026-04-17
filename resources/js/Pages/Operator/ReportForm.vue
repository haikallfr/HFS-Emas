<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { PageProps } from '@/types';

defineProps<{
    status?: string | null;
}>();

const page = usePage<PageProps>();
const hmInput = ref('');
const isCapturing = ref(false);
const isSubmitting = ref(false);
const captureReady = ref(false);
const previewUrl = ref<string | null>(null);
const photoBlob = ref<Blob | null>(null);
const errorMessage = ref<string | null>(null);
const timeOpened = ref<number>(0);
const deviceFingerprint = ref('');

const videoRef = ref<HTMLVideoElement | null>(null);
const canvasRef = ref<HTMLCanvasElement | null>(null);
let mediaStream: MediaStream | null = null;

const statusMessage = computed(() => page.props.flash.status ?? null);

async function generateFingerprint() {
    const source = `${navigator.userAgent}|${window.screen.width}x${window.screen.height}|${navigator.language}`;
    const bytes = new TextEncoder().encode(source);
    const digest = await crypto.subtle.digest('SHA-256', bytes);

    return Array.from(new Uint8Array(digest))
        .map((value) => value.toString(16).padStart(2, '0'))
        .join('')
        .slice(0, 32);
}

async function startCamera() {
    errorMessage.value = null;

    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 },
            },
            audio: false,
        });

        if (videoRef.value) {
            videoRef.value.srcObject = mediaStream;
            await videoRef.value.play();
            captureReady.value = true;
        }
    } catch (error) {
        captureReady.value = false;
        errorMessage.value = 'Kamera tidak bisa diakses. Izinkan kamera perangkat untuk melanjutkan.';
    }
}

function stopCamera() {
    mediaStream?.getTracks().forEach((track) => track.stop());
    mediaStream = null;
}

async function capturePhoto() {
    if (!videoRef.value || !canvasRef.value) {
        return;
    }

    isCapturing.value = true;

    const canvas = canvasRef.value;
    const video = videoRef.value;
    canvas.width = video.videoWidth || 1280;
    canvas.height = video.videoHeight || 720;

    const context = canvas.getContext('2d');
    if (!context) {
        errorMessage.value = 'Canvas tidak tersedia untuk mengambil foto.';
        isCapturing.value = false;
        return;
    }

    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    canvas.toBlob((blob) => {
        if (!blob) {
            errorMessage.value = 'Foto gagal diproses. Coba ambil ulang.';
            isCapturing.value = false;
            return;
        }

        photoBlob.value = blob;
        previewUrl.value = URL.createObjectURL(blob);
        isCapturing.value = false;
    }, 'image/jpeg', 0.92);
}

function resetCapture() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = null;
    photoBlob.value = null;
}

function submit() {
    errorMessage.value = null;

    if (!hmInput.value) {
        errorMessage.value = 'HM wajib diisi.';
        return;
    }

    if (!photoBlob.value) {
        errorMessage.value = 'Ambil foto langsung dari kamera sebelum kirim laporan.';
        return;
    }

    const photoFile = new File(
        [photoBlob.value],
        `hm-report-${Date.now()}.jpg`,
        { type: photoBlob.value.type || 'image/jpeg' },
    );

    const formData = new FormData();
    formData.append('hm_input', hmInput.value);
    formData.append('photo', photoFile);
    formData.append('device_fingerprint', deviceFingerprint.value);
    formData.append('time_opened', String(timeOpened.value));

    isSubmitting.value = true;

    router.post(route('operator.reports.store'), formData, {
        forceFormData: true,
        onSuccess: () => {
            hmInput.value = '';
            resetCapture();
        },
        onError: (errors) => {
            const firstMessage = Object.values(errors)[0];

            errorMessage.value = Array.isArray(firstMessage)
                ? firstMessage[0]
                : firstMessage || 'Laporan gagal dikirim. Periksa form dan coba lagi.';
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}

onMounted(async () => {
    timeOpened.value = Date.now();
    deviceFingerprint.value = await generateFingerprint();
    await startCamera();
});

onBeforeUnmount(() => {
    stopCamera();

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <Head title="Laporan HM Operator" />

    <div class="min-h-screen bg-coal-950 px-4 py-5 text-sand-50 sm:px-6">
        <div class="mx-auto flex min-h-[calc(100vh-2rem)] max-w-lg flex-col">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <div class="eyebrow">Operator Mode</div>
                    <h1 class="mt-2 font-display text-3xl font-semibold text-white">Laporan HM</h1>
                </div>
                <div class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user?.role === 'super_admin'"
                        :href="route('admin.dashboard')"
                        class="chip-link"
                    >
                        Admin
                    </Link>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="chip-link"
                    >
                        Logout
                    </Link>
                </div>
            </div>

            <div class="space-y-4">
                <div
                    v-if="statusMessage"
                    class="rounded-[22px] border border-emerald-300/20 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-100"
                >
                    {{ statusMessage }}
                </div>

                <div
                    v-if="errorMessage"
                    class="rounded-[22px] border border-red-300/20 bg-red-400/10 px-4 py-3 text-sm text-red-100"
                >
                    {{ errorMessage }}
                </div>
            </div>

            <div class="mt-6 flex-1 space-y-5">
                <section class="panel p-5">
                    <label class="eyebrow">Hour Meter (HM)</label>
                    <input
                        v-model="hmInput"
                        inputmode="decimal"
                        type="number"
                        min="0"
                        step="0.1"
                        placeholder="0"
                        class="mt-4 w-full border-none bg-transparent p-0 font-display text-6xl font-semibold tracking-tight text-white placeholder:text-sand-200/22 focus:ring-0"
                    />
                </section>

                <section class="panel overflow-hidden p-0">
                    <div class="border-b border-white/8 px-5 py-4">
                        <div class="eyebrow">Kamera Live</div>
                        <p class="mt-2 text-sm leading-7 text-sand-200/70">
                            Foto harus diambil langsung dari kamera. Galeri tidak tersedia.
                        </p>
                    </div>

                    <div class="px-4 py-4">
                        <div class="overflow-hidden rounded-[26px] bg-black">
                            <video
                                v-show="!previewUrl"
                                ref="videoRef"
                                playsinline
                                autoplay
                                muted
                                class="aspect-[3/4] w-full object-cover"
                            />
                            <img
                                v-if="previewUrl"
                                :src="previewUrl"
                                alt="Preview hasil tangkapan kamera"
                                class="aspect-[3/4] w-full object-cover"
                            />
                        </div>
                        <canvas ref="canvasRef" class="hidden" />

                        <div class="mt-4 flex gap-3">
                            <button
                                type="button"
                                class="flex-1 rounded-full bg-amber-300 px-5 py-4 text-sm font-semibold text-coal-950 transition hover:bg-amber-200 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="!captureReady || isCapturing || isSubmitting"
                                @click="capturePhoto"
                            >
                                {{ previewUrl ? 'Ambil Ulang Foto' : isCapturing ? 'Mengambil...' : 'Ambil Foto Sekarang' }}
                            </button>
                            <button
                                v-if="previewUrl"
                                type="button"
                                class="rounded-full border border-white/10 px-5 py-4 text-sm font-semibold text-sand-50 transition hover:border-white/20 hover:bg-white/5"
                                @click="resetCapture"
                            >
                                Reset
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <button
                type="button"
                class="mt-6 w-full rounded-full bg-white px-6 py-5 text-base font-semibold text-coal-950 transition hover:bg-sand-50 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="isSubmitting"
                @click="submit"
            >
                {{ isSubmitting ? 'Mengirim Laporan...' : 'Kirim Laporan' }}
            </button>
        </div>
    </div>
</template>
