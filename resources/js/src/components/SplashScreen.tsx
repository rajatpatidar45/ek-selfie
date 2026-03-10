import React, { useCallback, useEffect, useRef, useState } from "react";
import { IS_KIOSK_MODE } from "../helpers/constants";
import { PageRoutes } from "../models/RootEnum";
import { useNavigate } from "react-router";
import { getAppSettingsAsync } from "../services/appSettingService";
import { Locals } from "../helpers/Storage";
import { useSplashUi } from "../context/SplashUiContext";

export const SplashScreen = ({
  reDirectTime,
  processing = false,
  modalOpen = false,
}: {
  reDirectTime: number;
  processing?: boolean;
  modalOpen?: boolean;
}) => {
  const navigate = useNavigate();
  const isKioskMode = IS_KIOSK_MODE;
  const { setSplashVisible } = useSplashUi();

  const [isIdle, setIsIdle] = useState(false);
  const [splashGif, setSplashGif] = useState("/assets/splash.gif");

  const timeoutRef = useRef<number | null>(null);
  const navTimeoutRef = useRef<number | null>(null);

  const processingRef = useRef(processing);
  const modalOpenRef = useRef(modalOpen);
  const kioskRef = useRef(isKioskMode);
  const redirectRef = useRef(reDirectTime);

  useEffect(() => { processingRef.current = processing }, [processing]);
  useEffect(() => { modalOpenRef.current = modalOpen }, [modalOpen]);
  useEffect(() => { kioskRef.current = isKioskMode }, [isKioskMode]);
  useEffect(() => { redirectRef.current = reDirectTime }, [reDirectTime]);

  const isBlocked = useCallback(() => {
    return !kioskRef.current || processingRef.current || modalOpenRef.current;
  }, []);

  const clearIdleTimer = useCallback(() => {
    if (timeoutRef.current) {
      clearTimeout(timeoutRef.current);
      timeoutRef.current = null;
    }
  }, []);

  const clearNavTimer = useCallback(() => {
    if (navTimeoutRef.current) {
      clearTimeout(navTimeoutRef.current);
      navTimeoutRef.current = null;
    }
  }, []);

  const resetIdleTimer = useCallback(() => {
    // ✅ IMPORTANT: while splash is visible, DO NOT reset/hide it via global events
    if (isIdle) return;

    clearIdleTimer();
    clearNavTimer();

    timeoutRef.current = window.setTimeout(() => {
      // don’t show splash if blocked at the moment timer fires
      if (!isBlocked()) setIsIdle(true);
    }, redirectRef.current);
  }, [clearIdleTimer, clearNavTimer, isBlocked, isIdle]);

  // global activity listeners (only when NOT idle)
  useEffect(() => {
    const events = ["mousemove", "mousedown", "keydown", "touchstart", "scroll", "click"];

    if (isBlocked()) {
      setIsIdle(false);
      clearIdleTimer();
      clearNavTimer();
      events.forEach(e => window.removeEventListener(e, resetIdleTimer));
      return;
    }

    // ✅ attach only when splash NOT showing
    if (!isIdle) {
      events.forEach(e => window.addEventListener(e, resetIdleTimer));
      resetIdleTimer();
    }

    return () => {
      events.forEach(e => window.removeEventListener(e, resetIdleTimer));
      clearIdleTimer();
      clearNavTimer();
    };
  }, [resetIdleTimer, clearIdleTimer, clearNavTimer, isBlocked, isIdle]);

  // optional auto-redirect after splash shows (if you want)
  useEffect(() => {
    setSplashVisible(isIdle);
    if (!isIdle) return;

    clearNavTimer();
    navTimeoutRef.current = window.setTimeout(() => {
      if (isBlocked()) {
        setIsIdle(false);
        setSplashVisible(false);
        return;
      }

      navigate(PageRoutes.Language, { replace: true });
      localStorage.removeItem(Locals.REGISTRATION_DATA);
      localStorage.removeItem(Locals.REGISTRATION_DATA_EXPIRE_AT);
      localStorage.removeItem(Locals.SELECTED_LOCALE);
    }, 1000);

    return () => clearNavTimer();
  }, [isIdle, navigate, clearNavTimer, isBlocked, setSplashVisible]);

  useEffect(() => {
    (async () => {
      try {
        const settings = await getAppSettingsAsync();
        if (settings?.splash_screen_gif_image) setSplashGif(settings.splash_screen_gif_image);
      } catch {}
    })();
  }, []);

  const shouldShowSplash =
    isIdle &&
    isKioskMode &&
    !processing &&
    !modalOpen &&
    !window.location.pathname.toLowerCase().includes("thankyou");

  const handleSplashClick = (e: React.PointerEvent) => {
    // console.log("[SPLASH] CLICK");
    e.preventDefault();
    e.stopPropagation();
    // navigate(PageRoutes.Language, { replace: true });
    setIsIdle(false); // hide splash after click
    setSplashVisible(false);
  };

  return (
    <>
      {shouldShowSplash && (
        <div
          className="splash-screen-overlay"
          onPointerDownCapture={handleSplashClick}   // ✅ capture beats window click handlers
        >
          <img src={splashGif} alt="Splash" className="splash-image" />
        </div>
      )}
    </>
  );
};
