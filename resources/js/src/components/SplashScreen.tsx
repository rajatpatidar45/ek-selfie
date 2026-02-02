import React, { useEffect, useState } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { PageRoutes } from "../models/RootEnum";
import { useNavigate } from "react-router";
import { getAppSettingsAsync } from "../services/appSettingService";
import { Locals } from "../helpers/Storage";

export const SplashScreen = ( { reDirectTime }: { reDirectTime: number } ) => {
    const isKioskMode = IS_KIOSK_MODE
    const [isIdle, setIsIdle] = useState(false);
    const navigate = useNavigate(); 
    const [splashGif, setSplashGif] = useState<string>('/assets/splash.gif');
    

    useEffect(() => {
        const splashSetting = async() => {
            const settings = await getAppSettingsAsync();
            if(settings) {
                setSplashGif(settings.splash_screen_gif_image );
                // setSPLASH_IDLE_TIMEOUT(parseInt(settings.splash_default_time) * 1000);
            }
        }
        splashSetting();
    }, []);
    
    useEffect(() => {
        if (!isKioskMode) return;
        let timeoutId: number;
        const resetIdleTimer = () => {
            setIsIdle(false);
            clearTimeout(timeoutId);
            timeoutId = window.setTimeout(() => {
                setIsIdle(true); // Show splash
            }, reDirectTime);
        };
        const events = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll'];
        events.forEach(event => window.addEventListener(event, resetIdleTimer));
        resetIdleTimer();
        return () => {
            clearTimeout(timeoutId);
            events.forEach(event => window.removeEventListener(event, resetIdleTimer));
        };
    }, [isKioskMode, reDirectTime]);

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
