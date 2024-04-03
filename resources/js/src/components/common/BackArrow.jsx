import React from 'react'

const BackArrow = ({onClick}) => {
    return (        
        <svg xmlns="http://www.w3.org/2000/svg" onClick={onClick} className="m-2 back-svg" width="58" height="32" viewBox="0 0 58 32">
            <g id="Group_476" data-name="Group 476" transform="translate(-6 -18)">
                <path id="Icon_ion-ios-rewind" data-name="Icon ion-ios-rewind" d="M2.482,16.016l12.4-6.953a.485.485,0,0,1,.733.388v6.664L28.21,9.063a.485.485,0,0,1,.733.388v13.9a.485.485,0,0,1-.733.388L15.623,16.693v6.664a.485.485,0,0,1-.733.388L2.482,16.791A.439.439,0,0,1,2.482,16.016Z" transform="translate(18.402 17.596)" fill="#542791" />
                <g id="Rectangle_255" data-name="Rectangle 255" transform="translate(6 18)" fill="none" strokeWidth="1">
                    <rect width="58" height="32" rx="10" stroke="none" />
                    <rect x="0.5" y="0.5" width="57" height="31" rx="9.5" fill="none" />
                </g>
            </g>
        </svg>
    )
}

export default BackArrow