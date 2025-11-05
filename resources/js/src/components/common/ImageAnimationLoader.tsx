import React from 'react'

const ImageAnimationLoader = ({ final_image, captured_image }) => {
    const isProcessing = final_image == '';
    const img = isProcessing ? captured_image: final_image  ;
    const className = isProcessing ? 'scan-wrapper' : 'scan-wrapper stop-animation' ;
    console.log({ final_image, captured_image });
    return (
        <div className='captured-img'>
    <div className={className}>
        <img className="scan-img" src={img} alt="" />
        <div className="gif"></div>
        <div className="scanner-01"></div>
        <div className="scan-line-2"></div>
    </div>
    </div>
    )
}

export default ImageAnimationLoader;