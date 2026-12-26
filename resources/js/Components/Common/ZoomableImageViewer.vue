<script setup>
import { ref, computed, watch } from 'vue';
import { ZoomIn, ZoomOut, RotateCcw, Maximize2 } from 'lucide-vue-next';
import { useLocale } from '@/composables/useLocale';

const { t } = useLocale();

const props = defineProps({
    src: {
        type: String,
        required: true,
    },
    alt: {
        type: String,
        default: '',
    },
    fit: {
        type: String,
        default: 'contain',
    },
    minScale: {
        type: Number,
        default: 1,
    },
    maxScale: {
        type: Number,
        default: 5,
    },
    step: {
        type: Number,
        default: 0.5,
    },
    showFullscreenButton: {
        type: Boolean,
        default: false,
    },
    controlsPosition: {
        type: String,
        default: 'top-right',
    },
});

const emit = defineEmits(['error', 'fullscreen']);

const containerRef = ref(null);
const scale = ref(1);
const translateX = ref(0);
const translateY = ref(0);
const isInteracting = ref(false);

const activePointers = new Map();
let dragStartX = 0;
let dragStartY = 0;
let originX = 0;
let originY = 0;
let pinchStartDistance = 0;
let pinchStartScale = 1;
let lastTapTime = 0;

const zoomPercent = computed(() => Math.round(scale.value * 100));
const isZoomed = computed(() => scale.value > props.minScale + 0.01);

const imageStyle = computed(() => ({
    transform: `translate3d(${translateX.value}px, ${translateY.value}px, 0) scale(${scale.value})`,
    transformOrigin: 'center center',
}));

function clampScale(nextScale) {
    return Math.min(props.maxScale, Math.max(props.minScale, Number(nextScale.toFixed(2))));
}

function clampTranslation(nextX, nextY, targetScale = scale.value) {
    if (!containerRef.value || targetScale <= 1) {
        return { x: 0, y: 0 };
    }
    const rect = containerRef.value.getBoundingClientRect();
    const maxX = Math.max(0, (rect.width * (targetScale - 1)) / 2);
    const maxY = Math.max(0, (rect.height * (targetScale - 1)) / 2);
    return {
        x: Math.min(maxX, Math.max(-maxX, nextX)),
        y: Math.min(maxY, Math.max(-maxY, nextY)),
    };
}

function setZoom(nextScale, focalClientX = null, focalClientY = null) {
    const prevScale = scale.value;
    const clamped = clampScale(nextScale);
    if (clamped === prevScale) return;

    if (clamped <= props.minScale) {
        scale.value = props.minScale;
        translateX.value = 0;
        translateY.value = 0;
        return;
    }

    let nextX = translateX.value;
    let nextY = translateY.value;

    if (containerRef.value && focalClientX !== null && focalClientY !== null) {
        const rect = containerRef.value.getBoundingClientRect();
        const offsetX = focalClientX - (rect.left + rect.width / 2);
        const offsetY = focalClientY - (rect.top + rect.height / 2);
        const ratio = clamped / prevScale;
        nextX = offsetX - (offsetX - translateX.value) * ratio;
        nextY = offsetY - (offsetY - translateY.value) * ratio;
    } else {
        const ratio = clamped / prevScale;
        nextX = translateX.value * ratio;
        nextY = translateY.value * ratio;
    }

    const bounded = clampTranslation(nextX, nextY, clamped);
    scale.value = clamped;
    translateX.value = bounded.x;
    translateY.value = bounded.y;
}

function zoomIn() {
    isInteracting.value = false;
    setZoom(scale.value + props.step);
}

function zoomOut() {
    isInteracting.value = false;
    setZoom(scale.value - props.step);
}

function resetView() {
    isInteracting.value = false;
    scale.value = props.minScale;
    translateX.value = 0;
    translateY.value = 0;
}

function handleWheel(event) {
    isInteracting.value = false;
    const delta = event.deltaY < 0 ? 0.3 : -0.3;
    setZoom(scale.value + delta, event.clientX, event.clientY);
}

function handleDoubleClick(event) {
    isInteracting.value = false;
    if (isZoomed.value) {
        resetView();
    } else {
        setZoom(2.5, event.clientX, event.clientY);
    }
}

function getPointerDistance() {
    const pts = Array.from(activePointers.values());
    if (pts.length < 2) return 0;
    const dx = pts[0].x - pts[1].x;
    const dy = pts[0].y - pts[1].y;
    return Math.hypot(dx, dy);
}

function getPointerMidpoint() {
    const pts = Array.from(activePointers.values());
    if (pts.length < 2) return null;
    return {
        x: (pts[0].x + pts[1].x) / 2,
        y: (pts[0].y + pts[1].y) / 2,
    };
}

function handlePointerDown(event) {
    if (event.button !== 0 && event.pointerType === 'mouse') return;

    if (event.pointerType === 'touch' && activePointers.size === 0) {
        const now = Date.now();
        if (now - lastTapTime < 280) {
            lastTapTime = 0;
            handleDoubleClick(event);
            return;
        }
        lastTapTime = now;
    }

    activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

    if (activePointers.size === 1) {
        if (isZoomed.value) {
            event.currentTarget.setPointerCapture?.(event.pointerId);
            isInteracting.value = true;
            dragStartX = event.clientX;
            dragStartY = event.clientY;
            originX = translateX.value;
            originY = translateY.value;
        }
    } else if (activePointers.size === 2) {
        event.currentTarget.setPointerCapture?.(event.pointerId);
        isInteracting.value = true;
        pinchStartDistance = getPointerDistance();
        pinchStartScale = scale.value;
    }
}

function handlePointerMove(event) {
    if (!activePointers.has(event.pointerId)) return;
    activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

    if (activePointers.size === 2 && pinchStartDistance > 0) {
        const dist = getPointerDistance();
        const mid = getPointerMidpoint();
        const nextScale = pinchStartScale * (dist / pinchStartDistance);
        setZoom(nextScale, mid?.x ?? null, mid?.y ?? null);
        return;
    }

    if (activePointers.size === 1 && isInteracting.value && isZoomed.value) {
        const nextX = originX + (event.clientX - dragStartX);
        const nextY = originY + (event.clientY - dragStartY);
        const bounded = clampTranslation(nextX, nextY);
        translateX.value = bounded.x;
        translateY.value = bounded.y;
    }
}

function handlePointerUp(event) {
    activePointers.delete(event.pointerId);
    if (activePointers.size === 1 && isZoomed.value) {
        const remaining = Array.from(activePointers.values())[0];
        dragStartX = remaining.x;
        dragStartY = remaining.y;
        originX = translateX.value;
        originY = translateY.value;
    }
    if (activePointers.size < 2) {
        pinchStartDistance = 0;
    }
    if (activePointers.size === 0) {
        isInteracting.value = false;
    }
}

watch(
    () => props.src,
    () => {
        resetView();
    },
);

defineExpose({
    zoomIn,
    zoomOut,
    resetView,
    scale,
});
</script>

<template>
    <div
        ref="containerRef"
        @wheel.prevent="handleWheel"
        @dblclick="handleDoubleClick"
        @pointerdown="handlePointerDown"
        @pointermove="handlePointerMove"
        @pointerup="handlePointerUp"
        @pointercancel="handlePointerUp"
        @pointerleave="handlePointerUp"
        :style="{ touchAction: isZoomed ? 'none' : 'pan-y' }"
        :class="[
            'relative flex h-full w-full select-none items-center justify-center overflow-hidden',
            isZoomed
                ? isInteracting
                    ? 'cursor-grabbing'
                    : 'cursor-grab'
                : 'cursor-zoom-in',
        ]"
    >
        <img
            :src="src"
            :alt="alt"
            draggable="false"
            @error="emit('error')"
            :style="imageStyle"
            :class="[
                'h-full w-full select-none will-change-transform',
                fit === 'cover' ? 'object-cover' : 'object-contain',
                isInteracting ? 'transition-none' : 'transition-transform duration-150 ease-out',
            ]"
        />

        <div
            @pointerdown.stop
            @dblclick.stop
            @wheel.stop
            :class="[
                'absolute z-20 flex items-center gap-1 rounded-full border border-white/15 bg-black/60 p-1 text-white shadow-lg backdrop-blur-md',
                controlsPosition === 'bottom-right' ? 'bottom-3 right-3' : 'right-3 top-3',
            ]"
        >
            <button
                type="button"
                @click="zoomOut"
                :disabled="!isZoomed"
                :title="t('modals.zoomOut')"
                class="flex h-7 w-7 items-center justify-center rounded-full text-white transition hover:bg-white/15 disabled:cursor-not-allowed disabled:opacity-35"
            >
                <ZoomOut :size="14" />
            </button>

            <button
                type="button"
                @click="resetView"
                :title="t('modals.resetZoom')"
                class="min-w-[42px] rounded-full px-1.5 py-1 text-center font-mono text-[11px] font-semibold text-white/95 transition hover:bg-white/15"
            >
                {{ zoomPercent }}%
            </button>

            <button
                type="button"
                @click="zoomIn"
                :disabled="scale >= maxScale"
                :title="t('modals.zoomIn')"
                class="flex h-7 w-7 items-center justify-center rounded-full text-white transition hover:bg-white/15 disabled:cursor-not-allowed disabled:opacity-35"
            >
                <ZoomIn :size="14" />
            </button>

            <button
                v-if="isZoomed"
                type="button"
                @click="resetView"
                :title="t('modals.resetPos')"
                class="flex h-7 w-7 items-center justify-center rounded-full text-white transition hover:bg-white/15"
            >
                <RotateCcw :size="13" />
            </button>

            <button
                v-if="showFullscreenButton"
                type="button"
                @click="emit('fullscreen')"
                :title="t('modals.fullscreen')"
                class="flex h-7 w-7 items-center justify-center rounded-full bg-[#FF5A1F] text-white transition hover:bg-[#E04D17]"
            >
                <Maximize2 :size="13" />
            </button>
        </div>
    </div>
</template>
