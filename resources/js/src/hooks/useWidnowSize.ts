import { useEffect, useState } from "react";
import { Locals } from "../helpers/Storage";

export type FrameSize = {
  width: number;
  height: number;
  originalWidth: number;
  originalHeight: number;
  frameWidth: number;
  frameHeight: number;
};

export function useWindowSize() {
  const getViewportSize = () => {
    const vv: any = window.visualViewport;
    const docEl = document.documentElement;

    const candidatesW: number[] = [];
    const candidatesH: number[] = [];

    if (vv?.width) candidatesW.push(vv.width);
    if (window.innerWidth) candidatesW.push(window.innerWidth);
    if (docEl?.clientWidth) candidatesW.push(docEl.clientWidth);

    if (vv?.height) candidatesH.push(vv.height);
    if (window.innerHeight) candidatesH.push(window.innerHeight);
    if (docEl?.clientHeight) candidatesH.push(docEl.clientHeight);

    const vw = candidatesW.length ? Math.min(...candidatesW) : window.innerWidth;
    const vh = candidatesH.length ? Math.min(...candidatesH) : window.innerHeight;

    return { vw, vh };
  };

  const computeFrame = () => {
    const { vw, vh } = getViewportSize();

    const isFilterMode = localStorage.getItem(Locals.FUN_FACTOR) === "filter";

    // ❗ DPR intentionally removed → zoom stable
    const originalWidth = Math.round(vw);
    const originalHeight = Math.round(vh);

    const SAFE_TOP = isFilterMode ? 160 : 180;
    const SAFE_SIDE = 200;

    let frameHeight = Math.max(300, vh - SAFE_TOP);
    let frameWidth = (frameHeight * 2) / 3;

    if (frameWidth > vw) {
      frameWidth = vw;
      frameHeight = (frameWidth * 3) / 2;
    }

    const isLandscape = vw > vh;

    if (isLandscape) {
      frameHeight = vh;
      frameWidth = (frameHeight * 3) / 2;

      if (frameWidth > vw - SAFE_SIDE) {
        frameWidth = vw - SAFE_SIDE;
        frameHeight = (frameWidth * 2) / 3;
      }
    }

    return {
      width: Math.round(vw),
      height: Math.round(vh),
      originalWidth,
      originalHeight,
      frameWidth: Math.round(frameWidth),
      frameHeight: Math.round(frameHeight),
    };
  };

  const [windowSize, setWindowSize] = useState<FrameSize>(computeFrame());

  useEffect(() => {
    let timeout: number | null = null;

    const update = (delay = 120) => {
      if (timeout) clearTimeout(timeout);

      timeout = window.setTimeout(() => {
        setWindowSize(computeFrame());
        timeout = null;
      }, delay);
    };

    const onResize = () => update();
    const onOrientation = () => {
      setWindowSize(computeFrame());
      update(260);
    };

    const vv: any = window.visualViewport;
    const onVvResize = vv ? () => update(60) : null;

    window.addEventListener("resize", onResize);
    window.addEventListener("orientationchange", onOrientation);
    vv?.addEventListener?.("resize", onVvResize);

    return () => {
      window.removeEventListener("resize", onResize);
      window.removeEventListener("orientationchange", onOrientation);
      vv?.removeEventListener?.("resize", onVvResize);
      if (timeout) clearTimeout(timeout);
    };
  }, []);

  return windowSize;
}
