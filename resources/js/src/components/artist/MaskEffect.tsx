import React, { useEffect, useState } from 'react';
import type { Asset } from '../../models/Artist'
import * as deepar from 'deepar';


export const FaceEffect= () => {

    const [deeparState, setDeeparState] = useState();

    const initFunction = async function() {
      const deepAR = await deepar.initialize({
        licenseKey: '1a4231b6939e64049ddeb8a73d482d36ed91d1a8a19cf6a134618f5d8cee9667cd3f69adc608e2ae',
        previewElement: document.querySelector('#deepar-div'),
        effect: 'http://127.0.0.1:8000/storage/image/OMaTsJBao1AMU39HzAjwRm1CgJVclrhjAFQfl1iz.bin'
    });
        setDeeparState(deepAR)
        DeepAR.shutdown();
    }
    useEffect(() => {    
        initFunction()
    },[])

    return (
            <div className='canvas_wrapper' id='deepar-div' style={{height: "80vh"}}>
            </div>
       
    );
}
