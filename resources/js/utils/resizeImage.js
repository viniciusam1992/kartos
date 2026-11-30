export const MAX_FILE_SIZE = 50 * 1024 * 1024;

export function fileSizeLabel(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
    return bytes + ' B';
}

export function resizeImageIfNeeded(file, { maxDimension = 1600, onImage } = {}) {
    if (!file.type.startsWith('image/')) {
        return Promise.resolve(file);
    }

    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const image = new Image();

        image.onload = () => {
            try {
                /* Antes do early return de scale >= 1, senao uma imagem menor que
                   maxDimension nunca chega no onImage. */
                onImage?.(image);

                const scale = Math.min(1, maxDimension / Math.max(image.naturalWidth, image.naturalHeight));
                const width = Math.round(image.naturalWidth * scale);
                const height = Math.round(image.naturalHeight * scale);

                if (scale >= 1) {
                    URL.revokeObjectURL(objectUrl);
                    resolve(file);
                    return;
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(image, 0, 0, width, height);

                canvas.toBlob(
                    (blob) => {
                        URL.revokeObjectURL(objectUrl);
                        if (!blob) {
                            reject(new Error('Failed to resize image'));
                            return;
                        }
                        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                        resolve(new File([blob], name, { type: 'image/jpeg' }));
                    },
                    'image/jpeg',
                    0.9
                );
            } catch (error) {
                URL.revokeObjectURL(objectUrl);
                reject(error);
            }
        };

        image.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Failed to read image'));
        };

        image.src = objectUrl;
    });
}

export function isDarkTopStrip(image, { threshold = 128, strip = 0.25 } = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = 32;
    canvas.height = 8;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(
        image,
        0, 0, image.naturalWidth, Math.max(1, image.naturalHeight * strip),
        0, 0, canvas.width, canvas.height
    );

    const { data } = ctx.getImageData(0, 0, canvas.width, canvas.height);
    let total = 0;
    let pixels = 0;

    /* Pixel transparente vem como RGB 0 e seria contado como escuro. */
    for (let i = 0; i < data.length; i += 4) {
        if (data[i + 3] < 8) continue;
        total += 0.2126 * data[i] + 0.7152 * data[i + 1] + 0.0722 * data[i + 2];
        pixels++;
    }

    return pixels > 0 && total / pixels < threshold;
}

export async function prepareAndUpload({
    wire,
    property,
    file,
    maxDimension = 1600,
    tooLargeMessage,
    onState,
    onImage,
    onUploaded,
}) {
    if (!file || file.size > MAX_FILE_SIZE) {
        window.dispatchEvent(new CustomEvent('toast', {
            detail: {
                type: 'error',
                message: tooLargeMessage ?? `Max ${fileSizeLabel(MAX_FILE_SIZE)}`,
            },
        }));
        return false;
    }

    onState?.({ processing: true, uploading: false });

    try {
        const prepared = await resizeImageIfNeeded(file, { maxDimension, onImage });
        onState?.({ processing: false, uploading: true });

        const uploaded = await new Promise((resolve) => {
            wire.upload(property, prepared, () => {
                onState?.({ processing: false, uploading: false });
                onUploaded?.();
                resolve(true);
            }, () => {
                onState?.({ processing: false, uploading: false });
                resolve(false);
            });
        });

        return uploaded;
    } catch (error) {
        onState?.({ processing: false, uploading: false });
        console.error(error);
        return false;
    }
}