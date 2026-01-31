import React, { useEffect, useRef, useState } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { PageRoutes } from "../models/RootEnum";
import { useNavigate } from "react-router";
import { getAppSettingsAsync, initAppSettings } from "../services/appSettingService";

export const SplashScreen = () => {
    const isKioskMode = IS_KIOSK_MODE
    const [isIdle, setIsIdle] = useState(false);
    const navigate = useNavigate(); 
    const [splashGif, setSplashGif] = useState<string>('/assets/splash.gif');
    const [idleTimeoutMs, setIdleTimeoutMs] = useState<number>(30000);
    const [settingsLoaded, setSettingsLoaded] = useState<boolean>(false);

    const idleTimeoutRef = useRef<number | null>(null);

    useEffect(() => {
        const splashSetting = async() => {
            const settings = await initAppSettings();
            if(settings) {
                setSplashGif(settings.splash_screen_gif_image );
                setIdleTimeoutMs(parseInt(settings.splash_default_time) * 1000);
            }
            setSettingsLoaded(true);
        }
        splashSetting();
    }, []);
    
    useEffect(() => {
        if (!isKioskMode || !settingsLoaded) return;
        let timeoutId: number;
        const resetIdleTimer = () => {
            setIsIdle(false);
            if (idleTimeoutRef.current) clearTimeout(idleTimeoutRef.current);

            idleTimeoutRef.current = window.setTimeout(() => {
                setIsIdle(true);
            }, idleTimeoutMs);
        };
        const events = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll'];
        events.forEach((e) => window.addEventListener(e, resetIdleTimer, { passive: true }));
        resetIdleTimer();
        return () => {
            if (idleTimeoutRef.current) clearTimeout(idleTimeoutRef.current);
            events.forEach((e) => window.removeEventListener(e, resetIdleTimer));
        };
    }, [isKioskMode, settingsLoaded, idleTimeoutMs]);


    useEffect(() => {
        if (isIdle) {
            const navTimeout = setTimeout(() => {
                navigate(PageRoutes.Language, { replace: true });
                localStorage.removeItem('SelectedLocale');
            }, 2000); 
            return () => clearTimeout(navTimeout);
        }
    }, [isIdle, navigate]);

    return (
        <>
            {isIdle && isKioskMode && !location.pathname.toLowerCase().includes('thankyou') && (
                <div 
                    className="splash-screen-overlay"
                    onClick={() => setIsIdle(false)}
                >
                    <img src={splashGif} alt="Splash" className="splash-image" />
                </div>
            )}
        </>
    );
}
