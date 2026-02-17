export const WaitForImageReady = (img: HTMLImageElement, timeout = 60000): Promise<void> => {
    return new Promise((resolve, reject) => {
        if (!img) {
            reject(new Error("waitForImageReady: image is null"));
            return;
        }
        const timer = setTimeout(() => {
            console.warn(`Image load timed out after ${timeout / 1000}s: ${img.src}`);
            reject(new Error("waitForImageReady: image load timeout"));
        }, timeout);

        // If image already fully loaded
        if (img.complete && img.naturalWidth > 0) {
            // Decode to be 100% safe for canvas
            if ("decode" in img) {
                img.decode().then(resolve).catch(reject);
                clearTimeout(timer);
            } else {
                clearTimeout(timer);
                resolve();
            }
            return;
        }

        // Otherwise wait for load
        img.onload = async () => {
            try {
                if ("decode" in img) {
                    await img.decode();
                }
                clearTimeout(timer);
                resolve();
            } catch (e) {
                clearTimeout(timer);
                reject(e);
            }
        };

        img.onerror = () => {
            clearTimeout(timer);
            reject(new Error("waitForImageReady: image failed to load"));
        };
    });
};