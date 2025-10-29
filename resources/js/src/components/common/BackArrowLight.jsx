import React from 'react'

const BackArrowLight = ({onClick}) => {
    return ( 
        <svg onClick={onClick} className="m-2 back-svg back-arrow-light" width="24" height="24" viewBox="-2 -2 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g filter="url(#filter0_b_28883_629)">
                <rect y="0.00305176" width="24" height="24" rx="12" fill="#5C2D91" fillOpacity="0.16"/>
                <path d="M10.6666 16.0031L14.6666 12.0031L10.6666 8.00305" stroke="#5C2D91" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
            <defs>
                <filter id="filter0_b_28883_629" x="-30" y="-29.9969" width="84" height="84" filterUnits="userSpaceOnUse" colorInterpolationFilters="sRGB">
                    <feFlood floodOpacity="0" result="BackgroundImageFix"/>
                    <feGaussianBlur in="BackgroundImageFix" stdDeviation="15"/>
                    <feComposite in2="SourceAlpha" operator="in" result="effect1_backgroundBlur_28883_629"/>
                    <feBlend mode="normal" in="SourceGraphic" in2="effect1_backgroundBlur_28883_629" result="shape"/>
                </filter>
            </defs>
        </svg>
    )
}

export default BackArrowLight