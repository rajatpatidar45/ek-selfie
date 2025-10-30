// import { icon } from '@fortawesome/fontawesome-svg-core/import.macro'
// import { FontAwesomeIcon } from '@fortawesome/react-fontawesome'
import React from 'react'

type SpinnerType = {
  animating: boolean | null
  color?: string | null
  height?: string | null
}
export const Spinner = ({ animating, color = 'white', height = '1em' }: SpinnerType) => {
  if (animating) {
    return (
      <div className='spin'>
        <div className="loader-wrapper">
            <div className="loader-main">
                <div className="circle circle-1"></div>
                <div className="circle circle-2"></div>
                <div className="circle circle-3"></div>
                
                <div className="center-icon">
                    <div className="icon-background"></div>
                    <svg className="camera-svg" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                </div>

                <div className="sparkles">
                    <div className="sparkle"></div>
                    <div className="sparkle"></div>
                    <div className="sparkle"></div>
                    <div className="sparkle"></div>
                    <div className="sparkle"></div>
                </div>
            </div>

            <div className="dots">
                <div className="dot"></div>
                <div className="dot"></div>
                <div className="dot"></div>
            </div>
        </div>
      </div>
    )
  } else {
    return <></>
  }
}
