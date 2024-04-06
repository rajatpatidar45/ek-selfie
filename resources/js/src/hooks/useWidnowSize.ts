import { useEffect, useState } from 'react'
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
    const frameHeight =  height - 260
    const frameWidth =  frameHeight*2/3

  const [windowSize, setWindowSize] = useState<FrameSize>({width,
      height,
      originalWidth,
      originalHeight, frameWidth, frameHeight })

    useEffect(() => {
        // Handler to call on window resize
        function handleResize() {
            // Set window width/height to state
            const width =  window.innerWidth
            const height =  window.innerHeight

            const ratio = window.devicePixelRatio
            const originalWidth =  window.innerWidth * ratio
            const originalHeight =  window.innerHeight * ratio

            const frameHeight =  height - 200
            const frameWidth =  frameHeight*2/3

            // const frameWidth =  width - 2*borderWidthInFrame
            // const frameHeight = frameWidth * frameWidthHeightRatio
            setWindowSize({width,
                height,
                originalWidth,
                originalHeight, frameWidth, frameHeight })
        }
        // Add event listener
        window.addEventListener('resize', handleResize)
        // Call handler right away so state gets updated with initial window size
        handleResize()
        // Remove event listener on cleanup
        return () => window.removeEventListener('resize', handleResize)
    }, []) // Empty array ensures that effect is only run on mount

    console.log(windowSize);
  return windowSize
}
