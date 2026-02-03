import React, { useCallback, useEffect, useRef, useState } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { PageRoutes } from "../models/RootEnum";
import { useNavigate } from "react-router";
import { getAppSettingsAsync } from "../services/appSettingService";
import { Locals } from "../helpers/Storage";

export const SplashScreen = ({
  reDirectTime,
  processing = false,
  modalOpen = false,
}: {
  reDirectTime: number;
  processing?: boolean;
  modalOpen?: boolean;
}) => {
  const isKioskMode = IS_KIOSK_MODE;
  const navigate = useNavigate();

  const [isIdle, setIsIdle] = useState(false);
  const [splashGif, setSplashGif] = useState<string>("/assets/splash.gif");

  // Keep one timer across renders
  const timeoutRef = useRef<number | null>(null);

  const clearIdleTimer = useCallback(() => {
    if (timeoutRef.current !== null) {
      window.clearTimeout(timeoutRef.current);
      timeoutRef.current = null;
    }
  }, []);

  // Stable handler reference (so removeEventListener works)
  const resetIdleTimer = useCallback(() => {
    setIsIdle(false);
    clearIdleTimer();

    timeoutRef.current = window.setTimeout(() => {
      setIsIdle(true);
    }, reDirectTime);
  }, [reDirectTime, clearIdleTimer]);

  // Load splash GIF from settings once
  useEffect(() => {
    let mounted = true;

    const splashSetting = async () => {
      try {
        const settings = await getAppSettingsAsync();
        if (mounted && settings?.splash_screen_gif_image) {
          setSplashGif(settings.splash_screen_gif_image);
        }
      } catch {
        // keep default gif if settings fetch fails
      }
    };

    splashSetting();
    return () => {
      mounted = false;
    };
  }, []);

  useEffect(() => {
    const events = ["mousemove", "mousedown", "keydown", "touchstart", "scroll", "click"];

    if (!isKioskMode || processing || modalOpen) {
      setIsIdle(false);
      clearIdleTimer();
      events.forEach((e) => window.removeEventListener(e, resetIdleTimer));
      return;
    }
    events.forEach((e) => window.addEventListener(e, resetIdleTimer, { passive: true } as any));
    resetIdleTimer();

    return () => {
      clearIdleTimer();
      events.forEach((e) => window.removeEventListener(e, resetIdleTimer));
    };
  }, [isKioskMode, processing, modalOpen, resetIdleTimer, clearIdleTimer]);

  useEffect(() => {
    if (!isIdle) return;

    const navTimeout = window.setTimeout(() => {
      navigate(PageRoutes.Language, { replace: true });
      localStorage.removeItem(Locals.REGISTRATION_DATA);
      localStorage.removeItem(Locals.REGISTRATION_DATA_EXPIRE_AT);
      localStorage.removeItem(Locals.SELECTED_LOCALE);
    }, 2000);

    return () => window.clearTimeout(navTimeout);
  }, [isIdle, navigate]);

  const shouldShowSplash =
    isIdle &&
    isKioskMode &&
    !processing &&
    !modalOpen &&
    !window.location.pathname.toLowerCase().includes("thankyou");

  return (
    <>
      {shouldShowSplash && (
        <div className="splash-screen-overlay" onClick={() => setIsIdle(false)}>
          <img src={splashGif} alt="Splash" className="splash-image" />
        </div>
      )}
    </>
  );
};
