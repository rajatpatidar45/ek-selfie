import React, { useEffect, useState } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { PageRoutes } from "../models/RootEnum";
import { useNavigate } from "react-router";
import { getAppSettingsAsync } from "../services/appSettingService";
import { Locals } from "../helpers/Storage";

// Add props: processing, modalOpen, videoCombination
export const SplashScreen = ({
    reDirectTime,
    processing = false,
    modalOpen = false,
}: {
    reDirectTime: number,
    processing?: boolean,
    modalOpen?: boolean,
}) => {
    const isKioskMode = IS_KIOSK_MODE;
    const [isIdle, setIsIdle] = useState(false);
    const navigate = useNavigate();
    const [splashGif, setSplashGif] = useState<string>('/assets/splash.gif');
    console.log({ processing, modalOpen });

    // Reset idle if processing or modal open
    useEffect(() => {
        if (processing || modalOpen) {
            setIsIdle(false);
        }
    }, [processing, modalOpen]);

    useEffect(() => {
        const splashSetting = async () => {
            const settings = await getAppSettingsAsync();
            if (settings) {
                setSplashGif(settings.splash_screen_gif_image);
            }
        };
        splashSetting();
    }, []);

    useEffect(() => {
        let timeoutId: number | null = null;
        const events = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'click'];
        const resetIdleTimer = () => {
            setIsIdle(false);
            if (timeoutId) clearTimeout(timeoutId);
            timeoutId = window.setTimeout(() => {
                setIsIdle(true);
            }, reDirectTime);
        };

        if (!isKioskMode || processing || modalOpen) {
            setIsIdle(false);
            // Remove listeners if present
            events.forEach(event => window.removeEventListener(event, resetIdleTimer));
            if (timeoutId) clearTimeout(timeoutId);
            return;
        }

        // When modal/processing just closed, restart timer
        events.forEach(event => window.addEventListener(event, resetIdleTimer));
        resetIdleTimer();
        return () => {
            if (timeoutId) clearTimeout(timeoutId);
            events.forEach(event => window.removeEventListener(event, resetIdleTimer));
        };
    }, [isKioskMode, reDirectTime, processing, modalOpen]);

    useEffect(() => {
        if (isIdle) {
            const navTimeout = setTimeout(() => {
                navigate(PageRoutes.Language, { replace: true });
                localStorage.removeItem(Locals.REGISTRATION_DATA);
                localStorage.removeItem(Locals.REGISTRATION_DATA_EXPIRE_AT);
                localStorage.removeItem(Locals.SELECTED_LOCALE);
            }, 2000);
            return () => clearTimeout(navTimeout);
        }
    }, [isIdle, navigate]);

    // Only show splash if: idle, kiosk, not processing, not modal, and videoCombination is empty, and not on thankyou page
    const shouldShowSplash = isIdle && isKioskMode && !processing && !modalOpen && !location.pathname.toLowerCase().includes('thankyou');

    return (
        <>
            {shouldShowSplash && (
                <div
                    className="splash-screen-overlay"
                    onClick={() => setIsIdle(false)}
                >
                    <img src={splashGif} alt="Splash" className="splash-image" />
                </div>
            )}
        </>
    );
};
