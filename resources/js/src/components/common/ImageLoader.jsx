import React from 'react'

const ImageLoader = () => {
    return (
        <div class="image-loader">
            <div class="player-img-wrapper">
                <div class="loader-container">
                    <div class="loader-shimmer"></div>
                    <div class="loader-pulse">
                        <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="40"
                            height="40" x="0" y="0" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve"
                            class="">
                            <g>
                                <clipPath id="a">
                                    <path d="M0 0h24v24H0z" fill="#747474" opacity="0.6509803921568628" data-original="#000000" class="">
                                    </path>
                                </clipPath>
                                <g fill="#000" clip-path="url(#a)">
                                    <path d="M6 8.5a2 2 0 1 1 4 0 2 2 0 0 1-4 0z" fill="#747474" opacity="0.6509803921568628"
                                        data-original="#000000" class=""></path>
                                    <path fill-rule="evenodd"
                                        d="M1.25 6.5A4.25 4.25 0 0 1 5.5 2.25h13a4.25 4.25 0 0 1 4.25 4.25v11a4.25 4.25 0 0 1-4.25 4.25h-13a4.25 4.25 0 0 1-4.25-4.25zM5.5 3.75A2.75 2.75 0 0 0 2.75 6.5v9.69l2.659-2.66a2.25 2.25 0 0 1 3.182 0l1.909 1.91 4.909-4.91a2.25 2.25 0 0 1 3.182 0l2.659 2.66V6.5a2.75 2.75 0 0 0-2.75-2.75z"
                                        clip-rule="evenodd" fill="#747474" opacity="0.6509803921568628" data-original="#000000" class="">
                                    </path>
                                </g>
                            </g>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    )
}

export default ImageLoader;