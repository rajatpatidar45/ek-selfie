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
  const navigate = useNavigate();
  const isKioskMode = IS_KIOSK_MODE;

  const [isIdle, setIsIdle] = useState(false);
  const [splashGif, setSplashGif] = useState("/assets/splash.gif");

  // ---------------- refs ----------------
  const timeoutRef = useRef<number | null>(null);
  const navTimeoutRef = useRef<number | null>(null);
  const startTimeRef = useRef<number | null>(null);
  const logIntervalRef = useRef<number | null>(null);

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

  // ---------------- helpers ----------------
  const clearIdleTimer = useCallback(() => {
    if (timeoutRef.current) {
      clearTimeout(timeoutRef.current);
      timeoutRef.current = null;
    }
    if (logIntervalRef.current) {
      clearInterval(logIntervalRef.current);
      logIntervalRef.current = null;
    }
    startTimeRef.current = null;
  }, []);

  const clearNavTimer = useCallback(() => {
    if (navTimeoutRef.current) {
      clearTimeout(navTimeoutRef.current);
      navTimeoutRef.current = null;
    }
  }, []);

  // ---------------- idle timer ----------------
  const resetIdleTimer = useCallback(() => {
    setIsIdle(false);
    clearIdleTimer();
    clearNavTimer();

    startTimeRef.current = Date.now();
    const total = redirectRef.current;

    console.log(
      "%c[SPLASH] Idle timer started",
      "color: #4caf50",
      { totalMs: total, processing: processingRef.current, modalOpen: modalOpenRef.current }
    );

    // ⏳ log remaining time every second
    logIntervalRef.current = window.setInterval(() => {
      if (!startTimeRef.current) return;

      const elapsed = Date.now() - startTimeRef.current;
      const remaining = Math.max(total - elapsed, 0);

      console.log(
        `%c[SPLASH] Remaining: ${remaining}ms (${Math.ceil(remaining / 1000)}s)`,
        "color: #03a9f4",
        { blocked: isBlocked() }
      );
    }, 1000);

    timeoutRef.current = window.setTimeout(() => {
      if (isBlocked()) {
        console.warn(
          "%c[SPLASH] Timeout fired but BLOCKED → ignored",
          "color: orange",
          { processing: processingRef.current, modalOpen: modalOpenRef.current }
        );
        return;
      }

      console.log("%c[SPLASH] Idle reached → showing splash", "color: red");
      setIsIdle(true);
    }, total);
  }, [clearIdleTimer, clearNavTimer, isBlocked]);

  // ---------------- listeners ----------------
  useEffect(() => {
    const events = ["mousemove", "mousedown", "keydown", "touchstart", "scroll", "click"];

    if (isBlocked()) {
      console.log("%c[SPLASH] Blocked → timers disabled", "color: gray");
      setIsIdle(false);
      clearIdleTimer();
      clearNavTimer();
      events.forEach(e => window.removeEventListener(e, resetIdleTimer));
      return;
    }

    events.forEach(e =>
      window.addEventListener(e, resetIdleTimer, { passive: true } as any)
    );

    resetIdleTimer();

    return () => {
      events.forEach(e => window.removeEventListener(e, resetIdleTimer));
      clearIdleTimer();
      clearNavTimer();
    };
  }, [resetIdleTimer, clearIdleTimer, clearNavTimer, isBlocked]);

  // ---------------- redirect ----------------
  useEffect(() => {
    if (!isIdle) return;

    clearNavTimer();
    navTimeoutRef.current = window.setTimeout(() => {
      if (isBlocked()) {
        console.warn("%c[SPLASH] Redirect cancelled (blocked)", "color: orange");
        setIsIdle(false);
        return;
      }

      console.log("%c[SPLASH] Redirecting to Language page", "color: red");
      navigate(PageRoutes.Language, { replace: true });

      localStorage.removeItem(Locals.REGISTRATION_DATA);
      localStorage.removeItem(Locals.REGISTRATION_DATA_EXPIRE_AT);
      localStorage.removeItem(Locals.SELECTED_LOCALE);
    }, 2000);

    return () => clearNavTimer();
  }, [isIdle, navigate, clearNavTimer, isBlocked]);

  // ---------------- gif ----------------
  useEffect(() => {
    (async () => {
      try {
        const settings = await getAppSettingsAsync();
        if (settings?.splash_screen_gif_image) {
          setSplashGif(settings.splash_screen_gif_image);
        }
      } catch {}
    })();
  }, []);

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
