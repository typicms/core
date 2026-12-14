<template>
    <div v-if="imageUrl" class="image-cropper-launcher mb-5">
        <button type="button" class="image-cropper-focal mb-3" :title="t('Click on the image to set the focal point')" @click="setFocalPoint">
            <img ref="previewImage" class="image-cropper-preview img-fluid" :src="imageUrl" alt="" />
            <span v-if="hasFocalPoint" class="image-cropper-focal-marker" :style="{ left: focalPointX + '%', top: focalPointY + '%' }"></span>
        </button>
        <template v-if="withInputs">
            <input type="hidden" name="focal_x" :value="hasFocalPoint ? focalPointX : ''" />
            <input type="hidden" name="focal_y" :value="hasFocalPoint ? focalPointY : ''" />
        </template>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <button type="button" class="btn-sm btn-solid theme-secondary" @click="openCropper">
                <crop-icon :size="18" stroke-width="2" />
                {{ t('Crop image') }}
            </button>
            <button v-if="hasFocalPoint" type="button" class="btn-sm btn-solid theme-secondary" @click="resetFocalPoint">
                {{ t('Reset focal point') }}
            </button>
            <small class="fg-secondary">
                {{ hasFocalPoint ? t('Focal point') + ': ' + focalPointX + '% / ' + focalPointY + '%' : t('Click on the image to set the focal point') }}
            </small>
        </div>

        <dialog :id="modalId" ref="modalElement" class="image-cropper-dialog dialog" :aria-labelledby="modalId + '-label'">
            <div class="dialog-header">
                <h1 :id="modalId + '-label'" class="dialog-title fs-lg">{{ t('Crop image') }}</h1>
                <button type="button" class="btn-close" data-bs-dismiss="dialog" :aria-label="t('Close')"></button>
            </div>
            <div class="dialog-body">
                <div v-if="show" class="image-cropper">
                    <div class="image-cropper-container">
                        <cropper-canvas ref="cropperCanvas" scale-step="0">
                            <cropper-image ref="cropperImage" :src="imageUrl" alt="Image to crop" rotatable scalable skewable translatable></cropper-image>
                            <cropper-shade ref="cropperShade" hidden></cropper-shade>
                            <cropper-handle action="select" plain></cropper-handle>
                            <cropper-selection ref="cropperSelection" movable resizable @change="onSelectionChange">
                                <cropper-grid role="grid" covered></cropper-grid>
                                <cropper-crosshair centered></cropper-crosshair>
                                <cropper-handle action="move" plain></cropper-handle>
                                <cropper-handle action="n-resize"></cropper-handle>
                                <cropper-handle action="e-resize"></cropper-handle>
                                <cropper-handle action="s-resize"></cropper-handle>
                                <cropper-handle action="w-resize"></cropper-handle>
                                <cropper-handle action="ne-resize"></cropper-handle>
                                <cropper-handle action="nw-resize"></cropper-handle>
                                <cropper-handle action="se-resize"></cropper-handle>
                                <cropper-handle action="sw-resize"></cropper-handle>
                            </cropper-selection>
                        </cropper-canvas>
                    </div>
                    <div class="image-cropper-actions">
                        <div class="btn-group">
                            <button type="button" class="btn-sm btn-solid theme-secondary" @click="rotate(-90)">
                                <rotate-ccw-icon :size="18" stroke-width="2" />
                            </button>
                            <button type="button" class="btn-sm btn-solid theme-secondary" @click="rotate(90)">
                                <rotate-cw-icon :size="18" stroke-width="2" />
                            </button>
                        </div>
                        <div class="btn-group">
                            <button type="button" class="btn-sm btn-solid theme-secondary" @click="flipHorizontal">
                                <flip-horizontal-icon :size="18" stroke-width="2" />
                            </button>
                            <button type="button" class="btn-sm btn-solid theme-secondary" @click="flipVertical">
                                <flip-vertical-icon :size="18" stroke-width="2" />
                            </button>
                        </div>
                        <button type="button" class="btn-sm btn-solid theme-secondary" @click="reset">
                            {{ t('Reset') }}
                        </button>
                    </div>
                </div>
            </div>
            <div class="dialog-footer">
                <small class="fg-secondary me-auto">{{ t('This will overwrite the original file.') }}</small>
                <button type="button" class="btn-sm btn-solid theme-secondary" data-bs-dismiss="dialog">{{ t('Cancel') }}</button>
                <button type="button" class="btn-sm btn-solid theme-primary" @click="saveCroppedImage">{{ t('Save cropped image') }}</button>
            </div>
        </dialog>
    </div>
</template>

<script setup>
import 'cropperjs';
import { CropIcon, FlipHorizontalIcon, FlipVerticalIcon, RotateCcwIcon, RotateCwIcon } from '@lucide/vue';
import Dialog from 'bootstrap/js/dist/dialog.js';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import toast from '../admin/toast.ts';

const { t } = useI18n();

const props = defineProps({
    imageUrl: {
        type: String,
        required: true,
    },
    fileId: {
        type: Number,
        required: true,
    },
    focalX: {
        type: Number,
        default: null,
    },
    focalY: {
        type: Number,
        default: null,
    },
    reloadAfterCrop: {
        type: Boolean,
        default: true,
    },
    withInputs: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['cropped', 'focal-change']);

const modalId = `image-cropper-modal-${props.fileId}`;
const modalElement = ref(null);
const cropperCanvas = ref(null);
const cropperImage = ref(null);
const cropperSelection = ref(null);
const cropperShade = ref(null);
const show = ref(false);
const previewImage = ref(null);
const focalPointX = ref(props.focalX);
const focalPointY = ref(props.focalY);
const hasFocalPoint = computed(() => focalPointX.value !== null && focalPointY.value !== null);

watch([focalPointX, focalPointY], ([x, y]) => {
    emit('focal-change', { x, y });
});

function setFocalPoint(event) {
    const rect = previewImage.value?.getBoundingClientRect();

    if (!rect || !rect.width || !rect.height) {
        return;
    }

    const clamp = (value) => Math.min(100, Math.max(0, Math.round(value)));

    focalPointX.value = clamp(((event.clientX - rect.left) / rect.width) * 100);
    focalPointY.value = clamp(((event.clientY - rect.top) / rect.height) * 100);
}

function resetFocalPoint() {
    focalPointX.value = null;
    focalPointY.value = null;
}

let modalInstance = null;
let resizeTimeout = null;

function openCropper() {
    modalInstance?.show();
}

function onShown() {
    show.value = true;
    nextTick(() => {
        cropperImage.value?.$ready(() => {
            fitImage();
            nextTick(() => initSelectionInsideImage());
        });
    });
    window.addEventListener('resize', onResize);
}

function onResize() {
    if (!show.value) {
        return;
    }
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        fitImage();
        nextTick(() => initSelectionInsideImage());
    }, 100);
}

function fitImage() {
    cropperImage.value?.$resetTransform();
    cropperImage.value?.$center('contain');
}

function initSelectionInsideImage() {
    const bounds = imageBounds();

    if (!bounds || !bounds.width || !bounds.height || !cropperSelection.value) {
        return;
    }

    cropperSelection.value.$change(bounds.x, bounds.y, bounds.width, bounds.height);
}

function onHidden() {
    show.value = false;
    window.removeEventListener('resize', onResize);
    clearTimeout(resizeTimeout);
}

onMounted(() => {
    if (!modalElement.value) {
        return;
    }

    modalInstance = Dialog.getOrCreateInstance(modalElement.value);
    modalElement.value.addEventListener('shown.bs.dialog', onShown);
    modalElement.value.addEventListener('hidden.bs.dialog', onHidden);
});

onBeforeUnmount(() => {
    if (modalElement.value) {
        modalElement.value.removeEventListener('shown.bs.dialog', onShown);
        modalElement.value.removeEventListener('hidden.bs.dialog', onHidden);
    }
    window.removeEventListener('resize', onResize);
    clearTimeout(resizeTimeout);
    modalInstance?.dispose();
    modalInstance = null;
});

function imageBounds() {
    if (!cropperCanvas.value || !cropperImage.value) {
        return null;
    }

    const canvasRect = cropperCanvas.value.getBoundingClientRect();
    const imageRect = cropperImage.value.getBoundingClientRect();

    return {
        x: imageRect.left - canvasRect.left,
        y: imageRect.top - canvasRect.top,
        width: imageRect.width,
        height: imageRect.height,
    };
}

function selectionFitsIn(selection, bounds) {
    return selection.x >= bounds.x && selection.y >= bounds.y && selection.x + selection.width <= bounds.x + bounds.width && selection.y + selection.height <= bounds.y + bounds.height;
}

function onSelectionChange(event) {
    const bounds = imageBounds();

    if (!bounds || !bounds.width || !bounds.height) {
        return;
    }

    if (selectionFitsIn(event.detail, bounds)) {
        clipShadeToImage(event.detail, bounds);
        return;
    }

    event.preventDefault();
    const clamped = clampSelection(event.detail, cropperSelection.value, bounds);
    cropperSelection.value.$change(clamped.x, clamped.y, clamped.width, clamped.height);
}

function clipShadeToImage(selection, bounds) {
    if (!cropperShade.value) {
        return;
    }

    const top = selection.y - bounds.y;
    const right = bounds.x + bounds.width - (selection.x + selection.width);
    const bottom = bounds.y + bounds.height - (selection.y + selection.height);
    const left = selection.x - bounds.x;
    cropperShade.value.style.clipPath = `inset(${-top}px ${-right}px ${-bottom}px ${-left}px)`;
}

function clampSelection(next, current, bounds) {
    const right = bounds.x + bounds.width;
    const bottom = bounds.y + bounds.height;
    const isMove = next.width === current.width && next.height === current.height;

    if (isMove) {
        const width = Math.min(next.width, bounds.width);
        const height = Math.min(next.height, bounds.height);

        return {
            x: Math.min(Math.max(next.x, bounds.x), right - width),
            y: Math.min(Math.max(next.y, bounds.y), bottom - height),
            width,
            height,
        };
    }

    const x = Math.max(next.x, bounds.x);
    const y = Math.max(next.y, bounds.y);

    return {
        x,
        y,
        width: Math.max(0, Math.min(next.x + next.width, right) - x),
        height: Math.max(0, Math.min(next.y + next.height, bottom) - y),
    };
}

function rotate(degrees) {
    cropperImage.value?.$rotate(`${degrees}deg`);
}

function flipHorizontal() {
    cropperImage.value?.$scale(-1, 1);
}

function flipVertical() {
    cropperImage.value?.$scale(1, -1);
}

function reset() {
    fitImage();
    nextTick(() => initSelectionInsideImage());
}

async function saveCroppedImage() {
    if (!cropperSelection.value) {
        return;
    }

    const canvas = await cropperSelection.value.$toCanvas();

    canvas.toBlob(async (blob) => {
        const formData = new FormData();
        formData.append('cropped_image', blob, 'cropped.jpg');
        formData.append('_method', 'POST');

        try {
            const response = await fetch(`/admin/files/${props.fileId}/crop`, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    Accept: 'application/json',
                },
            });

            if (response.ok) {
                const data = await response.json();
                toast.success(t('Image cropped successfully'));
                emit('cropped', data.file);

                if (props.reloadAfterCrop) {
                    window.location.reload();
                    return;
                }

                modalInstance?.hide();
            } else {
                toast.error(t('Error cropping image'));
            }
        } catch (error) {
            console.error('Error:', error);
            toast.error(t('Error cropping image'));
        }
    }, 'image/jpeg');
}
</script>
