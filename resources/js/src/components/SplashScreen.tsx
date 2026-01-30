import React, { useEffect, useState } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { PageRoutes } from "../models/RootEnum";
import { useNavigate } from "react-router";

export const SplashScreen = () => {
    const isKioskMode = IS_KIOSK_MODE

    const [isIdle, setIsIdle] = useState(false);
    const splashGif = '/front/assets/img/splash-screen.gif'; 
    const navigate = useNavigate();
    const SPLASH_IDLE_TIMEOUT = 10000; 

    useEffect(() => {
        if (!isKioskMode) return;
        let timeoutId: number;
        const resetIdleTimer = () => {
            setIsIdle(false);
            clearTimeout(timeoutId);
            timeoutId = window.setTimeout(() => {
                setIsIdle(true); // Show splash
            }, SPLASH_IDLE_TIMEOUT);
        };
        const events = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll'];
        events.forEach(event => window.addEventListener(event, resetIdleTimer));
        resetIdleTimer();
        return () => {
            clearTimeout(timeoutId);
            events.forEach(event => window.removeEventListener(event, resetIdleTimer));
        };
    }, [isKioskMode]);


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
                <div style={{
                    position: 'fixed',
                    top: 0,
                    left: 0,
                    width: '100vw',
                    height: '100vh',
                    background: 'rgba(0,0,0,0.85)',
                    zIndex: 9999,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                }}
                    onClick={() => setIsIdle(false)}
                >
                    <img src={splashGif} alt="Splash" style={{ maxWidth: '100vw', maxHeight: '100vh' }} />
                </div>
            )}
        </>
    );
}
