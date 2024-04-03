import React, { forwardRef } from 'react'
import { Utils } from '../../utils/Utils'
import type { Asset } from '../../models/Artist'

interface AssetsSelectionType {
  setSelected(number: number): void
}

const ArtistSelectCircle = forwardRef<HTMLDivElement, AssetsSelectionType & Asset>(
  ({ thumbnail, setSelected, id }, ref) => (
    <div ref={ref} className='user_preview user-img-box'>
      <img
        src={Utils.getImagePath(thumbnail)}
        alt=''
        onClick={() => setSelected(id!)}
        // style={{ height: '100%', width: '100%' }}
      />
    </div>
  ),
)

ArtistSelectCircle.displayName = 'ArtistSelectCircle'
export default ArtistSelectCircle
