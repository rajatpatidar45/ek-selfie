import React from 'react'

const BackArrow = ({onClick}) => {
    return ( 
        <svg onClick={onClick} className="m-2 back-svg" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g filter="url(#filter0_b_28883_3164)">
            <rect y="0.00292969" width="24" height="24" rx="12" fill="#5C2D91" fillOpacity="0.16"/>
            <path d="M10.6666 16.0029L14.6666 12.0029L10.6666 8.00293" stroke="#5C2D91" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
            <defs>
            <filter id="filter0_b_28883_3164" x="-30" y="-29.9971" width="84" height="84" filterUnits="userSpaceOnUse" colorInterpolationFilters="sRGB">
            <feFlood floodOpacity="0" result="BackgroundImageFix"/>
            <feGaussianBlur in="BackgroundImageFix" stdDeviation="15"/>
            <feComposite in2="SourceAlpha" operator="in" result="effect1_backgroundBlur_28883_3164"/>
            <feBlend mode="normal" in="SourceGraphic" in2="effect1_backgroundBlur_28883_3164" result="shape"/>
            </filter>
            </defs>
        </svg>
    )
}

export default BackArrow