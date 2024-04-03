import React from 'react'
import type { Artist } from '../../models/Artist'
interface IClickable {
  onClick: (e: any) => void
}
export const ArtistRow = ({ name, thumbnail, onClick }: Artist & IClickable) => (
  <div className='user_img' onClick={onClick}>
    <img className='circle' src={thumbnail ?? ''} alt='' />
    <h2 className='h2_title text-center font-weight-bold'>{name}</h2>
  </div>
)
