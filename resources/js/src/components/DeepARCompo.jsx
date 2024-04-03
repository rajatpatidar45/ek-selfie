import React, { useEffect } from 'react'
import * as deepar from 'deepar';

const DeepARCompo = React.forwardRef((props, ref) => {
    let deepAR;

    React.useImperativeHandle(ref, () => ({
        async capture() {
            const imageSrc =  await deepAR.takeScreenshot();
            return imageSrc;
          },
    }));

    
    useEffect(() => {
        // if(window.deepAR){
        //     window.deepAR.shutdown();
        // }
        
        deepAR = deepar.initialize({
            licenseKey: '6d4ae486d8f4841813846fe3a0062528d922a92e984abad44e38254d4c10dcba53d2caf1c43bf719',
            previewElement: document.querySelector('#deepar-div'),
            effect: 'https://demo.deepar.ai/ads/effects/prada-SPR26Z_E16K_FE08Z_C_055.deepar'
        });

        return () => {
            deepAR.shutdown();
            deepAR = null;
        }
    }, [])

    return <></>
})

export default DeepARCompo