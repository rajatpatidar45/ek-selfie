import { useEffect, useState, useRef } from 'react'
import { Locals } from '../helpers/Storage';
import { CameraTypes } from '../models/RootEnum';
export type FrameSize = {
  width: number
  height: number,
  originalWidth: number
  originalHeight: number,
  frameWidth: number,
  frameHeight: number,
}
export function useWindowSize() {
    const frameWidthHeightRatio = 3/2;
    const borderWidthInFrame = 0;
    // Initialize state with undefined width/height so server and client renders match
    const width =  window.innerWidth
    const height =  window.innerHeight
    const ratio = window.devicePixelRatio
    const originalWidth =  width * ratio
    const originalHeight =  height * ratio

    let isLanscape = width > height;

    let isFilterMode = localStorage.getItem(Locals.FUN_FACTOR) === 'filter' ? true : false;
    let frameHeight =  isFilterMode ? (height - 190) : (height - 200)
      let frameWidth =  frameHeight*2/3
  
      if(frameWidth > width){
        frameWidth = width
        frameHeight = frameWidth * 3/2
      }

    if(isLanscape){
      frameHeight =  height
      frameWidth =  frameHeight*3/2

      if(frameWidth > (width - 220)){
        frameWidth = width - 220;
        frameHeight = frameWidth * 2/3
      }
  
      // if(frameWidth > width){
      //   frameWidth = width
      //   frameHeight = frameWidth * 3/2
      // }
    }

  const [windowSize, setWindowSize] = useState<FrameSize>({width,
      height,
      originalWidth,
      originalHeight, frameWidth, frameHeight })

  const prevHeightRef = useRef<number | null>(null)
  const prevWidthRef = useRef<number | null>(null)

  useEffect(() => {
    // Stabilized handler to compute viewport and frame sizes.
    // Use visualViewport when available (more accurate on mobile), and debounce updates
    let timeoutId: number | null = null

    const getViewportSize = () => {
      const vv = (window as any).visualViewport
      const docEl = document && document.documentElement

      const candidatesW: number[] = []
      const candidatesH: number[] = []

      if (vv && typeof vv.width === 'number') candidatesW.push(vv.width)
      if (typeof window.innerWidth === 'number') candidatesW.push(window.innerWidth)
      if (docEl && typeof docEl.clientWidth === 'number') candidatesW.push(docEl.clientWidth)

      if (vv && typeof vv.height === 'number') candidatesH.push(vv.height)
      if (typeof window.innerHeight === 'number') candidatesH.push(window.innerHeight)
      if (docEl && typeof docEl.clientHeight === 'number') candidatesH.push(docEl.clientHeight)

      // Choose the smallest candidate to avoid inflated values from browsers that report full document size
      const vw = candidatesW.length ? Math.min(...candidatesW) : window.innerWidth
      const vh = candidatesH.length ? Math.min(...candidatesH) : window.innerHeight

      return { vw, vh, candidatesW, candidatesH, vv }
    }

    const computeAndSet = () => {
      const { vw: curWidth, vh: curHeight, candidatesW, candidatesH, vv } = getViewportSize()
      const isFilterMode = localStorage.getItem(Locals.FUN_FACTOR) === 'filter'

      const ratio = window.devicePixelRatio || 1
      const originalWidth = Math.round(curWidth * ratio)
      const originalHeight = Math.round(curHeight * ratio)

      let frameHeight = isFilterMode ? (curHeight - 190) : (curHeight - 200)
      let frameWidth = frameHeight * 2 / 3

      if (frameWidth > curWidth) {
        frameWidth = curWidth
        frameHeight = frameWidth * 3 / 2
      }

      const isLandscape = curWidth > curHeight
      if (isLandscape) {
        frameHeight = curHeight
        frameWidth = frameHeight * 3 / 2

        if (frameWidth > (curWidth - 220)) {
          frameWidth = curWidth - 220
          frameHeight = frameWidth * 2 / 3
        }
      }

      // Clamp to smallest sensible viewport to avoid inflated values from slow/late updates
      const screenAvail = (window.screen && typeof (window.screen as any).availHeight === 'number') ? (window.screen as any).availHeight : Infinity
      const clampedHeight = Math.min(Math.round(curHeight), Math.round(window.innerHeight || Infinity), Math.round((document && document.documentElement && document.documentElement.clientHeight) || Infinity), screenAvail)
      const clampedWidth = Math.min(Math.round(curWidth), Math.round(window.innerWidth || Infinity), Math.round((document && document.documentElement && document.documentElement.clientWidth) || Infinity))

      // spike detection: ignore sudden large increases (likely transient) and recheck after a delay
      try {
        const ua = navigator && navigator.userAgent ? navigator.userAgent : ''
        const isIPad = ua.includes('iPad') || (ua.includes('Macintosh') && (navigator as any).maxTouchPoints > 1)
        const prev = prevHeightRef.current
        const newH = clampedHeight
        const newW = clampedWidth
        const spikeThreshold = 1.20 // 20% increase
        const absThreshold = 120 // px
        if (prev && newH > prev * spikeThreshold && (newH - prev) > absThreshold) {
          const delay = isIPad ? 600 : 300
          if (timeoutId) {
            clearTimeout(timeoutId)
            timeoutId = null
          }
          timeoutId = window.setTimeout(() => {
            computeAndSet()
            timeoutId = null
          }, delay)
          return
        }
        prevHeightRef.current = newH
        prevWidthRef.current = newW
      } catch (e) {
        // ignore
      }

      // Also ensure frame dimensions do not exceed clamped viewport
      const finalFrameHeight = Math.min(Math.round(frameHeight), clampedHeight)
      const finalFrameWidth = Math.min(Math.round(frameWidth), clampedWidth)

      setWindowSize({
        width: clampedWidth,
        height: clampedHeight,
        originalWidth,
        originalHeight,
        frameWidth: finalFrameWidth,
        frameHeight: finalFrameHeight,
      })
    }

    const schedule = (delay = 120) => {
      if (timeoutId) {
        clearTimeout(timeoutId)
        timeoutId = null
      }
      timeoutId = window.setTimeout(() => {
        computeAndSet()
        timeoutId = null
      }, delay)
    }

    const onResize = () => schedule()
    const onOrientation = () => {
      // run immediately then schedule another run to catch stabilized values
      computeAndSet()
      schedule(260)
    }

    // visualViewport provides more accurate visible viewport height on Android (accounts for URL bar)
    const vv = (window as any).visualViewport
    const onVvResize = vv ? () => schedule(60) : null

    window.addEventListener('resize', onResize)
    window.addEventListener('orientationchange', onOrientation)
    if (vv && typeof vv.addEventListener === 'function' && onVvResize) {
      vv.addEventListener('resize', onVvResize)
    }

    // initial
    computeAndSet()

    return () => {
      window.removeEventListener('resize', onResize)
      window.removeEventListener('orientationchange', onOrientation)
      if (vv && typeof vv.removeEventListener === 'function' && onVvResize) {
        vv.removeEventListener('resize', onVvResize)
      }
      if (timeoutId) clearTimeout(timeoutId)
    }
  }, []) // Empty array ensures that effect is only run on mount

  return windowSize
}
