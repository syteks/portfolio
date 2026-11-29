const boot = window.__ALBUM__;

export const base = boot.base;

export class ApiError extends Error {
    constructor(message, status, data) {
        super(message);
        this.status = status;
        this.data = data;
    }
}

const messageFrom = (data, status) => {
    if (data?.errors) return Object.values(data.errors)[0]?.[0];
    if (data?.message) return data.message;
    if (status === 404 || status === 419) return 'Your session ended. Please reload the page ♥';
    if (status === 429) return 'Slow down a little, mi amor ♥';
    return `Something went wrong (${status})`;
};

const headers = json => ({
    Accept: 'application/json',
    'X-CSRF-TOKEN': boot.csrf,
    'X-Requested-With': 'XMLHttpRequest',
    ...(json ? { 'Content-Type': 'application/json' } : {}),
});

export async function api(method, path, body) {
    const isForm = body instanceof FormData;
    const res = await fetch(`${base}/api${path}`, {
        method,
        credentials: 'same-origin',
        headers: headers(!isForm && body !== undefined),
        body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new ApiError(messageFrom(data, res.status), res.status, data);
    return data;
}

/** multipart upload with progress (fetch can't report upload progress). */
export function upload(path, form, onProgress = () => {}) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', `${base}/api${path}`);
        Object.entries(headers(false)).forEach(([k, v]) => xhr.setRequestHeader(k, v));
        xhr.upload.onprogress = e => e.lengthComputable && onProgress(e.loaded / e.total);
        xhr.onload = () => {
            let data = {};
            try { data = JSON.parse(xhr.responseText); } catch { /* not json */ }
            xhr.status < 300 ? resolve(data) : reject(new ApiError(messageFrom(data, xhr.status), xhr.status, data));
        };
        xhr.onerror = () => reject(new ApiError('Upload failed. Check your connection.', 0, {}));
        xhr.send(form);
    });
}

/** Shrinks big phone photos in the browser before upload (keeps orientation, saves her mobile data). */
export async function shrinkImage(file, maxEdge = 2560) {
    if (!file.type.startsWith('image/') || file.type === 'image/gif') return file;
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxEdge / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size < 4 * 1024 * 1024 && file.type === 'image/jpeg') return file;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.88));
        return blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: file.lastModified }) : file;
    } catch {
        return file; // e.g. HEIC the browser can't decode; the server will say if it can't either
    }
}

export const photoUrl = (id, thumb = false) => `${base}/photo/${id}${thumb ? '?thumb=1' : ''}`;
export const bucketPhotoUrl = (id, thumb = false) => `${base}/bucket-photo/${id}${thumb ? '?thumb=1' : ''}`;
