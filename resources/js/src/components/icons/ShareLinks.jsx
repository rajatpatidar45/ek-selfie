import React from 'react'
import { InlineShareButtons } from 'sharethis-reactjs';

const ShareLinks = ( {mediaUrl} )  => {
    return (
        <InlineShareButtons 
       
        config={{
            alignment: 'center',  // alignment of buttons (left, center, right)
            color: 'social',      // set the color of buttons (social, white)
            enabled: true,        // show/hide buttons (true, false)
            font_size: 16,        // font size for the buttons
            labels: 'cta',        // button labels (cta, counts, null)
            language: 'en',       // which language to use (see LANGUAGES)
            networks: [           // which networks to include (see SHARING NETWORKS)
                'whatsapp',
                'facebook',
                'twitter'
            ],
            padding: 12,          // padding within buttons (INTEGER)
            radius: 4,            // the corner radius on each button (INTEGER)
            size: 40,             // the size of each button (INTEGER)
 
            // OPTIONAL PARAMETERS
            url: { mediaUrl }, // (defaults to current url)
            image: { mediaUrl },  // (defaults to og:image or twitter:image)
            description: 'Thanks for participating',       // (defaults to og:description or twitter:description)
            title: 'Selfie APP - Proximus',            // (defaults to og:title or twitter:title)
            message: 'Thanks for participating',     // (only for email sharing)
            subject: 'Selfie APP - Proximus',  // (only for email sharing)
            // username: 'custom twitter handle' // (only for twitter sharing)
          }}
        />
    )
}

export default ShareLinks