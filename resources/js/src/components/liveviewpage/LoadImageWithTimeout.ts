export const LoadImageWithTimeout = (img: HTMLImageElement, timeout = 20000) => {
    return new Promise((resolve, reject) => {
        if (!img) {
            reject(new Error("Image is null"));
            return;
        }
        const timer = setTimeout(() => {
            img.src = ""; // stop loading
            reject(new Error("Image load timeout"));
        }, timeout);

        img.onload = () => {
            clearTimeout(timer);
            resolve(img);
        };

        img.onerror = (err) => {
            clearTimeout(timer);
            console.error("Image failed to load:", err);
            reject(new Error("Image load failed"));
        };
    });
};
