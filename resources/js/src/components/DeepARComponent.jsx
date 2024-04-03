import React, { useEffect, useImperativeHandle, useState } from 'react'
import * as deepar from 'deepar'

const DeepARComponent = React.forwardRef(({sendImage}, ref) => {

    const [tempDeepar, setTempDeepar] = useState();

    useImperativeHandle(ref, () => {
        return {
            switchEffect: (effect) => {
                tempDeepar.switchEffect(effect)
            },
            takePicture: async (ggg) => {
                const imageSrc = await tempDeepar.takeScreenshot();
                sendImage(imageSrc)
            }
        }
    }, [tempDeepar])

    const initDeepAR = async () => {
        setTempDeepar(await deepar.initialize({
            licenseKey: '84e84cc4a5258f259d602b53e8005542d3574292283fad9ec679fdd7f951b310206991f31f3f067c',
            previewElement: document.querySelector('#deepar-div'),
            // effect: effectUrl, //unComment that line When both projects run on same IP
            additionalOptions: {
              cameraConfig: {
                // facingMode: 'environment'  // Flip camera(mirror effect) 
              },
            },
        }));
    }

    useEffect(() => {
        if(tempDeepar){
            tempDeepar.shutdown();
        }
        
        initDeepAR()
    }, [])

    return null
});

export default DeepARComponent